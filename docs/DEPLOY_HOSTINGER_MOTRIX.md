# MOTRIX — puesta en marcha del backend en Hostinger

Este procedimiento corresponde al backend Laravel que la APK usa en
`https://backend.motrixbolivia.com/api`. No despliega la APK ni el frontend.

## Antes de publicar

1. Confirmar en Hostinger que el dominio `backend.motrixbolivia.com` apunta a la carpeta pública de Laravel.
2. Hacer una copia de seguridad de los archivos del backend y un respaldo completo de la base de datos.
3. Confirmar que el PHP del dominio sea 8.2 o superior y que las extensiones requeridas por Laravel estén habilitadas.
4. Mantener el archivo `.env` que ya funciona en producción. No reemplazarlo con un ejemplo ni subirlo a GitHub.
5. No ejecutar migraciones en producción hasta revisar el SQL y confirmar que no elimina ni reinicia datos.

## Tarea CRON obligatoria para asignar y reasignar viajes

El backend registra en `backend/routes/console.php` esta tarea:

```bash
php artisan motrix:dispatch-pending-requests
```

Está programada con `everyMinute()`. Laravel solo la ejecuta automáticamente si el servidor llama al scheduler cada minuto.

En Hostinger, abre **Avanzado → Tareas cron** (el nombre puede variar) y crea una tarea cada minuto con este comando, reemplazando las rutas por las reales de tu cuenta:

```bash
cd /RUTA/REAL/AL/PROYECTO/backend && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

Usa la versión PHP 8.2 o superior que tenga asignada la cuenta. Si Hostinger muestra la ruta de PHP en su panel, usa esa ruta en lugar de `/usr/bin/php`.

**Importante:** la carpeta del proyecto es la que contiene `artisan`; no necesariamente es `public_html`. El dominio debe servir la carpeta `public` de Laravel. No publiques el archivo `.env` ni la carpeta completa del proyecto dentro de una carpeta accesible públicamente.

## Comprobación después de instalar

Desde la terminal SSH de Hostinger, situado en la carpeta que contiene `artisan`, ejecutar:

```bash
php artisan schedule:list
php artisan motrix:dispatch-pending-requests
```

El primer comando debe mostrar `motrix:dispatch-pending-requests` cada minuto. El segundo debe terminar sin error y mostrar cuántas solicitudes revisó y cuántas asignaciones notificó.

Para comprobar el resto de requisitos de producción:

```bash
php artisan motrix:check-production
```

No todos los comandos tienen que devolver asignaciones: si no hay solicitudes pendientes o conductores elegibles, el contador puede ser cero. Lo importante es que no haya errores y que la tarea CRON ejecute el scheduler continuamente.

## Qué hace la lógica de asignación

- Elige primero al conductor elegible más cercano; no aplica un límite de 4 km en la consulta de asignación.
- Excluye conductores que rechazaron la solicitud y conductores ocupados.
- Si el conductor asignado no responde en 45 segundos, el scheduler revisa la solicitud y permite reasignarla.
- El conductor debe estar activo, disponible, habilitado y con conexión reciente.
- La notificación push requiere credenciales FCM correctas y un dispositivo registrado.

## Precauciones

- No compartas el contenido de `.env`, contraseñas, tokens ni claves privadas.
- No borres `vendor`, `storage`, `bootstrap/cache` ni la base de datos para “limpiar” una instalación.
- No ejecutes `migrate:fresh`, `db:wipe` ni comandos destructivos en producción.
- El cambio de código en GitHub no actualiza Hostinger automáticamente. El backend debe desplegarse por separado y verificarse allí.
- Android puede mantener la ubicación mediante un servicio en primer plano con permisos y notificación, pero una aplicación detenida forzosamente por Android/usuario no puede garantizar recibir solicitudes hasta volver a abrirse.
