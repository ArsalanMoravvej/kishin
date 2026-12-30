<script setup lang="ts">
import type { MenuPricing } from '~/types/menuPricing'
import type { MenuProduct } from '~/composables/useMenuCart'

useHead({ title: 'مدیریت منو | کیشین', meta: [{ name: 'robots', content: 'noindex' }] })

const exhibition = useExhibitionMode()
const customer = useKishinAccount()
const staffStatus = ref<'pending' | 'guest' | 'authenticated' | 'error'>('pending')
const canManageMenu = computed(() => exhibition ? staffStatus.value === 'authenticated' : customer.canManageMenu.value)
const accountStatus = computed(() => exhibition ? staffStatus.value : customer.accountStatus.value)
const openAccount = inject<() => void>('open-account')
const staffPassword = ref('')
const authError = ref('')
const authBusy = ref(false)
const categoryName = ref('')
const categoryError = ref('')
const categoryBusy = ref(false)
const staffSessionUrl = '/api/v1/admin/session'

function csrfHeaders() {
  const token = document.cookie.split('; ').find(cookie => cookie.startsWith('XSRF-TOKEN='))?.slice(11)
  if (!token) throw new Error('Missing CSRF cookie')
  return { Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(token) }
}

function errorMessage(error: unknown, fallback: string) {
  const message = (error as { data?: { message?: string } }).data?.message
  return message && /[آ-ی]/.test(message) ? message : fallback
}

async function refreshAccount() {
  if (!exhibition) return customer.refreshAccount()

  staffStatus.value = 'pending'
  try {
    const { data } = await $fetch<{ data: { authenticated: boolean } }>(staffSessionUrl, { retry: 0 })
    staffStatus.value = data.authenticated ? 'authenticated' : 'guest'
  } catch {
    staffStatus.value = 'error'
  }
}

async function submitStaffSession(action: 'login' | 'logout') {
  if (authBusy.value) return

  authBusy.value = true
  authError.value = ''
  try {
    const { data } = await $fetch<{ data: { authenticated: boolean } }>(`${staffSessionUrl}/${action}`, {
      method: 'POST',
      headers: csrfHeaders(),
      body: action === 'login' ? { password: staffPassword.value } : {},
      retry: 0,
    })
    staffPassword.value = ''
    staffStatus.value = data.authenticated ? 'authenticated' : 'guest'
    if (!data.authenticated) {
      resetForm()
      saved.value = null
      categoryName.value = ''
      categoryError.value = ''
    }
  } catch (error) {
    if ((error as { status?: number }).status === 419) await refreshAccount()
    authError.value = errorMessage(error, 'درخواست انجام نشد. دوباره تلاش کنید.')
  } finally {
    authBusy.value = false
  }
}

onMounted(() => {
  if (exhibition) void refreshAccount()
})
type AdminProduct = MenuProduct & { is_published: boolean, legacy_image_url: string | null, pricing?: MenuPricing }
type AdminCategory = { slug: string, name: string, is_published: boolean, products: AdminProduct[] }

const { data, status, error, refresh, clear } = useFetch<{ data: AdminCategory[] }>('/api/v1/admin/menu', {
  key: 'menu-admin-categories',
  server: false,
  immediate: false,
})
watch(canManageMenu, allowed => {
  if (allowed) void refresh()
  else clear()
}, { immediate: true })

const categories = computed(() => data.value?.data ?? [])
const pricingProduct = ref<AdminProduct>()
const categorySlug = ref('')

