<script setup lang="ts">
import maplibregl from '@neshan-maps-platform/maplibre-sdk'
import '@neshan-maps-platform/maplibre-sdk/style.css'

import type { Coordinates } from '~/types/location'

const props = defineProps<{ initial?: Coordinates, target?: Coordinates, preview?: boolean }>()
const emit = defineEmits<{
  ready: [boolean]
  moving: []
  settled: [Coordinates]
}>()
const moving = ref(false)
const { mapCenter, neshanWebApiKey } = useRuntimeConfig().public
const { theme } = useTheme()
const system = window.matchMedia('(prefers-color-scheme: dark)')
const systemDark = ref(system.matches)
const style = computed(() => {
  const mode = theme.value ?? (systemDark.value ? 'dark' : 'light')
  return `https://static.neshan.org/sdk/maplibre/styles/${mode}.json`
})
const container = ref<HTMLDivElement>()
const status = ref<'loading' | 'ready' | 'error'>('loading')
let map: InstanceType<typeof maplibregl.Map> | undefined
let timeout: number | undefined

function focusPoint(point: Coordinates) {
  map?.easeTo({ center: [point.longitude, point.latitude], zoom: 17, duration: 450 })
}

watch(() => props.target, point => { if (point) focusPoint(point) })

function syncTheme() {
  systemDark.value = system.matches
}

function dispose() {
  window.clearTimeout(timeout)
  map?.remove()
  map = undefined
}

function fail() {
  moving.value = false
  emit('ready', false)
  dispose()
  status.value = 'error'
}

function waitForMap() {
  emit('ready', false)
  status.value = 'loading'
  window.clearTimeout(timeout)
  timeout = window.setTimeout(fail, 20000)
}

function start() {
  if (!container.value || !neshanWebApiKey) return fail()

  waitForMap()
  try {
    const center = props.initial ?? mapCenter
    map = new maplibregl.Map({
      container: container.value,
      interactive: !props.preview,
      apiKey: neshanWebApiKey,
      center: [center.longitude, center.latitude],
      zoom: props.initial ? 17 : 13,
      style: style.value,
    })
    if (!props.preview) map.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'top-left')
    let lastCenter = map.getCenter()
    map.on('move', () => {
      if (!map || moving.value) return
      const center = map.getCenter()
      if (Math.abs(center.lat - lastCenter.lat) < 1e-7 && Math.abs(center.lng - lastCenter.lng) < 1e-7) return
      moving.value = true
      emit('moving')
    })
    map.on('moveend', () => {
      if (!map || !moving.value) return
      moving.value = false
      lastCenter = map.getCenter()
      const { lat, lng } = lastCenter.wrap()
      emit('settled', { latitude: lat, longitude: lng })
    })
    map.on('idle', () => {
      if (status.value !== 'loading') return
      emit('ready', true)
      window.clearTimeout(timeout)
      status.value = 'ready'
    })
  } catch {
    fail()
  }
}

watch(style, (url) => {
  if (!map) return
  waitForMap()
  map.setStyle(url)
})

onMounted(() => {
  system.addEventListener('change', syncTheme)
  start()
})

onBeforeUnmount(() => {
  system.removeEventListener('change', syncTheme)
  dispose()
})
</script>

<template>
  <section class="map" aria-label="نقشه رشت">
    <div ref="container" class="canvas" dir="ltr" />
    <svg v-if="status === 'ready'" class="pin" :class="{ moving }" viewBox="0 0 36 46" aria-hidden="true">
      <path d="M18 45C15 39 2 28 2 18a16 16 0 1 1 32 0c0 10-13 21-16 27Z" fill="var(--accent)" stroke="var(--bg)" stroke-width="2"/>
      <circle cx="18" cy="18" r="6" fill="var(--on)"/>
    </svg>
    <span v-if="status === 'loading'" role="status">در حال بارگذاری نقشه…</span>
    <div v-if="status === 'error'" class="error">
      <p role="alert">نقشه در دسترس نیست.</p>
      <button type="button" class="outline" @click="start">تلاش دوباره</button>
    </div>
  </section>
</template>

<style scoped>
.map { position:relative; height:clamp(300px,45vh,480px); border:1px solid var(--line); border-radius:24px; overflow:hidden; background:var(--chip) }
.pin { position:absolute; bottom:50%; left:50%; width:36px; pointer-events:none; transform:translateX(-50%); filter:drop-shadow(0 3px 4px #0005) }
@media(prefers-reduced-motion:no-preference) {
  .pin { transition:transform .18s ease-out }
  .pin.moving { transform:translate(-50%,-8px) }
}
.canvas { height:100%; width:100% }
[role=status] { position:absolute; top:14px; right:14px; background:var(--bg); padding:6px 14px; border-radius:24px; pointer-events:none }
.error { position:absolute; inset:0; display:grid; place-content:center; gap:16px; text-align:center }
</style>
