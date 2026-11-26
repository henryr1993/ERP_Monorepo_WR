import http from '@/core/http/axios'

export default {
  listarProductos(params = {}) {
    return http.get('/inventario/productos', { params })
  },
  crearProducto(payload) {
    return http.post('/inventario/productos', payload)
  },
  actualizarProducto(id, payload) {
    return http.put(`/inventario/productos/${id}`, payload)
  },
}
