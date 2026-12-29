<script setup lang="ts">
defineProps<{ phone: string, staff: boolean, showProfileLinks: boolean }>()
const emit = defineEmits(['logout'])
const expanded = ref(false)
const root = ref<HTMLElement>()
const trigger = ref<HTMLButtonElement>()
const route = useRoute()

function dismiss(event: Event) {
  if (!root.value?.contains(event.target as Node)) expanded.value = false
}

function close() {
  expanded.value = false
  trigger.value?.focus()
}

watch(() => route.fullPath, () => { expanded.value = false })
onMounted(() => {
  document.addEventListener('pointerdown', dismiss)
  document.addEventListener('focusin', dismiss)
})
onUnmounted(() => {
  document.removeEventListener('pointerdown', dismiss)
  document.removeEventListener('focusin', dismiss)
})
</script>

<template>
  <div ref="root" class="account-menu" @keydown.esc="close">
    <button ref="trigger" class="trigger" aria-label="حساب من" :aria-expanded="expanded"
      aria-controls="account-links" @click="expanded = !expanded">
      <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
      <span>{{ staff ? 'حساب مدیر' : 'حساب من' }}</span>
      <svg class="arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </button>
    <div v-show="expanded" id="account-links">
      <bdi dir="ltr">{{ phone }}</bdi>
      <template v-if="showProfileLinks">
        <NuxtLink to="/account" @click="expanded = false">اطلاعات شخصی</NuxtLink>
        <NuxtLink to="/account/addresses" @click="expanded = false">نشانی‌های من</NuxtLink>
      </template>
      <NuxtLink v-if="staff" to="/admin/menu" @click="expanded = false">مدیریت منو</NuxtLink>
      <button @click="close(); emit('logout')">خروج از حساب</button>
    </div>
  </div>
</template>

<style scoped>
.account-menu { position:relative; margin-inline:auto 12px; font-weight:700; z-index:5 }
.staff-header .account-menu { margin-inline-end:0 }
.trigger { display:flex; align-items:center; justify-content:center; gap:8px; background:var(--chip); border-radius:40px; padding:0 15px; height:44px; white-space:nowrap }
svg { width:21px; fill:none; stroke:currentColor; stroke-width:1.9; stroke-linecap:round }
.arrow { width:16px }
[aria-expanded=true] .arrow { transform:rotate(180deg) }
#account-links { position:absolute; top:calc(100% + 10px); left:0; width:230px; padding:12px; border:1px solid var(--line); border-radius:22px; background:var(--bg); box-shadow:0 14px 42px #12110721; animation:rise .18s ease-out }
#account-links > * { display:block; width:100%; text-align:right; padding:8px 14px }
bdi { color:var(--muted); border-bottom:1px solid var(--line); margin-bottom:6px }
#account-links :is(button,a) { border-radius:12px }
#account-links :is(button,a):hover { background:var(--chip) }
#account-links button { color:var(--accent) }
@media(max-width:1050px) {
  .trigger { width:42px; padding:0 }
  .arrow,span { display:none }
  .account-menu { margin-inline-end:0 }
}
@media(max-width:760px) {
  #account-links { left:-44px; width:min(216px,calc(100vw - 106px)) }
}
</style>
