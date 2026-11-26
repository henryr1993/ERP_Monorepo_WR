<template>
  <div class="shell">
    <aside class="sidebar">
      <h2>ERP</h2>
      <nav>
        <router-link v-if="canAny(['inventario.ver'])" to="/inventario">Inventario</router-link>
        <router-link v-if="canAny(['facturacion.ver'])" to="/facturacion">Facturación</router-link>
        <router-link v-if="canAny(['finanzas.ver'])" to="/finanzas">Finanzas</router-link>
        <router-link v-if="canAny(['rrhh.ver'])" to="/rrhh">RRHH</router-link>
      </nav>
      <button @click="onLogout">Cerrar sesión</button>
    </aside>
    <main class="content">
      <router-view />
    </main>
  </div>
</template>

<script setup>
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/core/auth/auth.store'
import { usePermissions } from '@/core/rbac/usePermissions'

const auth = useAuthStore()
const router = useRouter()
const { canAny } = usePermissions()

async function onLogout() {
  await auth.logout()
  router.push({ name: 'login' })
}
</script>

<style scoped>
.shell { display: flex; min-height: 100vh; }
.sidebar { width: 220px; padding: 1rem; border-right: 1px solid #e2e2e2; display: flex; flex-direction: column; gap: 0.5rem; }
.content { flex: 1; padding: 1.5rem; }
</style>
