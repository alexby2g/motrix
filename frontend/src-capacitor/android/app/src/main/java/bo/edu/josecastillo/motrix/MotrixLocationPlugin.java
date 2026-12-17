package bo.edu.josecastillo.motrix;

import android.content.Intent;

import androidx.core.content.ContextCompat;

import com.getcapacitor.JSObject;
import com.getcapacitor.Plugin;
import com.getcapacitor.PluginCall;
import com.getcapacitor.PluginMethod;
import com.getcapacitor.annotation.CapacitorPlugin;

@CapacitorPlugin(name = "MotrixLocation")
public class MotrixLocationPlugin extends Plugin {
    @PluginMethod
    public void startTracking(PluginCall call) {
        String token = call.getString("token", "");
        String apiUrl = call.getString("apiUrl", "");
        if (token.trim().isEmpty() || apiUrl.trim().isEmpty()) {
            call.reject("Falta el token de sesión o la dirección del servidor.");
            return;
        }
        Intent intent = new Intent(getContext(), MotrixLocationService.class);
        intent.putExtra("token", token);
        intent.putExtra("apiUrl", apiUrl);
        try {
            ContextCompat.startForegroundService(getContext(), intent);
            JSObject result = new JSObject();
            result.put("started", true);
            call.resolve(result);
        } catch (Exception error) {
            call.reject("No se pudo iniciar el seguimiento GPS en segundo plano.", error);
        }
    }

    @PluginMethod
    public void stopTracking(PluginCall call) {
        getContext().stopService(new Intent(getContext(), MotrixLocationService.class));
        getContext().getSharedPreferences("motrix_location", 0)
            .edit().remove("token").remove("apiUrl").apply();
        JSObject result = new JSObject();
        result.put("stopped", true);
        call.resolve(result);
    }
}
