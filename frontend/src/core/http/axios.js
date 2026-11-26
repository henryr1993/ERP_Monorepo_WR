import axios from 'axios'
import { useAuthStore } from '@/core/auth/auth.store'
import router from '@/router'

const http = axios.create({
  baseURL: import.meta.env.VITE_API_URL,
  withCredentials: false, // autenticacion por token Bearer, sin cookies ni CSRF
  headers: {
    Accept: 'application/json',
  },
})

// Adjunta el token Bearer si se usa el flujo de token API (no cookie)
http.interceptors.request.use((config) => {
  const auth = useAuthStore()
  if (auth.token) {
    config.headers.Authorization = `Bearer ${auth.token}`
  }
  return config
})

// Maneja sesión vencida (401) y permisos insuficientes (403) de forma centralizada
http.interceptors.response.use(
  (response) => response,
  (error) => {
    const auth = useAuthStore()

    if (error.response?.status === 401) {
      auth.logout()
      router.push({ name: 'login' })
    }

    if (error.response?.status === 403) {
      // El componente que hizo la llamada decide cómo mostrar este error;
      // aquí solo se deja pasar el error ya tipado.
      error.isForbidden = true
    }

    return Promise.reject(error)
  },
)

export default http
