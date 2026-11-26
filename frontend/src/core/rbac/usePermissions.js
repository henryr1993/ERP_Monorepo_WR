import { useAuthStore } from '@/core/auth/auth.store'

/**
 * Composable de autorización para la UI.
 * IMPORTANTE: esto solo oculta/deshabilita elementos visuales.
 * La autorización real siempre se valida en el backend (middleware `permission:`).
 */
export function usePermissions() {
  const auth = useAuthStore()

  const can = (code) => auth.hasPermission(code)
  const canAny = (codes) => auth.hasAnyPermission(codes)

  return { can, canAny }
}
