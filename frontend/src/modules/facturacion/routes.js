export default [
  {
    path: '/facturacion',
    name: 'facturacion.list',
    component: () => import('./views/FacturaListView.vue'),
    meta: { permission: 'facturacion.ver' },
  },
]
