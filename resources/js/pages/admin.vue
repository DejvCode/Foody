<template>
  <div class="admin">
    <div class="admin-header">
        <div>
            <p class="subtitle">Restaurant management</p>
            <h1>Menu Admin</h1>
        </div>
        <div style="display:flex; gap:12px;">
          <button @click="handleLogout" class="btn-logout">Logout</button>
          <RouterLink to="/admin/stats" class="btn-stats">📊 Statistics</RouterLink>
          <RouterLink to="/admin/employees" class="btn-stats">👥 Employees</RouterLink>
          <button @click="openModal()" class="btn-add-new">+ Add Item</button>
        </div>
    </div>

    <!-- Zoznam itemov -->
    <div class="menu-table">
      <div class="table-header">
        <span>Item</span>
        <span>Category</span>
        <span>Price</span>
        <span>Status</span>
        <span>Actions</span>
      </div>

      <div v-for="item in items" :key="item.id" class="table-row" :class="{ unavailable: !item.available }">
        <div class="item-name">
          <span class="name">{{ item.name }}</span>
          <span class="desc">{{ item.description }}</span>
        </div>
        <span class="category-tag">{{ item.category }}</span>
        <span class="price">€{{ item.price }}</span>
        <button @click="toggleAvailable(item)" class="btn-toggle-status" :class="item.available ? 'active' : 'inactive'">
          {{ item.available ? 'Available' : 'Unavailable' }}
        </button>
        <div class="actions">
          <button @click="openModal(item)" class="btn-edit">Edit</button>
          <button @click="deleteItem(item.id)" class="btn-delete">Delete</button>
        </div>
      </div>
    </div>

    <!-- Modal -->
    <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
      <div class="modal">
        <h2>{{ editingItem ? 'Edit Item' : 'Add New Item' }}</h2>

        <div class="form-group">
          <label>Name</label>
          <input v-model="form.name" type="text" placeholder="e.g. Cappuccino" />
        </div>

        <div class="form-group">
          <label>Description</label>
          <input v-model="form.description" type="text" placeholder="Short description" />
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>Price (€)</label>
            <input v-model="form.price" type="number" step="0.01" placeholder="0.00" />
          </div>
          <div class="form-group">
            <label>Category</label>
            <input v-model="form.category" type="text" placeholder="e.g. Drinks" />
          </div>
        </div>

        <div class="form-group checkbox-group">
          <label>
            <input v-model="form.available" type="checkbox" />
            Available
          </label>
        </div>

        <p v-if="formError" class="form-error">{{ formError }}</p>

        <div class="modal-actions">
          <button @click="closeModal" class="btn-cancel">Cancel</button>
          <button @click="saveItem" class="btn-save">
            {{ editingItem ? 'Save Changes' : 'Add Item' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()
const router = useRouter()
const items = ref([])
const showModal = ref(false)
const editingItem = ref(null)
const formError = ref('')

const form = ref({
  name: '',
  description: '',
  price: '',
  category: '',
  available: true,
})

async function fetchItems() {
  const response = await fetch('/api/admin/menu', {
    headers: auth.authHeaders()
  })
  if (response.status === 401) {
    router.push('/login')
    return
  }
  items.value = await response.json()
}

function openModal(item = null) {
  editingItem.value = item
  formError.value = ''
  if (item) {
    form.value = { ...item }
  } else {
    form.value = { name: '', description: '', price: '', category: '', available: true }
  }
  showModal.value = true
}

function closeModal() {
  showModal.value = false
  editingItem.value = null
}

async function saveItem() {
  formError.value = ''
  if (!form.value.name || !form.value.price || !form.value.category) {
    formError.value = 'Please fill in all required fields.'
    return
  }
  try {
    const url = editingItem.value ? `/api/admin/menu/${editingItem.value.id}` : '/api/admin/menu'
    const method = editingItem.value ? 'PUT' : 'POST'
    const response = await fetch(url, {
      method,
      headers: auth.authHeaders(),
      body: JSON.stringify(form.value)
    })
    if (!response.ok) throw new Error('Failed to save')
    await fetchItems()
    closeModal()
  } catch (e) {
    formError.value = 'Something went wrong. Please try again.'
  }
}

async function deleteItem(id) {
  if (!confirm('Are you sure you want to delete this item?')) return
  await fetch(`/api/admin/menu/${id}`, {
    method: 'DELETE',
    headers: auth.authHeaders()
  })
  await fetchItems()
}

async function toggleAvailable(item) {
  await fetch(`/api/admin/menu/${item.id}/toggle`, {
    method: 'PATCH',
    headers: auth.authHeaders()
  })
  await fetchItems()
}

async function handleLogout() {
  await auth.logout()
  router.push('/login')
}

onMounted(fetchItems)
</script>

<style scoped>
.admin-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  margin-bottom: 40px;
  padding-bottom: 32px;
  border-bottom: 1px solid var(--border);
}

.subtitle {
  font-size: 0.8em;
  letter-spacing: 0.2em;
  text-transform: uppercase;
  color: var(--accent);
  margin-bottom: 8px;
}

h1 { font-size: 2.2em; }

.btn-add-new {
  background: var(--accent);
  color: #0d0d0d;
  border: none;
  padding: 10px 20px;
  border-radius: 10px;
  font-size: 0.9em;
  font-weight: 600;
  transition: all 0.2s;
}

.btn-add-new:hover { background: var(--accent-hover); }

.menu-table {
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 16px;
  overflow: hidden;
}

.table-header {
  display: grid;
  grid-template-columns: 2fr 1fr 0.7fr 1fr 1fr;
  padding: 14px 24px;
  background: var(--bg-hover);
  font-size: 0.75em;
  font-weight: 600;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: var(--text-muted);
  border-bottom: 1px solid var(--border);
}

.table-row {
  display: grid;
  grid-template-columns: 2fr 1fr 0.7fr 1fr 1fr;
  padding: 16px 24px;
  align-items: center;
  border-bottom: 1px solid var(--border);
  transition: all 0.2s;
}

.table-row:last-child { border-bottom: none; }
.table-row:hover { background: var(--bg-hover); }
.table-row.unavailable { opacity: 0.5; }

.item-name {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.name {
  font-weight: 500;
  color: var(--text-primary);
}

.desc {
  font-size: 0.8em;
  color: var(--text-muted);
}

.category-tag {
  font-size: 0.8em;
  background: var(--bg-hover);
  color: var(--text-secondary);
  padding: 3px 10px;
  border-radius: 20px;
  display: inline-block;
}

.price {
  color: var(--accent);
  font-weight: 500;
}

.btn-toggle-status {
  border: none;
  padding: 5px 12px;
  border-radius: 20px;
  font-size: 0.8em;
  font-weight: 600;
  transition: all 0.2s;
  width: fit-content;
}

.btn-toggle-status.active {
  background: rgba(76,175,125,0.15);
  color: var(--success);
}

.btn-toggle-status.inactive {
  background: var(--bg-hover);
  color: var(--text-muted);
}

.actions {
  display: flex;
  gap: 8px;
}

.btn-edit {
  background: transparent;
  border: 1px solid var(--border-light);
  color: var(--text-secondary);
  padding: 5px 12px;
  border-radius: 6px;
  font-size: 0.82em;
  transition: all 0.2s;
}

.btn-edit:hover {
  border-color: var(--accent);
  color: var(--accent);
}

.btn-delete {
  background: transparent;
  border: 1px solid var(--border);
  color: var(--text-muted);
  padding: 5px 12px;
  border-radius: 6px;
  font-size: 0.82em;
  transition: all 0.2s;
}

.btn-delete:hover {
  border-color: var(--danger);
  color: var(--danger);
}

/* Modal */
.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,0.7);
  backdrop-filter: blur(4px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}

.modal {
  background: var(--bg-card);
  border: 1px solid var(--border-light);
  border-radius: 20px;
  padding: 36px;
  width: 100%;
  max-width: 480px;
}

.modal h2 {
  font-size: 1.5em;
  margin-bottom: 28px;
}

.form-group {
  margin-bottom: 16px;
}

.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}

