import { defineStore } from 'pinia'
import inventarioApi from '../services/inventario.api'

export const useInventarioStore = defineStore('inventario', {
  state: () => ({
    productos: [],
    loading: false,
  }),
  actions: {
    async cargarProductos() {
      this.loading = true
      try {
        const { data } = await inventarioApi.listarProductos()
        this.productos = data.data ?? data
      } finally {
        this.loading = false
      }
    },
  },
})
