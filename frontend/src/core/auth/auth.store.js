import { defineStore } from 'pinia'
import http from '@/core/http/axios'

function readDeviceTrust() {
  try {
    return localStorage.getItem('erp_device_trust') || ''
  } catch {
    return ''
  }
}

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    token: localStorage.getItem('erp_token') || null,
    permissions: [],
  }),

  getters: {
    isAuthenticated: (state) => !!state.token,
  },

  actions: {
    /** Token de formulario de un solo uso (anti-CSRF / anti-automatizacion). */
    async fetchCsrf() {
      const { data } = await http.get('/login/csrf')
      return data.csrf_token
    },

    /**
     * Paso 1. Devuelve { mfaRequired: true, mfaToken } si el usuario tiene 2FA,
     * o completa la sesion y devuelve { mfaRequired: false }.
     */
    async login({ identifier, password, rememberDevice, csrfToken, honeypot }) {
      const { data } = await http.post('/login', {
        identifier,
        password,
        remember_device: !!rememberDevice,
        csrf_token: csrfToken,
        website_url: honeypot || '',
        device_trust: readDeviceTrust(),
      })
      if (data.mfa_required) {
        return { mfaRequired: true, mfaToken: data.mfa_token }
      }
      this.startSession(data)
      return { mfaRequired: false }
    },

    /** Paso 2: codigo TOTP de 6 digitos. */
    async verifyMfa(mfaToken, code) {
      const { data } = await http.post('/login/mfa', { mfa_token: mfaToken, code })
      this.startSession(data)
    },

    startSession(data) {
      this.token = data.token
      this.user = data.user
      this.permissions = data.permissions ?? []
      localStorage.setItem('erp_token', this.token)
      if (data.device_trust) {
        try {
          localStorage.setItem('erp_device_trust', data.device_trust)
        } catch {
          /* almacenamiento no disponible: se pedira 2FA en cada ingreso */
        }
      }
    },

    async fetchMe() {
      const { data } = await http.get('/me')
      this.user = data.user
      this.permissions = data.permissions ?? []
    },

    async logout() {
      try {
        await http.post('/logout')
      } finally {
        this.token = null
        this.user = null
        this.permissions = []
        localStorage.removeItem('erp_token')
      }
    },

    hasPermission(code) {
      return this.permissions.includes(code)
    },

    hasAnyPermission(codes = []) {
      return codes.some((c) => this.permissions.includes(c))
    },
  },
})
