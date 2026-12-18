import { registerPlugin } from '@capacitor/core'
import { API_URL } from 'src/config/runtime.js'

const BackgroundLocation = registerPlugin('BackgroundLocation')

// Evita enviar START repetidamente desde el refresco REST del panel.
// La promesa compartida también evita dos arranques simultáneos.
let servicioActivo = false
let inicioEnCurso = null

export async function iniciarUbicacionEnSegundoPlano() {
  if (!window?.Capacitor?.isNativePlatform?.()) return false
  if (servicioActivo) return true
  if (inicioEnCurso) return inicioEnCurso

  const token = String(localStorage.getItem('motrix_token') || '').trim()
  if (!token) return false

  inicioEnCurso = (async () => {
    try {
      await BackgroundLocation.start({ token, apiUrl: API_URL })
      servicioActivo = true
      return true
    } catch (error) {
      servicioActivo = false
      console.warn('No se pudo iniciar ubicación persistente MOTRIX:', error)
      return false
    } finally {
      inicioEnCurso = null
    }
  })()

  return inicioEnCurso
}

export async function detenerUbicacionEnSegundoPlano() {
  if (!window?.Capacitor?.isNativePlatform?.()) return false
  if (inicioEnCurso) {
    await inicioEnCurso.catch(() => false)
  }
  if (!servicioActivo) return true

  try {
    await BackgroundLocation.stop()
    servicioActivo = false
    return true
  } catch (error) {
    console.warn('No se pudo detener ubicación persistente MOTRIX:', error)
    return false
  }
}
