package bo.edu.josecastillo.motrix;

import android.Manifest;
import android.app.Notification;
import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.app.Service;
import android.content.Context;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.location.Location;
import android.location.LocationListener;
import android.location.LocationManager;
import android.os.Build;
import android.os.IBinder;
import android.os.Looper;
import android.util.Log;

import androidx.core.app.ActivityCompat;

import org.json.JSONObject;

import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

public class MotrixLocationService extends Service implements LocationListener {
    private static final String TAG = "MotrixLocation";
    private static final String CHANNEL_ID = "motrix_driver_location";
    private static final int NOTIFICATION_ID = 7612;
    private static final ExecutorService NETWORK = Executors.newSingleThreadExecutor();
    private LocationManager locationManager;
    private String token;
    private String apiUrl;

    @Override
    public void onCreate() {
        super.onCreate();
        locationManager = (LocationManager) getSystemService(Context.LOCATION_SERVICE);
        createNotificationChannel();
    }

    @Override
    public int onStartCommand(Intent intent, int flags, int startId) {
        if (intent != null) {
            String newToken = intent.getStringExtra("token");
            String newApiUrl = intent.getStringExtra("apiUrl");
            if (newToken != null && !newToken.trim().isEmpty()) token = newToken;
            if (newApiUrl != null && !newApiUrl.trim().isEmpty()) apiUrl = newApiUrl;
        }

        if (token == null || apiUrl == null) {
            stopSelf();
            return START_NOT_STICKY;
        }

        getSharedPreferences("motrix_location", MODE_PRIVATE)
            .edit().putString("token", token).putString("apiUrl", apiUrl).apply();

        startForeground(NOTIFICATION_ID, buildNotification());
        startLocationUpdates();
        return START_STICKY;
    }

    private void startLocationUpdates() {
        if (locationManager == null) return;
        if (ActivityCompat.checkSelfPermission(this, Manifest.permission.ACCESS_FINE_LOCATION) != PackageManager.PERMISSION_GRANTED
            && ActivityCompat.checkSelfPermission(this, Manifest.permission.ACCESS_COARSE_LOCATION) != PackageManager.PERMISSION_GRANTED) {
            Log.w(TAG, "Location permission missing; stopping foreground location service.");
            stopSelf();
            return;
        }
        try {
            if (locationManager.isProviderEnabled(LocationManager.GPS_PROVIDER)) {
                locationManager.requestLocationUpdates(LocationManager.GPS_PROVIDER, 10000L, 0f, this, Looper.getMainLooper());
            }
            if (locationManager.isProviderEnabled(LocationManager.NETWORK_PROVIDER)) {
                locationManager.requestLocationUpdates(LocationManager.NETWORK_PROVIDER, 15000L, 0f, this, Looper.getMainLooper());
            }
            Location last = locationManager.getLastKnownLocation(LocationManager.GPS_PROVIDER);
            if (last == null) last = locationManager.getLastKnownLocation(LocationManager.NETWORK_PROVIDER);
            if (last != null) onLocationChanged(last);
        } catch (SecurityException error) {
            Log.e(TAG, "Cannot start location updates", error);
            stopSelf();
        }
    }

    @Override
    public void onLocationChanged(Location location) {
        if (location == null || token == null || apiUrl == null) return;
        final String auth = token;
        final String endpoint = apiUrl.replaceAll("/+$", "") + "/conductor/ubicacion";
        final double latitude = location.getLatitude();
        final double longitude = location.getLongitude();

        NETWORK.execute(() -> {
            HttpURLConnection connection = null;
            try {
                URL url = new URL(endpoint);
                connection = (HttpURLConnection) url.openConnection();
                connection.setRequestMethod("PATCH");
                connection.setConnectTimeout(10000);
                connection.setReadTimeout(10000);
                connection.setDoOutput(true);
                connection.setRequestProperty("Authorization", "Bearer " + auth);
                connection.setRequestProperty("Accept", "application/json");
                connection.setRequestProperty("Content-Type", "application/json");
                JSONObject body = new JSONObject();
                body.put("latitud", latitude);
                body.put("longitud", longitude);
                byte[] bytes = body.toString().getBytes(StandardCharsets.UTF_8);
                try (OutputStream output = connection.getOutputStream()) {
                    output.write(bytes);
                }
                int status = connection.getResponseCode();
                if (status == 401 || status == 403) {
                    Log.w(TAG, "Session no longer authorized; stopping location service.");
                    stopSelf();
                } else if (status < 200 || status >= 300) {
                    Log.w(TAG, "Location update returned HTTP " + status);
                }
            } catch (Exception error) {
                Log.w(TAG, "Could not sync driver location", error);
            } finally {
                if (connection != null) connection.disconnect();
            }
        });
    }

    @Override
    public void onProviderEnabled(String provider) { }

    @Override
    public void onProviderDisabled(String provider) { }

    private void createNotificationChannel() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            NotificationChannel channel = new NotificationChannel(
                CHANNEL_ID, "Ubicación de conductor MOTRIX", NotificationManager.IMPORTANCE_LOW
            );
            channel.setDescription("Mantiene actualizada la ubicación mientras estás disponible para recibir viajes.");
            NotificationManager manager = getSystemService(NotificationManager.class);
            if (manager != null) manager.createNotificationChannel(channel);
        }
    }

    private Notification buildNotification() {
        Notification.Builder builder = Build.VERSION.SDK_INT >= Build.VERSION_CODES.O
            ? new Notification.Builder(this, CHANNEL_ID)
            : new Notification.Builder(this);
        return builder
            .setSmallIcon(android.R.drawable.ic_menu_mylocation)
            .setContentTitle("MOTRIX está activo")
            .setContentText("Compartiendo tu ubicación para recibir solicitudes cercanas.")
            .setOngoing(true)
            .build();
    }

    @Override
    public void onDestroy() {
        if (locationManager != null) {
            try { locationManager.removeUpdates(this); } catch (SecurityException ignored) { }
        }
        super.onDestroy();
    }

    @Override
    public IBinder onBind(Intent intent) { return null; }
}
