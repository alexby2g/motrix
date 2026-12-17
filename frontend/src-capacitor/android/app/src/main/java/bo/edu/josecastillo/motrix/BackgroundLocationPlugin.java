package bo.edu.josecastillo.motrix;

import android.content.Intent;
import android.os.Build;

import com.getcapacitor.Plugin;
import com.getcapacitor.PluginCall;
import com.getcapacitor.PluginMethod;
import com.getcapacitor.annotation.CapacitorPlugin;

@CapacitorPlugin(name = "BackgroundLocation")
public class BackgroundLocationPlugin extends Plugin {
    @PluginMethod
    public void start(PluginCall call) {
        String token = call.getString("token", "");
        String apiUrl = call.getString("apiUrl", "");
        if (token.isEmpty() || apiUrl.isEmpty()) {
            call.reject("Falta el token o la URL del servidor.");
            return;
        }

        Intent intent = new Intent(getContext(), LocationForegroundService.class);
        intent.setAction(LocationForegroundService.ACTION_START);
        intent.putExtra(LocationForegroundService.EXTRA_TOKEN, token);
        intent.putExtra(LocationForegroundService.EXTRA_API_URL, apiUrl);

        try {
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                getContext().startForegroundService(intent);
            } else {
                getContext().startService(intent);
            }
            call.resolve();
        } catch (Exception error) {
            call.reject("No se pudo iniciar el seguimiento en segundo plano.", error);
        }
    }

    @PluginMethod
    public void stop(PluginCall call) {
        Intent intent = new Intent(getContext(), LocationForegroundService.class);
        intent.setAction(LocationForegroundService.ACTION_STOP);
        getContext().startService(intent);
        call.resolve();
    }
}
