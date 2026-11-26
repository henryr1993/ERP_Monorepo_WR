<template>
  <div v-if="error" class="bg-white rounded-xl border border-slate-200/75 p-6 card-shadow text-sm text-slate-600">
    {{ error }}
  </div>

  <div v-else-if="!page" class="text-sm text-slate-500">Cargando…</div>

  <template v-else>
    <!-- Breadcrumb y Encabezado -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
      <div>
        <div class="flex items-center gap-2 text-xs text-slate-500 mb-1.5">
          <button class="hover:text-[#1b8a7a] font-medium" @click="$router.push({ name: 'home' })">Inicio</button>
          <Icon name="chevron-right" class="w-3.5 h-3.5" />
          <span class="text-slate-800 font-semibold">{{ page.title }}</span>
        </div>
        <div class="flex flex-wrap items-center gap-3">
          <h1 class="text-xl sm:text-2xl font-bold text-slate-800">{{ page.title }}</h1>
          <span class="text-xs font-semibold bg-[#e4f3f0] text-[#1b8a7a] px-2.5 py-1 rounded-full">{{ page.badge }}</span>
        </div>
        <p class="text-sm text-slate-500 mt-1">{{ page.subtitle }}</p>
      </div>
      <div class="flex items-center gap-2.5 shrink-0">
        <button
          v-if="page.can_export"
          class="bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-medium px-3.5 py-2 rounded-lg card-shadow flex items-center gap-2 transition disabled:opacity-60"
          :disabled="exporting"
          @click="onExport"
        >
          <Icon name="download" class="w-4 h-4 text-slate-500" />
          <span>Exportar</span>
        </button>
        <button
          v-if="page.can_create"
          class="bg-[#1b8a7a] hover:bg-[#157063] text-white text-xs sm:text-sm font-medium px-4 py-2 rounded-lg shadow-sm flex items-center gap-2 transition"
          @click="openModal"
        >
          <Icon name="plus" class="w-4 h-4" />
          <span>Nuevo Proyecto</span>
        </button>
      </div>
    </div>

    <!-- 4 Tarjetas KPI del Área -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
      <div v-for="k in page.kpis" :key="k.label" class="bg-white rounded-xl border border-slate-200/80 p-4 card-shadow">
        <div class="flex items-center justify-between">
          <span class="text-xs font-medium text-slate-500">{{ k.label }}</span>
          <span class="w-8 h-8 rounded-lg bg-[#e4f3f0] text-[#1b8a7a] flex items-center justify-center">
            <Icon :name="page.icon" class="w-4 h-4" />
          </span>
        </div>
        <p class="text-2xl font-bold text-slate-900 mt-2">{{ k.value }}</p>
        <p class="text-xs text-[#1b8a7a] font-medium mt-1.5">{{ k.change }}</p>
      </div>
    </div>

    <!-- Tabla de Iniciativas y Proyectos Activos -->
    <div class="bg-white rounded-xl border border-slate-200/80 card-shadow overflow-hidden">
      <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <h2 class="text-[15px] font-semibold text-slate-800">Iniciativas y Operaciones en Curso</h2>
        <span class="text-xs text-slate-500">Mostrando {{ page.items.length }} registros activos</span>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="bg-slate-50/80 text-[11.5px] uppercase tracking-wider text-slate-500 border-b border-slate-200/70">
              <th class="py-3 px-5 font-semibold">Nombre del Proyecto / Iniciativa</th>
              <th class="py-3 px-4 font-semibold">País / Región</th>
              <th class="py-3 px-4 font-semibold">Beneficiarios</th>
              <th class="py-3 px-4 font-semibold">Estado</th>
              <th class="py-3 px-5 font-semibold">Progreso de Meta</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 text-sm">
            <tr v-for="item in page.items" :key="item.id" class="hover:bg-slate-50/70 transition">
              <td class="py-3.5 px-5 font-medium text-slate-800">{{ item.name }}</td>
              <td class="py-3.5 px-4 text-slate-600 flex items-center gap-1.5">
                <Icon name="map-pin" class="w-3.5 h-3.5 text-[#1b8a7a]" />
                {{ item.country }}
              </td>
              <td class="py-3.5 px-4 font-semibold text-slate-700">{{ item.beneficiaries }}</td>
              <td class="py-3.5 px-4">
                <span
                  class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                  :class="item.status === 'Urgente' ? 'bg-rose-50 text-rose-700 border border-rose-200/60' : 'bg-[#e4f3f0] text-[#1b8a7a]'"
                >
                  {{ item.status }}
                </span>
              </td>
              <td class="py-3.5 px-5 w-48">
                <div class="flex items-center gap-2.5">
                  <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden">
                    <div class="h-full bg-[#1b8a7a] rounded-full" :style="{ width: item.progress + '%' }"></div>
                  </div>
                  <span class="text-xs font-semibold text-slate-600 w-9 text-right">{{ item.progress }}%</span>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Modal: Nuevo Proyecto -->
    <div v-if="modal" class="fixed inset-0 z-40 flex items-center justify-center p-4 bg-slate-900/40" @click.self="modal = false">
      <form class="bg-white rounded-xl border border-slate-200 shadow-xl w-full max-w-md p-5" novalidate @submit.prevent="onCreate">
        <div class="flex items-center justify-between mb-4">
          <h2 class="text-[15px] font-semibold text-slate-800">Nuevo Proyecto · {{ page.title }}</h2>
          <button type="button" class="p-1 rounded-lg text-slate-500 hover:bg-slate-100" @click="modal = false">
            <Icon name="x" class="w-4 h-4" />
          </button>
        </div>

        <div class="space-y-3 text-sm">
          <label class="block">
            <span class="block text-xs font-medium text-slate-600 mb-1">Nombre del proyecto</span>
            <input v-model="form.nombre" type="text" maxlength="150" class="w-full bg-[#f1f3f5] rounded-lg px-3 py-2 border border-transparent focus:border-[#1b8a7a] focus:bg-white focus:outline-none" />
            <span v-if="errors.nombre" class="text-xs text-rose-600">{{ errors.nombre }}</span>
          </label>
          <label class="block">
            <span class="block text-xs font-medium text-slate-600 mb-1">País / Región</span>
            <input v-model="form.pais" type="text" maxlength="80" class="w-full bg-[#f1f3f5] rounded-lg px-3 py-2 border border-transparent focus:border-[#1b8a7a] focus:bg-white focus:outline-none" />
            <span v-if="errors.pais" class="text-xs text-rose-600">{{ errors.pais }}</span>
          </label>
          <div class="grid grid-cols-2 gap-3">
            <label class="block">
              <span class="block text-xs font-medium text-slate-600 mb-1">Beneficiarios</span>
              <input v-model.number="form.beneficiarios" type="number" min="0" class="w-full bg-[#f1f3f5] rounded-lg px-3 py-2 border border-transparent focus:border-[#1b8a7a] focus:bg-white focus:outline-none" />
              <span v-if="errors.beneficiarios" class="text-xs text-rose-600">{{ errors.beneficiarios }}</span>
            </label>
            <label class="block">
              <span class="block text-xs font-medium text-slate-600 mb-1">Progreso (%)</span>
              <input v-model.number="form.progreso" type="number" min="0" max="100" class="w-full bg-[#f1f3f5] rounded-lg px-3 py-2 border border-transparent focus:border-[#1b8a7a] focus:bg-white focus:outline-none" />
              <span v-if="errors.progreso" class="text-xs text-rose-600">{{ errors.progreso }}</span>
            </label>
          </div>
          <label class="block">
            <span class="block text-xs font-medium text-slate-600 mb-1">Estado</span>
            <select v-model="form.estado" class="w-full bg-[#f1f3f5] rounded-lg px-3 py-2 border border-transparent focus:border-[#1b8a7a] focus:bg-white focus:outline-none">
              <option>Activo</option>
              <option>En Revisión</option>
              <option>Urgente</option>
            </select>
          </label>
          <p v-if="formError" class="text-xs text-rose-600">{{ formError }}</p>
        </div>

        <div class="flex justify-end gap-2.5 mt-5">
          <button type="button" class="bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-sm font-medium px-3.5 py-2 rounded-lg" @click="modal = false">Cancelar</button>
          <button type="submit" class="bg-[#1b8a7a] hover:bg-[#157063] text-white text-sm font-medium px-4 py-2 rounded-lg shadow-sm disabled:opacity-60" :disabled="saving">
            {{ saving ? 'Guardando…' : 'Guardar proyecto' }}
          </button>
        </div>
      </form>
    </div>
  </template>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useRoute } from 'vue-router'