label {
  display: block;
  font-size: 0.8em;
  font-weight: 600;
  letter-spacing: 0.05em;
  text-transform: uppercase;
  color: var(--text-muted);
  margin-bottom: 6px;
}

input[type="text"],
input[type="number"] {
  width: 100%;
  background: var(--bg-primary);
  border: 1px solid var(--border-light);
  color: var(--text-primary);
  padding: 10px 14px;
  border-radius: 8px;
  font-size: 0.95em;
  font-family: 'DM Sans', sans-serif;
  transition: all 0.2s;
}

input[type="text"]:focus,
input[type="number"]:focus {
  outline: none;
  border-color: var(--accent);
}

.checkbox-group label {
  display: flex;
  align-items: center;
  gap: 8px;
  text-transform: none;
  font-size: 0.9em;
  color: var(--text-secondary);
  cursor: pointer;
}

.form-error {
  color: var(--danger);
  font-size: 0.85em;
  margin-bottom: 12px;
}

.modal-actions {
  display: flex;
  gap: 12px;
  margin-top: 24px;
}

.btn-cancel {
  flex: 1;
  background: transparent;
  border: 1px solid var(--border-light);
  color: var(--text-secondary);
  padding: 11px;
  border-radius: 10px;
  font-size: 0.9em;
  transition: all 0.2s;
}

.btn-cancel:hover {
  border-color: var(--text-secondary);
  color: var(--text-primary);
}

.btn-save {
  flex: 2;
  background: var(--accent);
  color: #0d0d0d;
  border: none;
  padding: 11px;
  border-radius: 10px;
  font-size: 0.9em;
  font-weight: 600;
  transition: all 0.2s;
}

.btn-save:hover { background: var(--accent-hover); }

.btn-logout {
  background: transparent;
  border: 1px solid var(--border-light);
  color: var(--text-secondary);
  padding: 10px 20px;
  border-radius: 10px;
  font-size: 0.9em;
  transition: all 0.2s;
}

.btn-logout:hover {
  border-color: var(--danger);
  color: var(--danger);
}

.btn-stats {
  display: inline-flex;
  align-items: center;
  background: transparent;
  border: 1px solid var(--border-light);
  color: var(--text-secondary);
  padding: 10px 20px;
  border-radius: 10px;
  font-size: 0.9em;
  transition: all 0.2s;
}

.btn-stats:hover {
  border-color: var(--accent);
  color: var(--accent);
}
</style>