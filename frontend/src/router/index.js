import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/core/auth/auth.store'

import inventarioRoutes from '@/modules/inventario/routes'
import facturacionRoutes from '@/modules/facturacion/routes'
import finanzasRoutes from '@/modules/finanzas/routes'
import rrhhRoutes from '@/modules/rrhh/routes'

const moduleRoutes = [
  ...inventarioRoutes,
  ...facturacionRoutes,
  ...finanzasRoutes,
  ...rrhhRoutes,
]

const routes = [
  {
    path: '/login',
    name: 'login',
    component: () => import('@/core/auth/LoginView.vue'),
    meta: { public: true },
  },
  {
    // Panel de control (tablero World Renew): es lo primero que se ve despues del login
    path: '/',
    component: () => import('@/panel/PanelLayout.vue'),
    children: [
      { path: '', name: 'home', component: () => import('@/panel/HomeView.vue') },
      { path: 'panel/:slug', name: 'programa', component: () => import('@/panel/ProgramaView.vue') },
    ],
  },
  {
    // Modulos del ERP (inventario, facturacion, finanzas, rrhh); se acceden por su URL
    path: '/',
    component: () => import('@/core/layout/AppShell.vue'),
    children: [...moduleRoutes],
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

// Guard global: exige sesión válida y, si la ruta declara permiso, lo valida
router.beforeEach((to) => {
  const auth = useAuthStore()

  if (!to.meta.public && !auth.isAuthenticated) {
    return { name: 'login' }
  }

  // Ya autenticado no tiene sentido volver al login
  if (to.name === 'login' && auth.isAuthenticated) {
    return { name: 'home' }
  }

  if (to.meta.permission && !auth.hasPermission(to.meta.permission)) {
    return { name: 'home' }
  }

  return true
})

export default router
