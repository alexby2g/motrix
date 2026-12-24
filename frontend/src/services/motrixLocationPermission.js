import { registerPlugin } from '@capacitor/core'

const MotrixLocationPermission = registerPlugin('MotrixLocationPermission')

/**
 * Solicita ubicación en primer plano usando el diálogo nativo de Android.
 * No solicita ACCESS_BACKGROUND_LOCATION: el servicio foreground se inicia
 * desde el panel visible y funciona con permiso de ubicación mientras se usa.
 */
export async function solicitarPermisoUbicacion() {
  if (!window?.Capacitor?.isNativePlatform?.()) return true

  try {
    const estado = await MotrixLocationPermission.checkPermissions()
    if (estado?.location === 'granted') return true

    const resultado = await MotrixLocationPermission.requestPermissions()
    return resultado?.location === 'granted'
  } catch (error) {
    console.warn('No se pudo solicitar el permiso nativo de ubicación MOTRIX:', error)
    return false
  }
}
