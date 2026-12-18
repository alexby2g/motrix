import { registerPlugin } from '@capacitor/core'
import { API_URL } from 'src/config/runtime.js'

// Servicio Android persistente: solo se inicia mientras el conductor está disponible o tiene un viaje activo.
const BackgroundLocation = registerPlugin('BackgroundLocation')

export async function iniciarUbicacionEnSegundoPlano() {
  if (!window?.Capacitor?.isNativePlatform?.()) return false

  const token = String(localStorage.getItem('motrix_token') || '').trim()
  if (!token) return false

  try {
    await BackgroundLocation.start({ token, apiUrl: API_URL })
    return true
  } catch (error) {
    console.warn('No se pudo iniciar ubicación persistente MOTRIX:', error)
    return false
  }
}

export async function detenerUbicacionEnSegundoPlano() {
  if (!window?.Capacitor?.isNativePlatform?.()) return false
  try {
    await BackgroundLocation.stop()
    return true
  } catch (error) {
    console.warn('No se pudo detener ubicación persistente MOTRIX:', error)
    return false
  }
}