async function addCategory() {
  if (!canManageMenu.value || categoryBusy.value) return

  categoryBusy.value = true
  categoryError.value = ''
  try {
    const { data: category } = await $fetch<{ data: AdminCategory }>('/api/v1/admin/menu/categories', {
      method: 'POST',
      headers: csrfHeaders(),
      body: { name: categoryName.value },
      retry: 0,
    })
    categoryName.value = ''
    if (!editingSlug.value && !pendingUpload.value) categorySlug.value = category.slug
    await refresh()
    await refreshNuxtData(['public-menu', 'featured-menu'])
  } catch (error) {
    if ([401, 403, 419].includes((error as { status?: number }).status ?? 0)) await refreshAccount()
    categoryError.value = errorMessage(error, 'افزودن دسته‌بندی انجام نشد. دوباره تلاش کنید.')
  } finally {
    categoryBusy.value = false
  }
}

watch(canManageMenu, allowed => {
  if (!allowed) pricingProduct.value = undefined
})

function updatePricing(pricing: MenuPricing) {
  const product = pricingProduct.value
  if (!product || !data.value) return

  data.value = {
    data: categories.value.map(category => ({
      ...category,
      products: category.products.map(item => item.slug === product.slug ? { ...item, pricing } : item),
    })),
  }
}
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
const saved = ref<{ product: AdminProduct, edited: boolean, publiclyVisible: boolean } | null>(null)
const editingSlug = ref<string | null>(null)
const editingProduct = computed(() => categories.value
  .flatMap(category => category.products)
  .find(product => product.slug === editingSlug.value))
const nameInput = ref<HTMLInputElement>()
const photoPicker = ref<{ selectionError: string }>()
const photos = ref<File[]>([])
const pendingUpload = ref<{ product: AdminProduct, edited: boolean, publiclyVisible: boolean } | null>(null)
const saving = ref(false)
const fa = (price: number) => price.toLocaleString('fa-IR')

function resetForm() {
  photos.value = []
  pendingUpload.value = null
  editingSlug.value = null
  errors.value = {}
  failure.value = ''
  Object.assign(draft, { name: '', description: '', price_toman: '', image_url: '', is_published: false, is_available: true })
}

async function startEditing(category: AdminCategory, product: AdminProduct) {
  resetForm()
  editingSlug.value = product.slug
  categorySlug.value = category.slug
  errors.value = {}
  failure.value = ''
  saved.value = null
  Object.assign(draft, {
    name: product.name,
    description: product.description,
    price_toman: String(product.price_toman),
    image_url: product.legacy_image_url ?? '',
    is_published: product.is_published,
    is_available: product.is_available,
  })
  await nextTick()
  nameInput.value?.focus()
}

