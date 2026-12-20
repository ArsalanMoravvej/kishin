<script setup lang="ts">
import type { MenuProduct, MenuResponse } from '~/composables/useMenuCart'

useHead({ title: 'مدیریت منو | کیشین', meta: [{ name: 'robots', content: 'noindex' }] })

const { canManageMenu, accountStatus, refreshAccount } = useKishinAccount()
const openAccount = inject<() => void>('open-account')
const { data, status, error, refresh } = useFetch<MenuResponse>('/api/v1/menu', {
  key: 'menu-admin-categories',
  server: false,
  immediate: false,
})
watch(canManageMenu, allowed => {
  if (allowed && status.value === 'idle') void refresh()
}, { immediate: true })

const categories = computed(() => data.value?.data ?? [])
const categorySlug = ref('')
const draft = reactive({
  name: '',
  description: '',
  price_toman: '',
  image_url: '',
  is_published: false,
  is_available: true,
})
const errors = ref<Record<string, string[]>>({})
const failure = ref('')
const created = ref<(MenuProduct & { is_published: boolean }) | null>(null)
const saving = ref(false)

async function save() {
  if (!canManageMenu.value || saving.value) return

  if (!categories.value.some(category => category.slug === categorySlug.value)) {
    errors.value = { category: ['یک دسته‌بندی انتخاب کنید.'] }
    return
  }

  saving.value = true
  failure.value = ''
  errors.value = {}
  created.value = null

  try {
    const csrf = document.cookie.split('; ').find(cookie => cookie.startsWith('XSRF-TOKEN='))?.slice(11)
    if (!csrf) {
      await refreshAccount()
      failure.value = 'نشست به‌روزرسانی شد. دوباره ذخیره کنید.'
      return
    }

    const { data: product } = await $fetch<{ data: MenuProduct & { is_published: boolean } }>(
      '/api/v1/admin/menu/categories/' + encodeURIComponent(categorySlug.value) + '/products',
      {
        method: 'POST',
        headers: { Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(csrf) },
        body: { ...draft, image_url: draft.image_url || null },
        retry: 0,
      },
    )
    created.value = product
    Object.assign(draft, { name: '', description: '', price_toman: '', image_url: '', is_published: false, is_available: true })
  } catch (error) {
    const response = error as { status?: number, data?: { message?: string, errors?: Record<string, string[]> } }
    errors.value = response.data?.errors ?? {}
    if (response.status === 419) {
      await refreshAccount()
      failure.value = 'نشست به‌روزرسانی شد. دوباره ذخیره کنید.'
    } else if (response.status === 401 || response.status === 403) {
      await refreshAccount()
      failure.value = response.data?.message ?? 'دسترسی به مدیریت منو برقرار نیست.'
    } else if (!Object.keys(errors.value).length) {
      failure.value = response.status === 404
        ? 'این دسته‌بندی پیدا نشد.'
        : 'ذخیرهٔ غذا ممکن نشد. دوباره تلاش کنید.'
    }
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <section class="admin-menu" aria-labelledby="admin-menu-title">
    <div class="menu-intro">
      <h1 id="admin-menu-title">افزودن غذا</h1>
      <p>غذای جدید را به یکی از دسته‌بندی‌های منو اضافه کنید.</p>
    </div>

    <div class="admin-menu-panel">
      <p v-if="accountStatus === 'pending'" role="status">در حال بررسی دسترسی…</p>
      <template v-else-if="accountStatus === 'error'">
        <p role="alert">بررسی دسترسی ممکن نشد.</p>
        <button class="outline" type="button" @click="refreshAccount">تلاش دوباره</button>
      </template>
      <template v-else-if="accountStatus === 'guest'">
        <p>برای مدیریت منو وارد حساب کاربری شوید.</p>
        <button class="primary" type="button" @click="openAccount?.()">ورود به حساب</button>
      </template>
      <p v-else-if="!canManageMenu" role="alert">برای مدیریت منو دسترسی لازم را ندارید.</p>
      <div v-else-if="error">
        <p role="alert">بارگیری دسته‌بندی‌ها ممکن نشد.</p>
        <button class="outline" type="button" @click="refresh()">تلاش دوباره</button>
      </div>
      <p v-else-if="status === 'idle' || status === 'pending'" role="status">در حال بارگیری دسته‌بندی‌ها…</p>
      <p v-else-if="!categories.length">دسته‌بندی منتشرشده‌ای برای افزودن غذا وجود ندارد.</p>

      <form v-else novalidate @submit.prevent="save">
        <fieldset class="admin-fields" :disabled="saving">
          <fieldset class="menu-sort">
            <legend>دسته‌بندی</legend>
            <div class="sort-options">
              <label v-for="category in categories" :key="category.slug">
                <input v-model="categorySlug" type="radio" name="category" :value="category.slug" aria-describedby="category-error">
                <span>{{ category.name }}</span>
              </label>
            </div>
            <p id="category-error" class="auth-field-error">{{ errors.category?.[0] }}</p>
          </fieldset>

          <label>نام غذا
            <input v-model.trim="draft.name" maxlength="255" required :aria-invalid="!!errors.name" aria-describedby="name-error">
            <span id="name-error" class="auth-field-error">{{ errors.name?.[0] }}</span>
          </label>
          <label>توضیحات
            <textarea v-model.trim="draft.description" rows="3" maxlength="2000" required :aria-invalid="!!errors.description" aria-describedby="description-error" />
            <span id="description-error" class="auth-field-error">{{ errors.description?.[0] }}</span>
          </label>
          <label>قیمت به تومان
            <input v-model.trim="draft.price_toman" dir="ltr" inputmode="numeric" maxlength="10" required
              :aria-invalid="!!errors.price_toman" aria-describedby="price-error">
            <span id="price-error" class="auth-field-error">{{ errors.price_toman?.[0] }}</span>
          </label>
          <label>نشانی تصویر (اختیاری)
            <input v-model.trim="draft.image_url" dir="ltr" type="url" maxlength="255"
              :aria-invalid="!!errors.image_url" aria-describedby="image-error">
            <span id="image-error" class="auth-field-error">{{ errors.image_url?.[0] }}</span>
          </label>

          <div class="admin-flags">
            <label><input v-model="draft.is_available" type="checkbox"> موجود در منو</label>
            <label><input v-model="draft.is_published" type="checkbox"> انتشار در منوی عمومی</label>
          </div>
        </fieldset>

        <p v-if="failure" class="auth-field-error" role="alert">{{ failure }}</p>
        <div v-else-if="Object.keys(errors).length" class="auth-field-error" role="alert">
          {{ errors.category?.[0] || 'خطاهای فرم را برطرف کنید.' }}
        </div>
        <div v-if="created" class="admin-result" role="status">
          <p>«{{ created.name }}» {{ created.is_published ? 'در منو منتشر شد.' : 'به‌صورت پیش‌نویس ذخیره شد.' }}</p>
          <NuxtLink v-if="created.is_published" :to="{ path: '/menu', hash: '#dish-' + created.slug }">دیدن غذا در منو ←</NuxtLink>
        </div>

        <button class="primary" type="submit" :disabled="saving">{{ saving ? 'در حال ذخیره…' : 'ذخیرهٔ غذا' }}</button>
      </form>
    </div>
  </section>
</template>

<style scoped>
.admin-menu { max-width: 720px; margin: clamp(24px, 5vw, 64px) auto 0; }
.admin-menu-panel { border: 1px solid var(--line); border-radius: 24px; padding: clamp(16px, 4vw, 32px); }
.admin-menu-panel > p + button, .admin-menu-panel > div > p + button { margin-top: 16px; }
.admin-fields { display: grid; gap: 16px; min-width: 0; border: 0; padding: 0; margin: 0; }
textarea { display: block; width: 100%; min-height: 84px; border: 1px solid var(--muted); border-radius: 16px; background: var(--bg); color: var(--ink); padding: 12px; margin: 6px 0; font: inherit; resize: vertical; }
[aria-invalid="true"] { border-color: var(--accent); }
.admin-fields .auth-field-error { display: block; }
.admin-flags { display: flex; flex-wrap: wrap; gap: 8px 24px; }
.admin-flags label { display: flex; align-items: center; gap: 8px; }
.admin-flags input { width: 18px; height: 18px; accent-color: var(--accent); }
.admin-result a { color: var(--accent); font-weight: 700; }
</style>
