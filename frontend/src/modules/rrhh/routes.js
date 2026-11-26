export default [
  {
    path: '/rrhh',
    name: 'rrhh.list',
    component: () => import('./views/EmpleadoListView.vue'),
    meta: { permission: 'rrhh.ver' },
  },
]
