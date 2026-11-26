<template>
  <div class="wr-login">
    <main class="auth-wrapper" aria-labelledby="login-heading">
      <section class="auth-card" role="region">
        <!-- Encabezado con logo -->
        <header class="auth-header">
          <div class="brand-logo-wrap">
            <img :src="logoUrl" alt="Logotipo de World Renew" class="brand-logo" />
          </div>
          <span class="brand-name">World Renew</span>
          <h1 id="login-heading">Iniciar sesión en el espacio de trabajo</h1>
          <p class="auth-subtitle">Conexión cifrada TLS 1.3 · Autenticación Empresarial</p>
        </header>

        <!-- Alerta global de seguridad / bloqueo -->
        <div
          v-if="alert.text"
          class="alert-box"
          :class="{ success: alert.success }"
          role="alert"
          aria-live="assertive"
        >
          {{ alert.text }}
        </div>

        <!-- PASO 1: credenciales -->
        <form v-show="step === 1" novalidate autocomplete="on" @submit.prevent="onSubmit">
          <input type="hidden" name="csrf_token" :value="csrfToken" />
          <input type="hidden" name="client" value="web" />
          <input
            id="honeypot"
            v-model="honeypot"
            type="text"
            name="website_url"
            class="sr-only"
            tabindex="-1"
            autocomplete="off"
          />

          <div class="form-group">
            <label for="identifier">Correo corporativo o ID de empleado</label>
            <div class="input-container">
              <input
                id="identifier"
                v-model="identifier"
                type="text"
                name="identifier"
                placeholder="usuario@worldrenew.org o WR-10492"
                autocomplete="username"
                spellcheck="false"
                autocapitalize="none"
                required
                :disabled="locked"
                :aria-invalid="identifierError ? 'true' : undefined"
                aria-describedby="identifier-error"
                @blur="validateIdentifier"
              />
            </div>
            <span id="identifier-error" class="field-error" aria-live="polite">{{ identifierError }}</span>
          </div>

          <div class="form-group">
            <div class="label-row">
              <label for="password">Contraseña</label>
              <a href="#recovery" class="link-primary" @click.prevent="onRecovery">¿Olvidaste tu contraseña?</a>
            </div>
            <div class="input-container">
              <input
                id="password"
                v-model="password"
                :type="showPassword ? 'text' : 'password'"
                name="password"
                placeholder="Mínimo 12 caracteres"
                autocomplete="current-password"
                required
                :disabled="locked"
                :aria-invalid="passwordError ? 'true' : undefined"
                aria-describedby="password-requirements password-error"
                @input="passwordError = ''"
                @keyup="onKeyup"
              />
              <button
                type="button"
                class="btn-icon"
                aria-label="Mostrar u ocultar contraseña"
                :aria-pressed="String(showPassword)"
                @click="showPassword = !showPassword"
              >
                {{ showPassword ? 'Ocultar' : 'Mostrar' }}
              </button>
            </div>

            <div v-if="capsLock" class="caps-warning" role="status">Bloq Mayús está activado</div>

            <div class="strength-meter" aria-hidden="true">
              <div class="strength-bar" :style="{ width: strength.width, backgroundColor: strength.color }"></div>
            </div>

            <ul id="password-requirements" class="req-list">
              <li :class="{ valid: rules.length }">Mínimo 12 caracteres</li>
              <li :class="{ valid: rules.upper }">Una letra mayúscula (A-Z)</li>
              <li :class="{ valid: rules.lower }">Una letra minúscula (a-z)</li>
              <li :class="{ valid: rules.number }">Un número (0-9)</li>
              <li :class="{ valid: rules.symbol }">Un carácter especial (!@#$%^&amp;*)</li>
            </ul>
            <span id="password-error" class="field-error" aria-live="polite">{{ passwordError }}</span>
          </div>

          <div class="form-options">
            <label class="checkbox-label">
              <input v-model="rememberDevice" type="checkbox" name="remember_device" />
              <span>Confiar en este dispositivo por 12 horas</span>
            </label>
          </div>

          <button type="submit" class="btn-primary" :disabled="locked || loading">
            {{ loading ? 'Verificando credenciales...' : 'Continuar de forma segura' }}
          </button>

          <div class="divider"><span>o continuar con identidad federada</span></div>

          <div class="sso-grid">
            <button type="button" class="btn-secondary" @click="showAlert('Flujo listo para integrar navigator.credentials.get() (WebAuthn / FIDO2).', true)">
              Llave de acceso (Passkey / FIDO2)
            </button>
            <button type="button" class="btn-secondary" @click="showAlert('Redirigiendo al proveedor de identidad corporativo SAML 2.0 / OIDC...', true)">
              SSO Corporativo (SAML 2.0)
            </button>
          </div>
        </form>

        <!-- PASO 2: verificación en dos pasos -->
        <form v-show="step === 2" novalidate @submit.prevent="onVerifyMfa">
          <div class="mfa-header">
            <h2>Verificación en dos pasos (2FA)</h2>
            <p>Introduce el código de 6 dígitos generado por tu aplicación autenticadora.</p>
          </div>

          <div class="otp-group" role="group" aria-label="Código de verificación de 6 dígitos">
            <input
              v-for="(_, i) in otp"
              :key="i"
              :ref="(el) => (otpEls[i] = el)"
              v-model="otp[i]"
              type="text"
              inputmode="numeric"
              maxlength="1"
              autocomplete="one-time-code"
              class="otp-input"
              :aria-label="`Dígito ${i + 1}`"
              @input="onOtpInput($event, i)"
              @keydown="onOtpKeydown($event, i)"
              @paste="onOtpPaste"
            />
          </div>

          <span class="field-error" aria-live="polite">{{ mfaError }}</span>

          <button type="submit" class="btn-primary" :disabled="loading">
            {{ loading ? 'Verificando...' : 'Verificar y acceder' }}
          </button>
          <button type="button" class="btn-ghost" @click="backToLogin">← Volver a credenciales</button>
        </form>

        <footer class="auth-footer">
          <span>World Renew</span> · <span>ISO/IEC 27001</span> · <span>WCAG AAA</span>
        </footer>
      </section>
    </main>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/core/auth/auth.store'
import logoUrl from '@/assets/world-renew-logo.jpg'
import './login.css'

// Mismos parámetros de seguridad que el diseño original
const CONFIG = {
  MAX_ATTEMPTS: 5,
  LOCKOUT_SECONDS: 30,
  MIN_PASSWORD_LENGTH: 12,
  EMAIL_REGEX: /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/,
  STAFF_ID_REGEX: /^WR-\d{5,8}$/i,
}

const auth = useAuthStore()
const router = useRouter()

const step = ref(1)
const identifier = ref('')
const password = ref('')
const honeypot = ref('')
const rememberDevice = ref(false)
const showPassword = ref(false)
const capsLock = ref(false)
const loading = ref(false)
const locked = ref(false)
const csrfToken = ref('')
const mfaToken = ref('')
const identifierError = ref('')
const passwordError = ref('')
const mfaError = ref('')
const alert = reactive({ text: '', success: false })
const otp = reactive(['', '', '', '', '', ''])
const otpEls = []

let failedAttempts = 0
let lockoutTimer = null

/* ---------- Política de contraseña + barra de entropía ---------- */
const rules = computed(() => {
  const p = password.value
  return {
    length: p.length >= CONFIG.MIN_PASSWORD_LENGTH,
    upper: /[A-Z]/.test(p),
    lower: /[a-z]/.test(p),
    number: /\d/.test(p),
    symbol: /[^A-Za-z0-9\s]/.test(p),
  }
})
const score = computed(() => Object.values(rules.value).filter(Boolean).length)
const strength = computed(() => ({
  width: `${(score.value / 5) * 100}%`,
  color: score.value <= 2 ? '#c81e1e' : score.value <= 4 ? '#d97706' : '#4e00db',
}))

function sanitizeInput(value) {
  return value.replace(/[<>"'`;(){}\\]/g, '').trim()
}

function validateIdentifier() {
  const clean = sanitizeInput(identifier.value)
  identifier.value = clean
  if (!clean) {
    identifierError.value = 'El correo corporativo o ID de empleado es obligatorio.'
    return false
  }
  if (!CONFIG.EMAIL_REGEX.test(clean) && !CONFIG.STAFF_ID_REGEX.test(clean)) {
    identifierError.value = 'Formato inválido. Usa correo corporativo o WR-XXXXX.'
    return false
  }
  identifierError.value = ''
  return true
}

/* ---------- Alertas y bloqueo ---------- */
function showAlert(text, success = false) {
  alert.text = text
  alert.success = success
}
function hideAlert() {
  alert.text = ''
  alert.success = false
}

function triggerLockout(seconds = CONFIG.LOCKOUT_SECONDS) {
  let remaining = seconds
  locked.value = true
  clearInterval(lockoutTimer)
  const tick = () => {
    showAlert(`Demasiados intentos fallidos. Bloqueado por seguridad durante ${remaining}s.`)
    remaining--
    if (remaining < 0) {
      clearInterval(lockoutTimer)
      failedAttempts = 0
      locked.value = false
      hideAlert()
    }
  }
  tick()
  lockoutTimer = setInterval(tick, 1000)
}

function registerFailure() {
  failedAttempts++
  if (failedAttempts >= CONFIG.MAX_ATTEMPTS) triggerLockout()
}

function onKeyup(e) {
  capsLock.value = !!(e.getModifierState && e.getModifierState('CapsLock'))
}

function onRecovery() {
  showAlert('Para restablecer tu contraseña contacta al administrador del sistema.', true)
}

async function refreshCsrf() {
  try {
    csrfToken.value = await auth.fetchCsrf()
  } catch {
    csrfToken.value = ''
  }
}

/* ---------- Paso 1: credenciales ---------- */
async function onSubmit() {
  hideAlert()
  if (honeypot.value !== '') return // bot: se ignora en silencio

  const validId = validateIdentifier()
  const validPwd = score.value === 5
  if (!validPwd) passwordError.value = 'La contraseña debe cumplir los 5 requisitos de seguridad.'
  if (!validId || !validPwd) {
    registerFailure()
    return
  }

  loading.value = true
  try {
    if (!csrfToken.value) await refreshCsrf()
    const res = await auth.login({
      identifier: identifier.value,
      password: password.value,
      rememberDevice: rememberDevice.value,
      csrfToken: csrfToken.value,
      honeypot: honeypot.value,
    })
    failedAttempts = 0
    if (res.mfaRequired) {
      mfaToken.value = res.mfaToken
      step.value = 2
      requestAnimationFrame(() => otpEls[0]?.focus())
    } else {
      router.push({ name: 'home' })
    }
  } catch (e) {
    handleError(e)
    await refreshCsrf() // el token de formulario es de un solo uso
  } finally {
    loading.value = false
  }
}

function handleError(e) {
  const status = e.response?.status
  const data = e.response?.data
  if (!e.response) {
    showAlert('No se pudo conectar con el servidor. Verifica que el backend esté encendido.')
    return
  }
  if (status === 429) {
    triggerLockout(data?.retry_after || CONFIG.LOCKOUT_SECONDS)
    return
  }
  if (status === 422 && data?.errors?.password) {
    passwordError.value = data.errors.password[0]
    return
  }
  if (status === 422 && data?.errors?.identifier && data.message !== 'Credenciales inválidas.') {
    identifierError.value = data.errors.identifier[0]
    return
  }
  showAlert(data?.message || 'Credenciales inválidas.')
  if (status === 422) registerFailure()
}

/* ---------- Paso 2: OTP de 6 dígitos ---------- */
function onOtpInput(e, i) {
  const digit = e.target.value.replace(/\D/g, '')
  e.target.value = digit
  otp[i] = digit
  if (digit && i < otp.length - 1) otpEls[i + 1]?.focus()
}
function onOtpKeydown(e, i) {
  if (e.key === 'Backspace' && !e.target.value && i > 0) otpEls[i - 1]?.focus()
}
function onOtpPaste(e) {
  e.preventDefault()
  const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6)
  pasted.split('').forEach((d, i) => (otp[i] = d))
  if (pasted.length > 0) otpEls[Math.min(pasted.length, 5)]?.focus()
}

async function onVerifyMfa() {
  const code = otp.join('')
  if (code.length !== 6) {
    mfaError.value = 'Introduce los 6 dígitos del código.'
    return
  }
  mfaError.value = ''
  loading.value = true
  try {
    await auth.verifyMfa(mfaToken.value, code)
    router.push({ name: 'home' })
  } catch (e) {
    const status = e.response?.status
    if (status === 419) {
      backToLogin()
      showAlert(e.response.data?.message || 'La verificación expiró.')
    } else if (status === 429) {
      mfaError.value = e.response.data?.message || 'Demasiados intentos.'
    } else {
      mfaError.value = e.response?.data?.message || 'Error al validar el código MFA.'
    }
    otp.fill('')
  } finally {
    loading.value = false
  }
}

async function backToLogin() {
  step.value = 1
  mfaToken.value = ''
  mfaError.value = ''
  otp.fill('')
  password.value = ''
  hideAlert()
  await refreshCsrf()
}

onMounted(refreshCsrf)
onBeforeUnmount(() => clearInterval(lockoutTimer))
</script>
