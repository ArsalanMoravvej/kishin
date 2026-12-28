<script setup lang="ts">
import type { CustomerAddress } from '~/types/location'

const props = defineProps<{ phone: string }>()
const emit = defineEmits<{ edit: [address: CustomerAddress | null] }>()
const { list, write, errorMessage } = useAddressApi(props.phone)
const addresses = ref<CustomerAddress[]>([])
const pending = ref(true)
const failure = ref('')
const notice = ref('')
const deletion = ref<CustomerAddress>()
const dialog = ref<HTMLDialogElement>()

async function load() {
  pending.value = true
  failure.value = ''
  try {
    addresses.value = await list()
  } catch (error) {
    failure.value = await errorMessage(error)
  } finally {
    pending.value = false
  }
}

function confirmDelete(address: CustomerAddress) {
  deletion.value = address
  dialog.value?.showModal()
}

async function change(method: 'PATCH' | 'DELETE', id: number) {
  if (pending.value) return
  dialog.value?.close()
  pending.value = true
  failure.value = ''
  notice.value = ''
  try {
    const result = await write(method, id)
    if (result) {
      notice.value = result.message
      addresses.value = []
      await load()
    }
  } catch (error) {
    failure.value = await errorMessage(error)
  } finally {
    pending.value = false
  }
}

onMounted(load)
</script>

<template>
  <section class="addresses" aria-labelledby="addresses-title">
    <div class="titlebar">
      <h2 id="addresses-title">نشانی‌های من</h2>
      <button class="add" :disabled="pending" @click="emit('edit', null)">
        <span aria-hidden="true">＋</span> افزودن نشانی
      </button>
    </div>
    <p v-if="notice" role="status">{{ notice }}</p>
    <div v-if="failure" role="alert">
      {{ failure }}
      <button class="retry" @click="load">بارگذاری دوباره</button>
    </div>
    <p v-if="pending" role="status">در حال به‌روزرسانی نشانی‌ها…</p>
    <p v-else-if="!failure && !addresses.length">هنوز نشانی‌ای ثبت نکرده‌اید.</p>
    <ul v-if="addresses.length" :aria-busy="pending">
      <li v-for="item in addresses" :key="item.id">
        <div class="titlebar">
          <h3>{{ item.title }}</h3>
          <span v-if="item.is_default" class="badge">پیش‌فرض</span>
        </div>
        <p>{{ item.address }}<span v-if="item.plaque">، پلاک {{ item.plaque }}</span><span v-if="item.unit">، واحد {{ item.unit }}</span></p>
        <p v-if="item.recipient_name" class="recipient">{{ item.recipient_name }} · <bdi dir="ltr">{{ item.recipient_phone }}</bdi></p>
        <div class="controls">
          <button :disabled="pending" @click="emit('edit', item)">ویرایش</button>
          <button v-if="!item.is_default" :disabled="pending" @click="change('PATCH', item.id)">انتخاب به‌عنوان پیش‌فرض</button>
          <button class="remove" :disabled="pending" @click="confirmDelete(item)">حذف</button>
        </div>
      </li>
    </ul>
    <dialog ref="dialog" aria-labelledby="delete-title" @close="deletion = undefined">
      <h3 id="delete-title">حذف نشانی «{{ deletion?.title }}»؟</h3>
      <p>{{ deletion?.address }}</p>
      <p v-if="deletion?.is_default && addresses.length > 1">جدیدترین نشانی باقی‌مانده، پیش‌فرض می‌شود.</p>
      <div class="controls">
        <button autofocus @click="dialog?.close()">انصراف</button>
        <button class="primary" @click="deletion && change('DELETE', deletion.id)">حذف نشانی</button>
      </div>
    </dialog>
  </section>
</template>

<style scoped>
.addresses { overflow-wrap:anywhere }
.titlebar,.controls { display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:wrap }
h2,h3,p,ul { margin:0 }
h2 { font-size:clamp(23px,3vw,30px) }
h3 { font-size:21px }
p,[role=alert] { margin-top:10px }
ul { padding:0; list-style:none }
li { padding:18px 20px 8px; border:1px solid var(--line); border-radius:20px; margin-top:16px }
.badge { padding:3px 12px; border-radius:20px; background:var(--chip); font-weight:bold; font-size:14px }
button { font-weight:bold; min-height:44px }
.add,.remove,.retry,[role=status] { color:var(--accent) }
.add span { font-size:20px; vertical-align:middle }
.recipient { color:var(--muted) }
.controls { margin-top:14px; justify-content:start; column-gap:18px; font-size:15px }
li .controls { border-top:1px solid var(--line) }
.remove,.primary { margin-inline-start:auto }
dialog { padding:26px; overflow-wrap:anywhere }
@media(max-width:540px) {
  li { padding:14px 14px 6px }
  .controls { column-gap:12px; font-size:14px }
}
</style>
