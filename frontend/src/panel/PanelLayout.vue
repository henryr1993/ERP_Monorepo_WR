<template>
  <div class="wr-panel flex h-screen overflow-hidden antialiased selection:bg-[#1b8a7a] selection:text-white">
    <!-- Overlay móvil para cerrar sidebar -->
    <div
      v-show="mobileOpen"
      class="fixed inset-0 bg-slate-900/40 z-20 lg:hidden"
      @click="mobileOpen = false"
    ></div>

    <!-- BARRA LATERAL IZQUIERDA (SIDEBAR) -->
    <aside
      class="fixed lg:static inset-y-0 left-0 z-30 bg-white border-r border-slate-200/80 flex flex-col sidebar-transition transform lg:translate-x-0"
      :class="[collapsed ? 'w-[72px]' : 'w-64', mobileOpen ? '' : '-translate-x-full']"
    >
      <!-- Cabecera del Logo -->
      <div class="h-16 flex items-center justify-between px-4 border-b border-slate-100 shrink-0">
        <a href="#" class="flex items-center gap-2.5 overflow-hidden" @click.prevent="selectTab('inicio')">
          <!-- Logo SVG World Renew -->
          <svg class="w-9 h-9 shrink-0" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="24" cy="24" r="21" fill="#4B286D" />
            <path d="M9 28C14 21 24 19 39 25C35 35 24 41 14 37C10.5 35.5 8.5 31.5 9 28Z" fill="#A4B84A" />
            <path d="M23 11H26V18H33V21H26V36H23V21H16V18H23V11Z" fill="white" />
          </svg>
          <div class="flex flex-col leading-none sidebar-text" :class="{ hidden: collapsed }">
            <span class="text-[19px] font-serif font-bold tracking-tight text-[#4B286D]">World</span>
            <span class="text-[19px] font-serif font-normal tracking-tight text-[#8FA83B] -mt-0.5">Renew<span class="text-[8px] align-baseline text-slate-400">®</span></span>
          </div>
        </a>
        <button
          class="p-1.5 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-700 hidden lg:flex items-center justify-center"
          title="Contraer/Expandir menú"
          @click="toggleSidebar"
        >
          <Icon name="menu" class="w-5 h-5" />
        </button>
        <button class="p-1.5 rounded-lg text-slate-500 hover:bg-slate-100 lg:hidden" @click="mobileOpen = false">
          <Icon name="x" class="w-5 h-5" />
        </button>
      </div>

      <!-- Menú de Navegación -->
      <nav class="flex-1 overflow-y-auto py-3 px-2.5 space-y-1">
        <button
          v-for="item in navItems"
          :key="item.id"
          class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-lg text-[13.5px] font-medium transition-colors duration-150 group"
          :class="currentTab === item.id ? 'nav-item-active shadow-sm' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900'"
          :title="item.label"
          @click="selectTab(item.id)"
        >
          <div class="flex items-center gap-3 min-w-0">
            <span
              class="w-6 h-6 rounded-md flex items-center justify-center shrink-0"
              :class="currentTab === item.id ? 'bg-white/15 text-white' : 'bg-[#e8f4f2] text-[#1b8a7a] group-hover:bg-[#d5ece8]'"
            >
              <Icon :name="item.icon" class="w-3.5 h-3.5" />
            </span>
            <span class="truncate sidebar-text" :class="{ hidden: collapsed }">{{ item.label }}</span>
          </div>
          <Icon
            v-if="item.hasArrow"
            name="chevron-right"
            class="w-3.5 h-3.5 shrink-0 sidebar-text"
            :class="[currentTab === item.id ? 'text-white' : 'text-slate-400', { hidden: collapsed }]"
          />
        </button>
      </nav>
    </aside>

    <!-- CONTENEDOR PRINCIPAL -->
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
      <!-- BARRA SUPERIOR (HEADER) -->
      <header class="h-16 bg-white border-b border-slate-200/80 px-4 lg:px-8 flex items-center justify-between gap-4 shrink-0">
        <!-- Botón menú móvil -->
        <div class="flex items-center gap-3 lg:hidden">
          <button class="p-2 rounded-lg text-slate-600 hover:bg-slate-100" @click="mobileOpen = true">
            <Icon name="menu" class="w-5 h-5" />
          </button>
        </div>

        <div class="hidden lg:block flex-1"></div>

        <!-- Barra de búsqueda -->
        <div class="relative w-full max-w-xs sm:max-w-sm">
          <Icon name="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
          <input
            v-model="query"
            type="text"
            placeholder="Buscar..."
            maxlength="60"
            class="w-full bg-[#f1f3f5] text-sm text-slate-700 placeholder-slate-400 rounded-lg pl-10 pr-4 py-2 border border-transparent focus:border-[#1b8a7a] focus:bg-white focus:outline-none transition"
            @input="searchOpen = true"
          />
          <div
            v-show="searchOpen && query.trim()"
            class="absolute left-0 right-0 mt-1.5 bg-white rounded-xl shadow-lg border border-slate-200 py-2 z-50 text-sm"
          >
            <div v-if="!matches.length" class="px-4 py-2.5 text-slate-400 text-xs">
              No se encontraron módulos para "{{ query }}"
            </div>
            <button
              v-for="m in matches"
              :key="m.id"
              class="w-full text-left px-4 py-2 hover:bg-slate-50 flex items-center gap-2.5 text-slate-700"
              @click="goFromSearch(m.id)"
            >
              <Icon :name="m.icon" class="w-4 h-4 text-[#1b8a7a]" />
              <span>Ir a <strong>{{ m.label }}</strong></span>
            </button>
          </div>
        </div>

        <!-- Iconos de Utilidad y Perfil -->
        <div class="flex items-center gap-2 sm:gap-3 relative">
          <!-- Notificaciones -->
          <div class="relative">
            <button class="p-2 rounded-full text-slate-500 hover:bg-slate-100 hover:text-slate-700 relative transition" @click="togglePopover('notif')">
              <Icon name="bell" class="w-5 h-5" />
              <span v-if="notif.count" class="w-2 h-2 bg-rose-500 rounded-full absolute top-2 right-2"></span>
            </button>
            <div v-show="popover === 'notif'" class="absolute right-0 mt-2 w-80 bg-white rounded-xl shadow-xl border border-slate-200 p-4 z-50">
              <div class="flex items-center justify-between pb-2 mb-2 border-b border-slate-100">
                <span class="font-semibold text-sm text-slate-800">Notificaciones</span>
                <span class="text-xs bg-[#e6f4f1] text-[#1b8a7a] font-medium px-2 py-0.5 rounded-full">{{ notif.count }} nuevas</span>
              </div>
              <div class="space-y-3 text-xs">
                <div
                  v-for="(n, i) in notif.items"
                  :key="i"
                  class="p-2 rounded-lg cursor-pointer"
                  :class="i === 0 ? 'bg-slate-50 hover:bg-slate-100' : 'hover:bg-slate-50'"
                  @click="selectTab(n.target); closePopovers()"
                >
                  <p class="font-semibold text-slate-800">{{ n.title }}</p>
                  <p class="text-slate-500 mt-0.5">{{ n.detail }}</p>
                </div>
              </div>
            </div>
          </div>

          <!-- Ayuda -->
          <button
            class="p-2 rounded-full text-slate-500 hover:bg-slate-100 hover:text-slate-700 transition hidden sm:flex"
            title="Ayuda"
            @click="showToast('Centro de ayuda de World Renew: Soporte disponible 24/7 para coordinadores regionales.')"
          >
            <Icon name="help-circle" class="w-5 h-5" />
          </button>

          <!-- Configuración -->
          <button
            class="p-2 rounded-full text-slate-500 hover:bg-slate-100 hover:text-slate-700 transition hidden sm:flex"
            title="Configuración"
            @click="selectTab('administracion')"
          >
            <Icon name="settings" class="w-5 h-5" />
          </button>

          <!-- Perfil de usuario -->
          <button class="flex items-center gap-1.5 pl-1 pr-1.5 py-1 rounded-full hover:bg-slate-100 transition" @click="togglePopover('profile')">
            <div class="w-9 h-9 rounded-full bg-[#1b8a7a] text-white font-semibold text-sm flex items-center justify-center shadow-sm">
              {{ initials }}
            </div>
            <Icon name="chevron-down" class="w-4 h-4 text-slate-400" />
          </button>
          <div v-show="popover === 'profile'" class="absolute right-0 top-12 w-56 bg-white rounded-xl shadow-xl border border-slate-200 py-2 z-50 text-sm">
            <div class="px-4 py-2 border-b border-slate-100">
              <p class="font-semibold text-slate-800 truncate">{{ auth.user?.name }}</p>
              <p class="text-xs text-slate-500 truncate">{{ auth.user?.email }}</p>
            </div>
            <button class="w-full text-left px-4 py-2 text-slate-600 hover:bg-slate-50 flex items-center gap-2" @click="selectTab('administracion'); closePopovers()">
              <Icon name="user-cog" class="w-4 h-4" /> Perfil y Permisos
            </button>
            <button class="w-full text-left px-4 py-2 text-slate-600 hover:bg-slate-50 flex items-center gap-2" @click="selectTab('informes'); closePopovers()">
              <Icon name="file-bar-chart" class="w-4 h-4" /> Reportes Ejecutivos
            </button>
            <button class="w-full text-left px-4 py-2 text-slate-600 hover:bg-slate-50 flex items-center gap-2 border-t border-slate-100" @click="onLogout">
              <Icon name="log-out" class="w-4 h-4" /> Cerrar sesión
            </button>
          </div>
        </div>
      </header>

      <!-- ÁREA DE CONTENIDO DINÁMICO -->
      <main class="flex-1 overflow-y-auto p-4 sm:p-6 lg:px-8 lg:py-6">
        <router-view :key="$route.fullPath" />
      </main>
    </div>

    <!-- Notificación Toast Flotante -->
    <div
      class="fixed bottom-5 right-5 bg-slate-800 text-white text-sm px-4 py-3 rounded-xl shadow-lg transform transition-all duration-300 z-50 flex items-center gap-2.5"
      :class="toast.visible ? '' : 'translate-y-20 opacity-0'"
    >
      <Icon name="info" class="w-4 h-4 text-[#2dd4bf] shrink-0" />
      <span>{{ toast.message }}</span>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import '@fontsource/inter/latin-400.css'
