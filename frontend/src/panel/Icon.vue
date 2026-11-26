<template>
  <component :is="comp" v-bind="$attrs" />
</template>

<script setup>
import { computed } from 'vue'
import {
  Home, HeartHandshake, BriefcaseMedical, Sprout, HeartPulse, Banknote, Scale, UserCheck, Users, Wallet,
  FileText, Settings, Menu, X, Search, Bell, CircleHelp, ChevronDown, ChevronRight, UserCog, FileChartColumn,
  HandHeart, Map, UserPlus, Globe, Megaphone, Calendar, Check, Download, Plus, MapPin, Info, LogOut, Circle,
} from 'lucide-vue-next'

defineOptions({ inheritAttrs: false })
const props = defineProps({ name: { type: String, required: true } })

// Nombres kebab-case de lucide (los mismos que usa el diseño original y que llegan desde la base de datos)
const ICONS = {
  home: Home, 'heart-handshake': HeartHandshake, 'briefcase-medical': BriefcaseMedical, sprout: Sprout,
  'heart-pulse': HeartPulse, banknote: Banknote, scale: Scale, 'user-check': UserCheck, users: Users,
  wallet: Wallet, 'file-text': FileText, settings: Settings, menu: Menu, x: X, search: Search, bell: Bell,
  'help-circle': CircleHelp, 'chevron-down': ChevronDown, 'chevron-right': ChevronRight, 'user-cog': UserCog,
  'file-bar-chart': FileChartColumn, 'hand-heart': HandHeart, map: Map, 'user-plus': UserPlus, globe: Globe,
  megaphone: Megaphone, calendar: Calendar, check: Check, download: Download, plus: Plus, 'map-pin': MapPin,
  info: Info, 'log-out': LogOut,
}
const comp = computed(() => ICONS[props.name] || Circle)
</script>
