<template>
  <div class="employees">
    <div class="employees-header">
      <div>
        <p class="subtitle">Restaurant management</p>
        <h1>Employees</h1>
      </div>
      <div style="display:flex; gap:12px;">
        <RouterLink to="/admin" class="btn-back">← Back to Admin</RouterLink>
        <button @click="openModal()" class="btn-add-new">+ Add Employee</button>
      </div>
    </div>

    <!-- Tabuľka zamestnancov -->
    <div class="employees-table">
      <div class="table-header">
        <span>Name</span>
        <span>Email</span>
        <span>Role</span>
        <span>Joined</span>
        <span>Actions</span>
      </div>

      <div v-for="employee in employees" :key="employee.id" class="table-row">
        <div class="employee-name">
          <div class="avatar">{{ employee.name?.charAt(0).toUpperCase() }}</div>
          <span>{{ employee.name }}</span>
        </div>
        <span class="email">{{ employee.email }}</span>
        <div class="role-wrapper">
          <select @change="changeRole(employee, $event.target.value)" class="role-select" :value="employee.role">
            <option value="employee">Employee</option>
            <option value="admin">Admin</option>
          </select>
        </div>
        <span class="date">{{ formatDate(employee.created_at) }}</span>
        <div class="actions">
          <button @click="deleteEmployee(employee)" class="btn-delete">Delete</button>
        </div>
      </div>

      <div v-if="employees.length === 0" class="empty">
        No employees yet. Add your first one!
      </div>
    </div>

    <!-- Modal -->
    <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
      <div class="modal">
        <h2>Add New Employee</h2>

        <div class="form-group">
          <label>Full Name</label>
          <input v-model="form.name" type="text" placeholder="John Doe" />
        </div>

        <div class="form-group">
          <label>Email</label>
          <input v-model="form.email" type="email" placeholder="john@foody.com" />
        </div>

        <div class="form-group">
          <label>Password</label>
          <input v-model="form.password" type="password" placeholder="Min. 6 characters" />
        </div>

        <div class="form-group">
          <label>Role</label>
          <select v-model="form.role" class="role-select-modal">
            <option value="employee">Employee</option>
            <option value="admin">Admin</option>
          </select>
        </div>

        <p v-if="formError" class="form-error">{{ formError }}</p>

        <div class="modal-actions">
          <button @click="closeModal" class="btn-cancel">Cancel</button>
          <button @click="saveEmployee" :disabled="loading" class="btn-save">
            {{ loading ? 'Creating...' : 'Create Employee' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()
const employees = ref([])
const showModal = ref(false)
const loading = ref(false)
const formError = ref('')

const form = ref({
  name: '',
  email: '',
  password: '',
  role: 'employee',
})

async function fetchEmployees() {
  const response = await fetch('/api/admin/employees', {
    headers: auth.authHeaders()
  })
  if (response.ok) employees.value = await response.json()
}

function openModal() {
  form.value = { name: '', email: '', password: '', role: 'employee' }
  formError.value = ''
  showModal.value = true
}

function closeModal() {
  showModal.value = false
}

async function saveEmployee() {
  formError.value = ''

  if (!form.value.name || !form.value.email || !form.value.password) {
    formError.value = 'Please fill in all fields.'
    return
  }

  if (form.value.password.length < 6) {
    formError.value = 'Password must be at least 6 characters.'
    return
  }

  loading.value = true
  try {
    const response = await fetch('/api/admin/employees', {
      method: 'POST',
      headers: auth.authHeaders(),
      body: JSON.stringify(form.value)
    })

    const data = await response.json()
    if (!response.ok) throw new Error(data.message || 'Something went wrong')

    await fetchEmployees()
    closeModal()
  } catch (e) {
    formError.value = e.message
  } finally {
    loading.value = false
  }
}

async function changeRole(employee, newRole) {
  await fetch(`/api/admin/employees/${employee.id}/role`, {
    method: 'PATCH',
    headers: auth.authHeaders(),
    body: JSON.stringify({ role: newRole })
  })
  await fetchEmployees()
}

async function deleteEmployee(employee) {
  if (!confirm(`Are you sure you want to delete ${employee.name}?`)) return
  await fetch(`/api/admin/employees/${employee.id}`, {
    method: 'DELETE',
    headers: auth.authHeaders()
  })
  await fetchEmployees()
}

function formatDate(datetime) {
  return new Date(datetime).toLocaleDateString('sk-SK')
}

onMounted(fetchEmployees)
</script>

<style scoped>
.employees-header {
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

.btn-back {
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

.btn-back:hover { border-color: var(--accent); color: var(--accent); }

.btn-add-new {
  background: var(--accent);
  color: #0d0d0d;
  border: none;
  padding: 10px 20px;
  border-radius: 10px;
  font-size: 0.9em;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-add-new:hover { background: var(--accent-hover); }

.employees-table {
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 16px;
  overflow: hidden;
}

.table-header {
  display: grid;
  grid-template-columns: 2fr 2fr 1fr 1fr 1fr;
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
  grid-template-columns: 2fr 2fr 1fr 1fr 1fr;
  padding: 16px 24px;
  align-items: center;
  border-bottom: 1px solid var(--border);
  transition: all 0.2s;
}

.table-row:last-child { border-bottom: none; }
.table-row:hover { background: var(--bg-hover); }

.employee-name {
  display: flex;
  align-items: center;
  gap: 12px;
}

.avatar {
  width: 36px;
  height: 36px;
  background: rgba(201,169,110,0.15);
  border: 1px solid var(--accent);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.9em;
  font-weight: 700;
  color: var(--accent);
  flex-shrink: 0;
}

.email { color: var(--text-secondary); font-size: 0.9em; }
.date { color: var(--text-muted); font-size: 0.85em; }

.role-select {
  background: var(--bg-hover);
  border: 1px solid var(--border-light);
  color: var(--text-primary);
  padding: 6px 10px;
  border-radius: 8px;
  font-size: 0.85em;
  font-family: 'DM Sans', sans-serif;
  cursor: pointer;
}

.role-select:focus { outline: none; border-color: var(--accent); }

.actions { display: flex; gap: 8px; }

.btn-delete {
  background: transparent;
  border: 1px solid var(--border);
  color: var(--text-muted);
  padding: 6px 12px;
  border-radius: 6px;
  font-size: 0.82em;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-delete:hover { border-color: var(--danger); color: var(--danger); }

.empty {
  padding: 48px;
  text-align: center;
  color: var(--text-muted);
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
  max-width: 440px;
}

.modal h2 { font-size: 1.5em; margin-bottom: 28px; }

.form-group { margin-bottom: 16px; }

label {
  display: block;
  font-size: 0.8em;
  font-weight: 600;
  letter-spacing: 0.05em;
  text-transform: uppercase;
  color: var(--text-muted);
  margin-bottom: 6px;
}

input {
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

input:focus { outline: none; border-color: var(--accent); }

.role-select-modal {
  width: 100%;
  background: var(--bg-primary);
  border: 1px solid var(--border-light);
  color: var(--text-primary);
  padding: 10px 14px;
  border-radius: 8px;
  font-size: 0.95em;
  font-family: 'DM Sans', sans-serif;
}

.form-error { color: var(--danger); font-size: 0.85em; margin-bottom: 12px; }

.modal-actions { display: flex; gap: 12px; margin-top: 24px; }

.btn-cancel {
  flex: 1;
  background: transparent;
  border: 1px solid var(--border-light);
  color: var(--text-secondary);
  padding: 11px;
  border-radius: 10px;
  font-size: 0.9em;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-cancel:hover { border-color: var(--text-secondary); color: var(--text-primary); }

.btn-save {
  flex: 2;
  background: var(--accent);
  color: #0d0d0d;
  border: none;
  padding: 11px;
  border-radius: 10px;
  font-size: 0.9em;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-save:hover:not(:disabled) { background: var(--accent-hover); }
.btn-save:disabled { opacity: 0.5; cursor: not-allowed; }
</style>