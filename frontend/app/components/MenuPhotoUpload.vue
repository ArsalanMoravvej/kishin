<script setup lang="ts">
defineProps<{ photoUrls: string[], disabled: boolean }>()
const files = defineModel<File[]>({ required: true })
const input = ref<HTMLInputElement>()
const previews = ref<{ name: string, url: string }[]>([])

const selectionError = computed(() => {
  if (files.value.length > 4) return 'در هر بار حداکثر چهار عکس انتخاب کنید.'
  if (files.value.some(file => !['image/jpeg', 'image/png', 'image/webp'].includes(file.type)
    || file.size > 2 * 1024 * 1024)) return 'هر عکس باید JPEG، PNG یا WebP و حداکثر ۲ مگابایت باشد.'
  return ''
})

function revokePreviews() {
  for (const preview of previews.value) URL.revokeObjectURL(preview.url)
  previews.value = []
}

watch(files, selected => {
  revokePreviews()
  if (!selectionError.value) {
    previews.value = selected.map(file => ({ name: file.name, url: URL.createObjectURL(file) }))
  }
  if (!selected.length && input.value) input.value.value = ''
})
onBeforeUnmount(revokePreviews)

function pickFiles(event: Event) {
  files.value = Array.from((event.target as HTMLInputElement).files ?? [])
}

defineExpose({ selectionError })
</script>

<template>
  <fieldset class="photo-upload" :disabled="disabled">
    <legend>عکس‌های غذا</legend>
    <ul v-if="photoUrls.length || previews.length" class="photo-thumbnails">
      <li v-for="(url, index) in photoUrls" :key="url">
        <img :src="url" alt="" width="80" height="80" loading="lazy">
        <span v-if="index === 0">کاور</span>
      </li>
      <li v-for="(preview, index) in previews" :key="preview.url" class="pending-photo">
        <img :src="preview.url" :alt="preview.name" width="80" height="80">
        <span v-if="index === 0 && !photoUrls.length">کاور</span>
      </li>
    </ul>
    <div class="photo-actions">
      <label class="photo-picker">
        <input ref="input" type="file" accept="image/jpeg,image/png,image/webp" multiple
          aria-describedby="photo-limit" :aria-invalid="!!selectionError" @change="pickFiles">
        <span>انتخاب عکس‌ها</span>
      </label>
      <button v-if="files.length" type="button" class="clear-photos" @click="files = []">پاک کردن انتخاب</button>
    </div>
    <p id="photo-limit">تا چهار عکس در هر بار، هر عکس حداکثر ۲ مگابایت.</p>
    <p v-if="selectionError" class="auth-field-error" role="alert">{{ selectionError }}</p>
  </fieldset>
</template>

<style scoped>
.photo-upload { display: grid; min-inline-size: 0; gap: 12px; margin: 0; padding: 14px; border: 1px solid var(--line); border-radius: 16px; }
.photo-upload legend { padding-inline: 6px; font-weight: 700; }
.photo-thumbnails { display: flex; flex-wrap: wrap; gap: 8px; margin: 0; padding: 0; list-style: none; }
.photo-thumbnails li { position: relative; }
.photo-thumbnails img { border-radius: 12px; height: 80px; object-fit: cover; }
.photo-thumbnails span { position: absolute; inset: auto 4px 4px auto; padding: 0 6px; background: var(--bg); border-radius: 6px; font-size: 12px; }
.pending-photo img { outline: 1px dashed var(--muted); outline-offset: -2px; }
.photo-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 16px; }
.photo-picker { display: inline-flex; position: relative; cursor: pointer; border-radius: 100px; padding: 6px 16px; background: var(--chip); font-weight: 700; }
.photo-picker input { position: absolute; inline-size: 1px; block-size: 1px; opacity: 0; margin: 0; padding: 0; }
.photo-picker:focus-within { outline: 2px solid var(--accent); outline-offset: 3px; }
.photo-upload:disabled .photo-picker { opacity: .55; cursor: default; }
.clear-photos { color: var(--muted); padding-block: 4px; }
</style>
