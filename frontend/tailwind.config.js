/** Tailwind solo para el panel de control. Preflight desactivado: el login tiene su propio CSS acotado. */
export default {
  content: ['./index.html', './src/panel/**/*.{vue,js}'],
  corePlugins: { preflight: false },
  theme: { extend: {} },
  plugins: [],
}
