package bo.edu.josecastillo.motrix;

import android.Manifest;
import android.app.Notification;
import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.app.PendingIntent;
import android.app.Service;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.location.Location;
import android.location.LocationListener;
import android.location.LocationManager;
import android.os.Build;
import android.os.Bundle;
import android.os.IBinder;
import android.os.Looper;

import androidx.core.app.NotificationCompat;
import androidx.core.content.ContextCompat;

import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

public class LocationForegroundService extends Service implements LocationListener {
    public static final String ACTION_START = "bo.edu.josecastillo.motrix.START_LOCATION";
    public static final String ACTION_STOP = "bo.edu.josecastillo.motrix.STOP_LOCATION";
    public static final String EXTRA_TOKEN = "token";
    public static final String EXTRA_API_URL = "apiUrl";
    private static final String CHANNEL_ID = "motrix_location";
    private static final int NOTIFICATION_ID = 7301;
    private final ExecutorService network = Executors.newSingleThreadExecutor();
    private LocationManager locationManager;
    private String token = "";
    private String apiUrl = "";
    private boolean requesting = false;

    @Override
    public void onCreate() {
        super.onCreate();
        locationManager = (LocationManager) getSystemService(LOCATION_SERVICE);
        token = getSharedPreferences("motrix_location", MODE_PRIVATE).getString(EXTRA_TOKEN, "");
        apiUrl = getSharedPreferences("motrix_location", MODE_PRIVATE).getString(EXTRA_API_URL, "");
        createNotificationChannel();
    }

    @Override
    public int onStartCommand(Intent intent, int flags, int startId) {
        if (intent != null && ACTION_STOP.equals(intent.getAction())) {
            stopTracking();
            getSharedPreferences("motrix_location", MODE_PRIVATE).edit().clear().apply();
            stopForeground(true);
            stopSelf();
            return START_NOT_STICKY;
        }

        if (intent != null) {
            token = intent.getStringExtra(EXTRA_TOKEN) != null
                ? intent.getStringExtra(EXTRA_TOKEN) : token;
            apiUrl = intent.getStringExtra(EXTRA_API_URL) != null
                ? intent.getStringExtra(EXTRA_API_URL) : apiUrl;
        }

        if (token.isEmpty() || apiUrl.isEmpty()) {
            stopSelf();
            return START_NOT_STICKY;
        }

        getSharedPreferences("motrix_location", MODE_PRIVATE).edit()
            .putString(EXTRA_TOKEN, token)
            .putString(EXTRA_API_URL, apiUrl)
            .apply();
        startForeground(NOTIFICATION_ID, buildNotification());
        startTracking();
        return START_STICKY;
    }

    private Notification buildNotification() {
        Intent launch = getPackageManager().getLaunchIntentForPackage(getPackageName());
        PendingIntent pending = launch == null ? null : PendingIntent.getActivity(
            this, 0, launch,
            PendingIntent.FLAG_UPDATE_CURRENT | (Build.VERSION.SDK_INT >= 23 ? PendingIntent.FLAG_IMMUTABLE : 0)
        );
        return new NotificationCompat.Builder(this, CHANNEL_ID)
            .setSmallIcon(android.R.drawable.ic_menu_mylocation)
            .setContentTitle("MOTRIX: ubicación activa")
            .setContentText("Compartiendo tu ubicación para recibir solicitudes y seguir tus viajes.")
            .setOngoing(true)
            .setCategory(NotificationCompat.CATEGORY_SERVICE)
            .setPriority(NotificationCompat.PRIORITY_LOW)
            .setContentIntent(pending)
            .build();
    }

    private void createNotificationChannel() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            NotificationChannel channel = new NotificationChannel(
                CHANNEL_ID, "Seguimiento de ubicación MOTRIX",
                NotificationManager.IMPORTANCE_LOW
            );
            channel.setDescription("Indica que MOTRIX mantiene activa la ubicación del conductor.");
            NotificationManager manager = getSystemService(NotificationManager.class);
            if (manager != null) manager.createNotificationChannel(channel);
        }
    }

    private void startTracking() {
        if (requesting) return;
        boolean fine = ContextCompat.checkSelfPermission(this, Manifest.permission.ACCESS_FINE_LOCATION) == PackageManager.PERMISSION_GRANTED;
        boolean coarse = ContextCompat.checkSelfPermission(this, Manifest.permission.ACCESS_COARSE_LOCATION) == PackageManager.PERMISSION_GRANTED;
        if (!fine && !coarse) {
            stopSelf();
            return;
        }
        try {
            String provider = fine && locationManager.isProviderEnabled(LocationManager.GPS_PROVIDER)
                ? LocationManager.GPS_PROVIDER
                : LocationManager.NETWORK_PROVIDER;
            if (locationManager.isProviderEnabled(provider)) {
                locationManager.requestLocationUpdates(
                    provider,
                    fine ? 12000L : 20000L,
                    // Enviar heartbeat incluso detenido: el backend usa ultima_conexion
                    // para decidir si el conductor sigue disponible para nuevas solicitudes.
                    0f,
                    this,
                    Looper.getMainLooper()
                );
                requesting = true;
                Location last = locationManager.getLastKnownLocation(provider);
                if (last != null) onLocationChanged(last);
            } else {
                stopSelf();
            }
        } catch (SecurityException | IllegalArgumentException error) {
            stopSelf();
        }
    }

    @Override
    public void onLocationChanged(Location location) {
        if (location == null || token.isEmpty() || apiUrl.isEmpty()) return;
        final double lat = location.getLatitude();
        final double lng = location.getLongitude();
        final String endpoint = apiUrl.replaceAll("/+$", "") + "/conductor/ubicacion";
        final String bearer = token;
        network.execute(() -> sendLocation(endpoint, bearer, lat, lng));
    }

    private void sendLocation(String endpoint, String bearer, double lat, double lng) {
        HttpURLConnection connection = null;
        try {
            connection = (HttpURLConnection) new URL(endpoint).openConnection();
            connection.setRequestMethod("PATCH");
            connection.setConnectTimeout(10000);
            connection.setReadTimeout(10000);
            connection.setDoOutput(true);
            connection.setRequestProperty("Accept", "application/json");
            connection.setRequestProperty("Content-Type", "application/json");
            connection.setRequestProperty("Authorization", "Bearer " + bearer);
            String body = "{\"latitud\":" + lat + ",\"longitud\":" + lng + "}";
            try (OutputStream output = connection.getOutputStream()) {
                output.write(body.getBytes(StandardCharsets.UTF_8));
            }
            connection.getResponseCode();
        } catch (Exception ignored) {
            // La siguiente ubicación vuelve a intentar sincronizar con el backend.
        } finally {
            if (connection != null) connection.disconnect();
        }
    }

    private void stopTracking() {
        if (locationManager != null && requesting) {
            try { locationManager.removeUpdates(this); } catch (SecurityException ignored) {}
        }
        requesting = false;
    }

    @Override public void onProviderEnabled(String provider) {}
    @Override public void onProviderDisabled(String provider) {}
    @Override public void onStatusChanged(String provider, int status, Bundle extras) {}

    @Override
    public void onDestroy() {
        stopTracking();
        network.shutdown();
        super.onDestroy();
    }

    @Override
    public IBinder onBind(Intent intent) { return null; }
}
