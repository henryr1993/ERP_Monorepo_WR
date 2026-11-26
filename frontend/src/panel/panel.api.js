import http from '@/core/http/axios'

export const panelApi = {
  menu: () => http.get('/panel/menu').then((r) => r.data.items),
  resumen: (periodo) => http.get('/panel/resumen', { params: { periodo } }).then((r) => r.data),
  notificaciones: () => http.get('/panel/notificaciones').then((r) => r.data),
  programa: (slug) => http.get(`/panel/programas/${encodeURIComponent(slug)}`).then((r) => r.data),
  crearProyecto: (slug, datos) => http.post(`/panel/programas/${encodeURIComponent(slug)}/proyectos`, datos).then((r) => r.data.item),

  /** Descarga el CSV con el token Bearer y lo entrega al navegador. */
  async exportar(slug) {
    const res = await http.get(`/panel/programas/${encodeURIComponent(slug)}/exportar`, { responseType: 'blob' })
    const match = /filename="?([^";]+)"?/.exec(res.headers['content-disposition'] || '')
    const url = URL.createObjectURL(res.data)
    const a = document.createElement('a')
    a.href = url
    a.download = match ? match[1] : `${slug}.csv`
    document.body.appendChild(a)
    a.click()
    a.remove()
    setTimeout(() => URL.revokeObjectURL(url), 1000)
  },
}
