<template>
  <div v-if="error" class="bg-white rounded-xl border border-slate-200/75 p-6 card-shadow text-sm text-slate-600">
    {{ error }}
  </div>

  <div v-else-if="!data" class="text-sm text-slate-500">Cargando panel…</div>

  <template v-else>
    <!-- Encabezado de Bienvenida y Selector de Periodo -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
      <div>
        <h1 class="text-xl sm:text-[22px] font-bold text-slate-800 tracking-tight flex items-center gap-2">
          ¡Bienvenido de nuevo, {{ auth.user?.name }}! <span class="text-2xl">👋</span>
        </h1>
        <p class="text-[13.5px] text-slate-500 mt-0.5">Esto es lo que está pasando en tu organización.</p>
      </div>

      <!-- Selector de Periodo -->
      <div class="relative self-start sm:self-auto">
        <button
          class="bg-white border border-slate-200 hover:border-slate-300 text-slate-700 text-xs sm:text-[13px] font-medium px-3.5 py-2 rounded-lg card-shadow flex items-center gap-2.5 transition"
          @click.stop="periodOpen = !periodOpen"
        >
          <Icon name="calendar" class="w-4 h-4 text-slate-500" />
          <span>{{ data.periodo.etiqueta }}</span>
          <Icon name="chevron-down" class="w-3.5 h-3.5 text-slate-400" />
        </button>
        <div v-show="periodOpen" class="absolute right-0 mt-1.5 w-44 bg-white rounded-xl shadow-lg border border-slate-200 py-1.5 z-40 text-xs sm:text-[13px]">
          <button
            v-for="p in data.periodos"
            :key="p.clave"
            class="w-full text-left px-3.5 py-2 hover:bg-slate-50 flex items-center justify-between"
            :class="data.periodo.clave === p.clave ? 'text-[#1b8a7a] font-semibold bg-[#f0f9f7]' : 'text-slate-600'"
            @click="changePeriod(p)"
          >
            <span>{{ p.etiqueta }}</span>
            <Icon v-if="data.periodo.clave === p.clave" name="check" class="w-3.5 h-3.5" />
          </button>
        </div>
      </div>
    </div>

    <!-- Fila de 6 Tarjetas KPI -->
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4 mb-5">
      <div
        v-for="kpi in data.kpis"
        :key="kpi.title"
        class="bg-white rounded-xl border border-slate-200/75 p-4 card-shadow hover:border-[#1b8a7a]/40 transition flex flex-col justify-between"
      >
        <div class="flex items-start gap-3">
          <div class="w-10 h-10 rounded-full bg-[#e4f3f0] text-[#1b8a7a] flex items-center justify-center shrink-0 mt-0.5">
            <Icon :name="kpi.icon" class="w-5 h-5" />
          </div>
          <div class="min-w-0">
            <p class="text-[12.5px] font-medium text-slate-600 leading-snug">{{ kpi.title }}</p>
            <p class="text-xl sm:text-[21px] font-bold text-slate-900 mt-1 tracking-tight">{{ kpi.value }}</p>
          </div>
        </div>
        <div class="mt-3 pt-1 flex items-center gap-1 text-[11.5px]">
          <span class="font-semibold flex items-center" :class="kpi.up ? 'text-[#1b8a7a]' : 'text-rose-600'">
            {{ kpi.up ? '▲' : '▼' }} {{ kpi.trend }}
          </span>
          <span class="text-slate-500 truncate">{{ kpi.sub }}</span>
        </div>
      </div>
    </div>

    <!-- Cuadrícula de 6 Gráficos -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
      <!-- 1: Tendencia -->
      <div class="bg-white rounded-xl border border-slate-200/75 p-5 card-shadow flex flex-col">
        <h2 class="text-[15px] font-semibold text-slate-800 mb-4">Tendencia de Apoyo / Recaudación ($ M)</h2>
        <div class="relative flex-1 min-h-[210px]"><canvas ref="cTrend"></canvas></div>
      </div>

      <!-- 2: Impacto por programa -->
      <div class="bg-white rounded-xl border border-slate-200/75 p-5 card-shadow flex flex-col">
        <h2 class="text-[15px] font-semibold text-slate-800 mb-3">Distribución de Impacto por Programa (%)</h2>
        <div class="flex-1 flex flex-col sm:flex-row items-center justify-between gap-4 min-h-[210px]">
          <div class="relative w-40 h-40 shrink-0">
            <canvas ref="cImpact"></canvas>
            <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
              <span class="text-sm font-bold text-slate-800">{{ data.impacto.centro }}</span>
            </div>
          </div>
          <div class="w-full space-y-2.5 text-[12px]">
            <div v-for="(l, i) in data.impacto.labels" :key="l" class="flex items-center justify-between gap-2">
              <div class="flex items-center gap-2 min-w-0">
                <span class="w-2.5 h-2.5 rounded-sm shrink-0" :style="{ backgroundColor: COLORS.impacto[i] }"></span>
                <span class="text-slate-600 truncate">{{ l }}</span>
              </div>
              <span class="font-bold text-slate-800">{{ data.impacto.data[i] }}%</span>
            </div>
          </div>
        </div>
      </div>

      <!-- 3: Top 5 países -->
      <div class="bg-white rounded-xl border border-slate-200/75 p-5 card-shadow flex flex-col">
        <h2 class="text-[15px] font-semibold text-slate-800 mb-4">Top 5 Países por Beneficiarios (K)</h2>
        <div class="relative flex-1 min-h-[210px]"><canvas ref="cCountries"></canvas></div>
      </div>

      <!-- 4: Donantes por categoría -->
      <div class="bg-white rounded-xl border border-slate-200/75 p-5 card-shadow flex flex-col">
        <h2 class="text-[15px] font-semibold text-slate-800 mb-3">Donantes por Categoría</h2>
        <div class="flex-1 flex flex-col sm:flex-row items-center justify-between gap-4 min-h-[210px]">
          <div class="relative w-40 h-40 shrink-0"><canvas ref="cDonors"></canvas></div>
          <div class="w-full space-y-2.5 text-[12px]">
            <div v-for="(l, i) in data.donantes.labels" :key="l" class="flex items-center justify-between gap-2">
              <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-sm shrink-0" :style="{ backgroundColor: COLORS.donantes[i] }"></span>
                <span class="text-slate-600">{{ l }}</span>
              </div>
              <span class="font-bold text-slate-800">{{ data.donantes.data[i] }}%</span>
            </div>
          </div>
        </div>
      </div>

      <!-- 5: Ayuda distribuida vs. meta -->
      <div class="bg-white rounded-xl border border-slate-200/75 p-5 card-shadow flex flex-col">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 mb-3">
          <h2 class="text-[15px] font-semibold text-slate-800">Ayuda Distribuida vs. Meta ($ M)</h2>
        </div>
        <div class="flex items-center justify-center gap-5 text-[11.5px] text-slate-600 mb-2">
          <div class="flex items-center gap-1.5">
            <span class="w-3 h-2 rounded-xs bg-[#1b9e8a] inline-block"></span>
            <span>Entregado (Cantidad)</span>
          </div>
          <div class="flex items-center gap-1.5">
            <span class="w-3 h-0.5 bg-[#1e5aa8] inline-block relative">
              <span class="w-1.5 h-1.5 rounded-full bg-[#1e5aa8] absolute -top-[2px] left-[3px]"></span>
            </span>
            <span>Meta ($ M)</span>
          </div>
        </div>
        <div class="relative flex-1 min-h-[190px]"><canvas ref="cCombo"></canvas></div>
      </div>

      <!-- 6: Gastos por categoría -->
      <div class="bg-white rounded-xl border border-slate-200/75 p-5 card-shadow flex flex-col">
        <h2 class="text-[15px] font-semibold text-slate-800 mb-3">Gastos por Categoría ($ M)</h2>
        <div class="flex-1 flex flex-col sm:flex-row items-center justify-between gap-4 min-h-[210px]">
          <div class="relative w-40 h-40 shrink-0">
            <canvas ref="cExpenses"></canvas>
            <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
              <span class="text-sm font-bold text-slate-800">{{ data.gastos.centro }}</span>
            </div>
          </div>
          <div class="w-full space-y-2 text-[12px]">
            <div v-for="(l, i) in data.gastos.labels" :key="l" class="flex items-center gap-2">
              <span class="w-2.5 h-2.5 rounded-sm shrink-0" :style="{ backgroundColor: COLORS.gastos[i] }"></span>
              <span class="text-slate-600 truncate">{{ l }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </template>
</template>

<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { Chart, registerables } from 'chart.js'
import Icon from './Icon.vue'
import { useAuthStore } from '@/core/auth/auth.store'
import { panelApi } from './panel.api'
import { currentPeriod, showToast } from './panel.state'

Chart.register(...registerables)

// Paleta del diseño original (la presentación vive en el front; los datos, en la base de datos)
const COLORS = {
  impacto: ['#1b8a7a', '#0f52ba', '#6b5b95', '#848fa5'],
  donantes: ['#1b8a7a', '#0f52ba', '#e67e22', '#7d5ba6'],
  gastos: ['#1b9e8a', '#e67e22', '#0f52ba', '#7d5ba6', '#d982b5'],
}

const auth = useAuthStore()
const data = ref(null)
const error = ref('')
const periodOpen = ref(false)
const cTrend = ref(null)
const cImpact = ref(null)
const cCountries = ref(null)
const cDonors = ref(null)
const cCombo = ref(null)
const cExpenses = ref(null)
let charts = []

async function load() {
  try {
    data.value = await panelApi.resumen(currentPeriod.value)
    currentPeriod.value = data.value.periodo.clave
    await nextTick()
    buildCharts(data.value)
  } catch (e) {
    error.value =
      e.response?.status === 403
        ? 'No tiene permisos para ver el panel de control.'
        : 'No se pudo cargar el panel. Verifique que el backend esté encendido.'
  }
}

function changePeriod(p) {
  periodOpen.value = false
  currentPeriod.value = p.clave
  destroyCharts()
  load().then(() => showToast(`Periodo actualizado: ${p.etiqueta}`))
}

function destroyCharts() {
  charts.forEach((c) => c.destroy())
  charts = []
}

function buildCharts(d) {
  destroyCharts()
  Chart.defaults.font.family = "'Inter', sans-serif"
  Chart.defaults.color = '#64748b'

  // 1. Tendencia (línea con degradado)
  const ctxTrend = cTrend.value.getContext('2d')
  const gradient = ctxTrend.createLinearGradient(0, 0, 0, 200)
  gradient.addColorStop(0, 'rgba(27, 158, 138, 0.32)')
  gradient.addColorStop(1, 'rgba(27, 158, 138, 0.02)')
  // El diseño fija el eje en 0-25; si un periodo supera ese tope (ej. "Este año") se amplía para no recortar la línea
  const maxTrend = Math.max(...d.tendencia.data)
  const trendMax = maxTrend > 25 ? Math.ceil(maxTrend / 10) * 10 : 25
  charts.push(
    new Chart(ctxTrend, {
      type: 'line',
      data: {
        labels: d.tendencia.labels,
        datasets: [{
          label: 'Recaudación ($ M)', data: d.tendencia.data, borderColor: '#1b9e8a', backgroundColor: gradient,
          borderWidth: 2, fill: true, tension: 0.15, pointBackgroundColor: '#1b9e8a', pointBorderColor: '#ffffff',
          pointBorderWidth: 1.5, pointRadius: 4, pointHoverRadius: 6,
        }],
      },
      options: {
        responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } },
        scales: {
          x: { grid: { display: false }, border: { display: false } },
          y: { min: 0, max: trendMax, ticks: { stepSize: trendMax > 25 ? 10 : 5 }, grid: { color: '#f1f5f9' }, border: { display: false } },
        },
      },
    }),
  )

  const doughnut = (el, labels, values, colors, cutout) =>
    new Chart(el.getContext('2d'), {
      type: 'doughnut',
      data: { labels, datasets: [{ data: values, backgroundColor: colors, borderWidth: 0, hoverOffset: 4 }] },
      options: { responsive: true, maintainAspectRatio: false, cutout, plugins: { legend: { display: false } } },
    })

  // 2. Dona: impacto por programa
  charts.push(doughnut(cImpact.value, d.impacto.labels, d.impacto.data, COLORS.impacto, '64%'))

  // 3. Barras horizontales: top 5 países
  const valueLabelsPlugin = {
    id: 'valueLabels',
    afterDatasetsDraw(chart) {
      const { ctx } = chart
      ctx.save()
      ctx.font = '600 11px Inter, sans-serif'
      ctx.fillStyle = '#1b8a7a'
      ctx.textAlign = 'left'
      ctx.textBaseline = 'middle'
      chart.getDatasetMeta(0).data.forEach((bar, i) => {
        ctx.fillText(chart.data.datasets[0].data[i].toFixed(1) + 'K', bar.x + 6, bar.y)
      })
      ctx.restore()
    },
  }
  charts.push(
    new Chart(cCountries.value.getContext('2d'), {
      type: 'bar',
      data: {
        labels: d.paises.labels,
        datasets: [{ label: 'Beneficiarios (K)', data: d.paises.data, backgroundColor: '#1b9e8a', borderRadius: 3, barThickness: 16 }],
      },
      options: {
        indexAxis: 'y', responsive: true, maintainAspectRatio: false, layout: { padding: { right: 42 } },
        plugins: { legend: { display: false } },
        scales: {
          x: { min: 0, max: 50, ticks: { stepSize: 10, callback: (v) => v / 10 }, grid: { color: '#f1f5f9' }, border: { display: false } },
          y: { grid: { display: false }, border: { display: false }, ticks: { color: '#334155', font: { weight: '500', size: 12 } } },
        },
      },
      plugins: [valueLabelsPlugin],
    }),
  )

  // 4. Dona: donantes
  charts.push(doughnut(cDonors.value, d.donantes.labels, d.donantes.data, COLORS.donantes, '62%'))

  // 5. Combinado: ayuda distribuida vs. meta
  charts.push(
    new Chart(cCombo.value.getContext('2d'), {
      data: {
        labels: d.combo.labels,
        datasets: [
          { type: 'line', label: 'Meta ($ M)', data: d.combo.linea, borderColor: '#1e5aa8', backgroundColor: '#1e5aa8', borderWidth: 2, pointRadius: 3.5, tension: 0.1, yAxisID: 'y1' },
          { type: 'bar', label: 'Entregado (Cantidad)', data: d.combo.barras, backgroundColor: '#1b9e8a', borderRadius: 3, barThickness: 22, yAxisID: 'y' },
        ],
      },
      options: {
        responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } },
        scales: {
          x: { grid: { display: false }, border: { display: false } },
          y: { type: 'linear', position: 'left', min: 0, max: 500, ticks: { stepSize: 100 }, grid: { color: '#f1f5f9' }, border: { display: false } },
          y1: { type: 'linear', position: 'right', min: 0, max: 25, ticks: { stepSize: 5 }, grid: { drawOnChartArea: false }, border: { display: false } },
        },
      },
    }),
  )

  // 6. Dona: gastos
  charts.push(doughnut(cExpenses.value, d.gastos.labels, d.gastos.data, COLORS.gastos, '64%'))
}

function closePeriod() {
  periodOpen.value = false
}

onMounted(() => {
  document.addEventListener('click', closePeriod)
  load()
})
onBeforeUnmount(() => {
  document.removeEventListener('click', closePeriod)
  destroyCharts()
})
</script>
