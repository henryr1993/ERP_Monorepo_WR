import { ref } from 'vue'

// Estado compartido del panel (se conserva al cambiar de sección, como en el diseño original)
export const currentPeriod = ref('mes')
export const toast = ref({ visible: false, message: '' })

let toastTimeout
export function showToast(message) {
  toast.value = { visible: true, message }
  clearTimeout(toastTimeout)
  toastTimeout = setTimeout(() => (toast.value.visible = false), 3200)
}
