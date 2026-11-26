export default [
  {
    path: '/inventario',
    name: 'inventario.list',
    component: () => import('./views/ProductoListView.vue'),
    meta: { permission: 'inventario.ver' },
  },
]