async function save() {
  if (!canManageMenu.value || saving.value || photoPicker.value?.selectionError) return

  const category = categories.value.find(item => item.slug === categorySlug.value)
  if (!category && !pendingUpload.value) {
    errors.value = { category: ['یک دسته‌بندی انتخاب کنید.'] }
    return
  }

  saving.value = true
  failure.value = ''
  errors.value = {}
  saved.value = null

  try {
    const headers = csrfHeaders()
    const base = '/api/v1/admin/menu'
    let result = pendingUpload.value
    if (result === null && category) {
      const productSlug = editingSlug.value
      const endpoint = productSlug
        ? base + '/products/' + encodeURIComponent(productSlug)
        : base + '/categories/' + encodeURIComponent(category.slug) + '/products'

      const { data: product } = await $fetch<{ data: AdminProduct }>(endpoint, {
        method: productSlug ? 'PUT' : 'POST',
        headers,
        body: { ...draft, image_url: draft.image_url || null, ...(productSlug ? { category_slug: category.slug } : {}) },
        retry: 0,
      })
      result = { product, edited: !!productSlug, publiclyVisible: product.is_published && category.is_published }
    }

    if (!result) return
    if (photos.value.length) {
      pendingUpload.value = result
      const body = new FormData()
      for (const file of photos.value) body.append('photos[]', file)

      const { data: product } = await $fetch<{ data: AdminProduct }>(
        base + '/products/' + encodeURIComponent(result.product.slug) + '/photos',
        { method: 'POST', headers, body, retry: 0 },
      )
      result = { ...result, product }
    }

    resetForm()
    saved.value = result
    await refresh()
    await refreshNuxtData(['public-menu', 'featured-menu'])
  } catch (error) {
    const response = error as { status?: number, data?: { message?: string, errors?: Record<string, string[]> } }
    if ([401, 403, 419].includes(response.status ?? 0)) await refreshAccount()

    if (pendingUpload.value) {
      const photoError = Object.values(response.data?.errors ?? {}).flat()[0]
      failure.value = 'غذا ذخیره شد، اما عکس‌ها بارگذاری نشدند. ' + (photoError ?? 'بارگذاری را دوباره امتحان کنید.')
      await refresh()
      await refreshNuxtData(['public-menu', 'featured-menu'])
    } else {
      errors.value = response.data?.errors ?? {}
      if (response.status === 419) {
        failure.value = 'نشست به‌روزرسانی شد. دوباره ذخیره کنید.'
      } else if (response.status === 401 || response.status === 403) {
        failure.value = response.data?.message ?? 'دسترسی به مدیریت منو برقرار نیست.'
      } else if (!Object.keys(errors.value).length) {
        failure.value = response.status === 404
          ? response.data?.message || 'غذا یا دسته‌بندی پیدا نشد.'
          : 'ذخیرهٔ غذا ممکن نشد. دوباره تلاش کنید.'
      }
    }
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <section class="admin-menu" aria-labelledby="admin-menu-title">
    <div class="menu-intro">
      <h1 id="admin-menu-title">مدیریت منو</h1>
      <NuxtLink v-if="canManageMenu && !exhibition" class="outline promo-link" to="/admin/promo-codes">کدهای تخفیف</NuxtLink>
      <button v-if="canManageMenu && exhibition" class="outline promo-link" type="button" :disabled="authBusy"
        @click="submitStaffSession('logout')">خروج از پنل</button>
      <p>غذاها، قیمت‌ها و وضعیت انتشار را مدیریت کنید.</p>
      <p v-if="authError && canManageMenu" class="auth-field-error" role="alert">{{ authError }}</p>
    </div>

    <div class="admin-menu-panel">
      <p v-if="accountStatus === 'pending'" role="status">در حال بررسی دسترسی…</p>
      <template v-else-if="accountStatus === 'error'">
        <p role="alert">بررسی دسترسی ممکن نشد.</p>
        <button class="outline" type="button" @click="refreshAccount">تلاش دوباره</button>
      </template>
      <template v-else-if="accountStatus === 'guest'">
        <form v-if="exhibition" class="staff-login-form" @submit.prevent="submitStaffSession('login')">
          <label>رمز ورود پنل
            <input v-model="staffPassword" type="password" dir="ltr" autocomplete="current-password" maxlength="72" required :disabled="authBusy">
          </label>
          <p v-if="authError" class="auth-field-error" role="alert">{{ authError }}</p>
          <button class="primary" type="submit" :disabled="authBusy">ورود به پنل</button>
        </form>
        <template v-else>
          <p>برای مدیریت منو وارد حساب کاربری شوید.</p>
          <button class="primary" type="button" @click="openAccount?.()">ورود به حساب</button>
        </template>
      </template>
      <p v-else-if="!canManageMenu" role="alert">برای مدیریت منو دسترسی لازم را ندارید.</p>
      <div v-else-if="error">
        <p role="alert">بارگیری دسته‌بندی‌ها ممکن نشد.</p>
        <button class="outline" type="button" @click="refresh()">تلاش دوباره</button>
      </div>
      <p v-else-if="!data && (status === 'idle' || status === 'pending')" role="status">در حال بارگیری دسته‌بندی‌ها…</p>
      <template v-else>
        <form class="staff-category-form" @submit.prevent="addCategory">
          <label>دسته‌بندی جدید
            <input v-model.trim="categoryName" maxlength="100" required :disabled="categoryBusy">
          </label>
          <button class="outline" type="submit" :disabled="categoryBusy">افزودن دسته‌بندی</button>
          <p v-if="categoryError" class="auth-field-error" role="alert">{{ categoryError }}</p>
        </form>
        <p v-if="!categories.length">برای افزودن اولین غذا، یک دسته‌بندی بسازید.</p>
      </template>

      <form v-if="canManageMenu && !error && categories.length" novalidate @submit.prevent="save">
        <div class="admin-form-heading">
          <h2>{{ pendingUpload ? 'بارگذاری عکس‌های غذای ذخیره‌شده' : editingSlug ? 'ویرایش غذا' : 'افزودن غذا' }}</h2>
          <button v-if="editingSlug && !pendingUpload" class="outline" type="button" :disabled="saving" @click="resetForm">انصراف از ویرایش</button>
        </div>
        <fieldset class="admin-fields" :disabled="saving || !!pendingUpload">
          <fieldset class="menu-sort">
            <legend>دسته‌بندی</legend>
            <div class="sort-options">
              <label v-for="category in categories" :key="category.slug">
                <input v-model="categorySlug" type="radio" name="category" :value="category.slug" aria-describedby="category-error">
                <span>{{ category.name }}{{ category.is_published ? '' : ' (پنهان)' }}</span>
              </label>
            </div>
            <p id="category-error" class="auth-field-error">{{ errors.category?.[0] }}</p>
          </fieldset>

          <label>نام غذا
            <input ref="nameInput" v-model.trim="draft.name" maxlength="255" required :aria-invalid="!!errors.name" aria-describedby="name-error">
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
          <label>نشانی جایگزین تصویر (اختیاری)
            <input v-model.trim="draft.image_url" dir="ltr" type="url" maxlength="255"
              :aria-invalid="!!errors.image_url" aria-describedby="image-error">
            <span id="image-error" class="auth-field-error">{{ errors.image_url?.[0] }}</span>
          </label>

          <div class="admin-flags">
            <label><input v-model="draft.is_available" type="checkbox"> موجود در منو</label>
            <label><input v-model="draft.is_published" type="checkbox"> انتشار در منوی عمومی</label>
          </div>
        </fieldset>

        <MenuPhotoUpload ref="photoPicker" v-model="photos" :disabled="saving"
          :photo-urls="pendingUpload?.product.image_urls ?? editingProduct?.image_urls ?? []" />

        <p v-if="failure" class="auth-field-error" role="alert">{{ failure }}</p>
        <div v-else-if="Object.keys(errors).length" class="auth-field-error" role="alert">
          {{ errors.category?.[0] || 'خطاهای فرم را برطرف کنید.' }}
        </div>
        <div v-if="saved" class="admin-result" role="status">
          <p>«{{ saved.product.name }}» {{ saved.edited ? 'به‌روزرسانی شد.' : saved.publiclyVisible ? 'در منو منتشر شد.' : 'ذخیره شد.' }}</p>
          <NuxtLink v-if="saved.publiclyVisible" :to="{ path: '/menu', hash: '#dish-' + saved.product.slug }">دیدن غذا در منو ←</NuxtLink>
        </div>

        <button class="primary" type="submit" :disabled="saving || !!photoPicker?.selectionError">
          {{ saving ? 'در حال ذخیره…' : pendingUpload ? (photos.length ? 'تلاش دوباره برای بارگذاری' : 'پایان') : editingSlug ? 'ذخیرهٔ تغییرات' : 'ذخیرهٔ غذا' }}
        </button>
      </form>
    </div>

    <section v-if="canManageMenu && categories.length" class="admin-catalog" aria-labelledby="admin-catalog-title">
      <h2 id="admin-catalog-title">غذاهای منو</h2>
      <section v-for="category in categories" :key="category.slug" class="admin-category">
        <h3>{{ category.name }} <small v-if="!category.is_published">پنهان</small></h3>
        <p v-if="!category.products.length">غذایی در این دسته وجود ندارد.</p>
        <ul v-else>
          <li v-for="product in category.products" :key="product.slug">
            <div class="admin-product-summary">
              <strong>{{ product.name }}</strong>
              <span>{{ fa(product.price_toman) }} تومان</span>
            </div>
            <div class="admin-product-actions">
              <span class="admin-status">{{ product.is_published ? product.is_available ? 'موجود' : 'ناموجود' : 'پیش‌نویس' }}</span>
              <button v-if="product.pricing" type="button" :disabled="saving || !!pendingUpload"
                :aria-label="'قیمت‌گذاری ' + product.name" @click="pricingProduct = product">قیمت‌گذاری</button>
              <button type="button" :disabled="saving || !!pendingUpload" :aria-label="'ویرایش ' + product.name" @click="startEditing(category, product)">ویرایش</button>
            </div>
          </li>
        </ul>
      </section>
    </section>
    <LazyMenuPricingEditor v-if="pricingProduct?.pricing" :key="pricingProduct.slug"
      :name="pricingProduct.name" :slug="pricingProduct.slug" :price-toman="pricingProduct.price_toman"
      :pricing="pricingProduct.pricing" @close="pricingProduct = undefined" @saved="updatePricing" />
  </section>
</template>

<style scoped>
.admin-menu { max-width: 720px; margin: clamp(24px, 5vw, 64px) auto 0; }
.promo-link { width:fit-content; min-height:44px; margin:12px 0 }
.admin-menu-panel { border: 1px solid var(--line); border-radius: 24px; padding: clamp(16px, 4vw, 32px); }
.admin-menu-panel > p + button, .admin-menu-panel > div > p + button { margin-top: 16px; }
.staff-login-form { display: grid; gap: 16px; max-width: 360px; }
.staff-login-form button { justify-self: start; }
.staff-category-form { display: flex; align-items: end; flex-wrap: wrap; gap: 12px; margin-block-end: 24px; }
.staff-category-form label { flex: 1 1 200px; max-width: 360px; }
.staff-category-form p { flex-basis: 100%; }
.admin-fields { display: grid; gap: 16px; min-width: 0; border: 0; padding: 0; margin: 0; }
textarea { display: block; width: 100%; min-height: 84px; border: 1px solid var(--muted); border-radius: 16px; background: var(--bg); color: var(--ink); padding: 12px; margin: 6px 0; font: inherit; resize: vertical; }
[aria-invalid="true"] { border-color: var(--accent); }
.admin-fields .auth-field-error { display: block; }
.admin-flags { display: flex; flex-wrap: wrap; gap: 8px 24px; }
.admin-flags label { display: flex; align-items: center; gap: 8px; }
.admin-flags input { width: 18px; height: 18px; accent-color: var(--accent); }
.admin-result a { color: var(--accent); font-weight: 700; }
.admin-form-heading, .admin-product-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 16px; }
.admin-form-heading { justify-content: space-between; }
.admin-form-heading .outline { min-height: 36px; font-size: 13px; padding-inline: 12px; }
.admin-catalog { display: grid; gap: 16px; margin-block: 36px; }
.admin-category { border: 1px solid var(--line); border-radius: 18px; padding: 14px 18px; }
.admin-category h3 small { color: var(--muted); font-weight: 400; }
.admin-category ul { padding: 0; margin: 0; list-style: none; }
.admin-category li { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px 16px; padding-block: 12px; border-top: 1px solid var(--line); }
.admin-category h3 { margin-bottom: 8px; }
.admin-product-summary { display: grid; gap: 2px; }
.admin-product-summary strong { color: var(--ink); }
.admin-product-summary span, .admin-status { color: var(--muted); font-size: 13px; }
.admin-product-actions button { padding: 6px 12px; background: var(--chip); border-radius: 100px; font-weight: 700; }
</style>