import '@fontsource/inter/latin-500.css'
import '@fontsource/inter/latin-600.css'
import '@fontsource/inter/latin-700.css'
import './panel.css'
import Icon from './Icon.vue'
import { useAuthStore } from '@/core/auth/auth.store'
import { panelApi } from './panel.api'
import { showToast, toast } from './panel.state'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const collapsed = ref(false)
const mobileOpen = ref(false)
const popover = ref(null)
const query = ref('')
const searchOpen = ref(false)
const menu = ref([])
const notif = ref({ items: [], count: 0 })

// "Inicio" es fijo; el resto viene de la API (solo lo que el usuario puede ver)
const navItems = computed(() => [
  { id: 'inicio', label: 'Inicio', icon: 'home', hasArrow: false },
  ...menu.value.map((m) => ({ ...m, hasArrow: true })),
])
const currentTab = computed(() => (route.name === 'programa' ? route.params.slug : 'inicio'))
const matches = computed(() => {
  const q = query.value.trim().toLowerCase()
  return q ? navItems.value.filter((i) => i.label.toLowerCase().includes(q)) : []
})
const initials = computed(() => {
  const parts = (auth.user?.name || '').trim().split(/\s+/).filter(Boolean)
  if (!parts.length) return '··'
  return (parts.length > 1 ? parts[0][0] + parts[1][0] : parts[0].slice(0, 2)).toUpperCase()
})