import Icon from './Icon.vue'
import { panelApi } from './panel.api'
import { showToast } from './panel.state'

const route = useRoute()
const slug = route.params.slug
const page = ref(null)
const error = ref('')
const exporting = ref(false)
const modal = ref(false)
const saving = ref(false)
const formError = ref('')
const errors = reactive({})
const form = reactive({ nombre: '', pais: '', beneficiarios: null, progreso: 0, estado: 'Activo' })

onMounted(async () => {
  try {
    page.value = await panelApi.programa(slug)
  } catch (e) {
    const s = e.response?.status
    error.value =
      s === 403 ? 'No tiene permisos suficientes para esta sección.'
      : s === 404 ? 'Sección no encontrada.'
      : 'No se pudo cargar la sección. Verifique que el backend esté encendido.'
  }
})

async function onExport() {
  exporting.value = true
  try {
    showToast(`Exportando reporte de ${page.value.title} en formato CSV...`)
    await panelApi.exportar(slug)
  } catch {
    showToast('No se pudo exportar el reporte.')
  } finally {
    exporting.value = false
  }
}

function openModal() {
  Object.assign(form, { nombre: '', pais: '', beneficiarios: null, progreso: 0, estado: 'Activo' })
  Object.keys(errors).forEach((k) => delete errors[k])
  formError.value = ''
  modal.value = true
}

async function onCreate() {
  Object.keys(errors).forEach((k) => delete errors[k])
  formError.value = ''
  saving.value = true
  try {
    const item = await panelApi.crearProyecto(slug, {
      nombre: form.nombre.trim(),
      pais: form.pais.trim(),
      beneficiarios: form.beneficiarios === null || form.beneficiarios === '' ? null : form.beneficiarios,
      progreso: form.progreso ?? 0,
      estado: form.estado,
    })
    page.value.items.push(item)
    modal.value = false
    showToast(`Nuevo registro creado en ${page.value.title}`)
  } catch (e) {
    const v = e.response?.data?.errors
    if (e.response?.status === 422 && v) {
      Object.entries(v).forEach(([k, msgs]) => (errors[k] = msgs[0]))
    } else {
      formError.value = e.response?.data?.message || 'No se pudo guardar el proyecto.'
    }
  } finally {
    saving.value = false
  }
}
</script>
