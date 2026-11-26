export default [
  {
    path: '/finanzas',
    name: 'finanzas.list',
    component: () => import('./views/FinanzasDashboardView.vue'),
    meta: { permission: 'finanzas.ver' },
  },
]