function selectTab(id) {
  mobileOpen.value = false
  router.push(id === 'inicio' ? { name: 'home' } : { name: 'programa', params: { slug: id } })
}
function goFromSearch(id) {
  selectTab(id)
  closePopovers()
  query.value = ''
}
function toggleSidebar() {
  collapsed.value = !collapsed.value
  // los gráficos se redimensionan solos (Chart.js responsive); se avisa tras la transición
  setTimeout(() => window.dispatchEvent(new Event('resize')), 260)
}
function togglePopover(id) {
  const wasOpen = popover.value === id
  closePopovers()
  if (!wasOpen) popover.value = id
}
function closePopovers() {
  popover.value = null
  searchOpen.value = false
}
function onDocumentClick(e) {
  if (!e.target.closest('button') && !e.target.closest('input')) closePopovers()
}
async function onLogout() {
  closePopovers()
  try {
    await auth.logout()
  } catch {
    /* el token se descarta igual */
  }
  router.push({ name: 'login' })
}

onMounted(async () => {
  document.addEventListener('click', onDocumentClick)
  const tareas = [
    panelApi.menu().then((m) => (menu.value = m)),
    panelApi.notificaciones().then((n) => (notif.value = n)),
  ]
  if (!auth.user) tareas.push(auth.fetchMe())
  await Promise.allSettled(tareas)
})
onBeforeUnmount(() => document.removeEventListener('click', onDocumentClick))
</script>
