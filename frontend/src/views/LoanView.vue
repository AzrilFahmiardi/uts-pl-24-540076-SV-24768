<script setup>
import { onMounted, reactive, ref } from 'vue'
import api from '../services/api'

const equipment = ref([])
const loans = ref([])
const errors = ref({})
const notice = ref('')
const emptyForm = () => ({ equipment_id: '', borrower_nim: '', borrower_name: '', quantity: 1 })
const form = reactive(emptyForm())

async function load() {
  const [equipmentResponse, loanResponse] = await Promise.all([api.get('/equipment'), api.get('/loans')])
  equipment.value = equipmentResponse.data.data
  loans.value = loanResponse.data.data
}

async function borrow() {
  errors.value = {}
  notice.value = ''
  try {
    await api.post('/loans', form)
    Object.assign(form, emptyForm())
    notice.value = 'Pinjaman tersimpan.'
    await load()
  } catch (e) {
    // Isian dibiarkan supaya petugas bisa memperbaikinya.
    if (e.response?.status === 422) errors.value = e.response.data.errors
    else if (e.response?.status === 409) notice.value = e.response.data.message
    else throw e
  }
}

async function giveBack(loan) {
  errors.value = {}
  notice.value = ''
  try {
    await api.patch(`/loans/${loan.id}/return`)
    notice.value = 'Alat sudah dikembalikan.'
  } catch (e) {
    if (e.response?.status !== 409) throw e
    notice.value = e.response.data.message
  }
  await load()
}

const time = (value) => new Date(value).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' })

onMounted(load)
</script>

<template>
  <main class="wrap">
    <header class="bar">
      <h1>Peminjaman Alat</h1>
      <router-link to="/">Kembali ke inventaris</router-link>
    </header>

    <section class="card">
      <h2>Catat pinjaman</h2>
      <form class="grid" @submit.prevent="borrow">
        <label>Alat
          <select v-model="form.equipment_id" required>
            <option value="" disabled>Pilih alat</option>
            <option v-for="item in equipment" :key="item.id" :value="item.id">
              {{ item.code }} - {{ item.name }} ({{ item.condition }})
            </option>
          </select>
          <small v-if="errors.equipment_id" class="error">{{ errors.equipment_id[0] }}</small>
        </label>
        <label>NIM peminjam
          <input v-model="form.borrower_nim" maxlength="30" required />
          <small v-if="errors.borrower_nim" class="error">{{ errors.borrower_nim[0] }}</small>
        </label>
        <label>Nama peminjam
          <input v-model="form.borrower_name" required />
          <small v-if="errors.borrower_name" class="error">{{ errors.borrower_name[0] }}</small>
        </label>
        <label>Jumlah
          <input v-model.number="form.quantity" type="number" min="1" required />
          <small v-if="errors.quantity" class="error">{{ errors.quantity[0] }}</small>
        </label>
        <div class="actions">
          <button>Pinjamkan</button>
        </div>
      </form>
      <p v-if="notice" class="muted" role="status">{{ notice }}</p>
    </section>

    <section class="card">
      <h2>Daftar pinjaman</h2>
      <table>
        <thead>
          <tr><th>Alat</th><th>NIM</th><th>Nama</th><th>Jumlah</th><th>Dipinjam</th><th>Status</th></tr>
        </thead>
        <tbody>
          <tr v-for="loan in loans" :key="loan.id">
            <td>{{ loan.equipment.code }} - {{ loan.equipment.name }}</td>
            <td>{{ loan.borrower_nim }}</td>
            <td>{{ loan.borrower_name }}</td>
            <td>{{ loan.quantity }}</td>
            <td>{{ time(loan.borrowed_at) }}</td>
            <td>
              <span v-if="loan.returned_at" class="muted">Kembali {{ time(loan.returned_at) }}</span>
              <button v-else @click="giveBack(loan)">Kembalikan</button>
            </td>
          </tr>
          <tr v-if="!loans.length"><td colspan="6" class="muted">Belum ada pinjaman.</td></tr>
        </tbody>
      </table>
    </section>
  </main>
</template>
