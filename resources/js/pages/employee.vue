<template>
  <div class="employee">
    <div class="employee-header">
      <div>
        <p class="subtitle">Staff Dashboard</p>
        <h1>Tables Overview</h1>
      </div>
      <div class="header-right">
        <span class="live-badge">● Live</span>
        <span class="welcome">{{ auth.user?.name }}</span>
      </div>
    </div>

    <!-- Tables grid -->
    <div class="tables-grid">
      <div
        v-for="table in tables"
        :key="table.id"
        class="table-card"
        :class="getTableStatus(table.id)"
        @click="selectedTable = selectedTable === table.id ? null : table.id"
      >
        <div class="table-number">{{ table.number }}</div>
        <div class="table-status-label">{{ getTableStatusLabel(table.id) }}</div>
        <div v-if="getTableOrders(table.id).length > 0" class="table-orders-count">
          {{ getTableOrders(table.id).length }} order(s)
        </div>
      </div>
    </div>

    <!-- Detail vybraného stola -->
    <div v-if="selectedTable" class="table-detail">
      <h2>Orders for Table {{ selectedTable }}</h2>

      <div v-if="getTableOrders(selectedTable).length === 0" class="empty">
        No active orders for this table.
      </div>

      <div v-for="order in getTableOrders(selectedTable)" :key="order.id" class="order-card" :class="order.status">
        <!-- Order header -->
        <div class="order-header">
          <span class="order-id">#{{ order.id }}</span>
          <span class="order-status-badge" :class="order.status">{{ order.status }}</span>
          <span class="order-time">{{ formatTime(order.created_at) }}</span>
          <button @click="toggleOrder(order.id)" class="btn-expand">
            {{ expandedOrder === order.id ? '▲' : '▼' }}
          </button>
        </div>

        <!-- Order items — rozbaliteľné -->
        <div v-if="expandedOrder === order.id" class="order-body">
          <div class="order-items-list">
            <div v-for="item in order.order_items" :key="item.id" class="order-item-row">
              <span class="qty">{{ item.quantity }}×</span>
              <span class="item-name">{{ item.menu_item?.name }}</span>
              <span class="item-price">€{{ (item.price * item.quantity).toFixed(2) }}</span>
              <div class="item-actions">
                <input
                  v-model="itemDiscountForm[item.id]"
                  type="number"
                  min="0"
                  max="100"
                  placeholder="%"
                  class="item-discount-input"
                />
                <button @click="applyItemDiscount(order, item)" class="btn-item-discount">%</button>
                <button @click="cancelItem(order, item)" class="btn-cancel-item" title="Cancel item">✕</button>
              </div>
            </div>
          </div>

          <!-- Zľava -->
          <div class="discount-section">
            <p class="discount-label">Add Discount</p>
            <div class="discount-row">
              <input
                v-model="discountForm[order.id]"
                type="number"
                min="0"
                max="100"
                placeholder="% discount"
                class="discount-input"
              />
              <button @click="applyDiscount(order)" class="btn-discount">Apply %</button>
              <button @click="applyFixedDiscount(order)" class="btn-discount btn-fixed">- €</button>
            </div>
          </div>

          <!-- Total -->
          <div class="order-footer">
            <span class="order-total">Total: €{{ order.total }}</span>
            <div class="payment-section">
              <span v-if="order.payment_status === 'requested'" class="bill-alert">
                🧾 Bill Requested!
              </span>
              <span v-else-if="order.payment_status === 'paid'" class="bill-paid">
                ✅ Paid
              </span>
              <div v-if="order.payment_status === 'requested'" class="pay-buttons">
                <button @click="markPaid(order, 'cash')" class="btn-pay btn-cash">💵 Cash</button>
                <button @click="markPaid(order, 'card')" class="btn-pay btn-card">💳 Card</button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { useAuthStore } from '../stores/auth'

const itemDiscountForm = ref({})
const auth = useAuthStore()
const tables = ref([])
const orders = ref([])
const selectedTable = ref(null)
const expandedOrder = ref(null)
const discountForm = ref({})
let interval = null

async function fetchData() {
  const [tablesRes, ordersRes] = await Promise.all([
    fetch('/api/tables'),
    fetch('/api/orders', { headers: auth.authHeaders() })
  ])
  tables.value = await tablesRes.json()
  orders.value = await ordersRes.json()
}

function getTableOrders(tableId) {
  return orders.value.filter(o => o.table_id === tableId && o.status !== 'delivered')
}

function getTableStatus(tableId) {
  const tableOrders = getTableOrders(tableId)
  if (tableOrders.length === 0) return 'free'
  if (tableOrders.some(o => o.status === 'pending')) return 'pending'
  if (tableOrders.some(o => o.status === 'preparing')) return 'preparing'
  if (tableOrders.some(o => o.status === 'ready')) return 'ready'
  return 'free'
}

function getTableStatusLabel(tableId) {
  const status = getTableStatus(tableId)
  const labels = { free: 'Free', pending: 'New Order', preparing: 'Preparing', ready: 'Ready!' }
  return labels[status]
}

function toggleOrder(orderId) {
  expandedOrder.value = expandedOrder.value === orderId ? null : orderId
}

async function applyItemDiscount(order, item) {
  const percent = itemDiscountForm.value[item.id]
  if (!percent || percent <= 0 || percent > 100) return

  await fetch(`/api/orders/${order.id}/items/${item.id}/discount`, {
    method: 'PATCH',
    headers: auth.authHeaders(),
    body: JSON.stringify({ value: percent })
  })
  itemDiscountForm.value[item.id] = ''
  await fetchData()
}

async function cancelItem(order, item) {
  if (!confirm(`Cancel ${item.quantity}× ${item.menu_item?.name}?`)) return

  await fetch(`/api/orders/${order.id}/items/${item.id}`, {
    method: 'DELETE',
    headers: auth.authHeaders()
  })
  await fetchData()
}

async function applyDiscount(order) {
  const percent = discountForm.value[order.id]
  if (!percent || percent <= 0 || percent > 100) return

  await fetch(`/api/orders/${order.id}/discount`, {
    method: 'PATCH',
    headers: auth.authHeaders(),
    body: JSON.stringify({ type: 'percentage', value: percent })
  })
  discountForm.value[order.id] = ''
  await fetchData()
}

async function applyFixedDiscount(order) {
  const amount = discountForm.value[order.id]
  if (!amount || amount <= 0) return

  await fetch(`/api/orders/${order.id}/discount`, {
    method: 'PATCH',
    headers: auth.authHeaders(),
    body: JSON.stringify({ type: 'fixed', value: amount })
  })
  discountForm.value[order.id] = ''
  await fetchData()
}

async function markPaid(order, method) {
  await fetch(`/api/orders/${order.id}/mark-paid`, {
    method: 'PATCH',
    headers: auth.authHeaders(),
    body: JSON.stringify({ payment_method: method })
  })
  await fetchData()
}

function formatTime(datetime) {
  return new Date(datetime).toLocaleTimeString('sk-SK', { hour: '2-digit', minute: '2-digit' })
}

onMounted(() => {
  fetchData()
  interval = setInterval(fetchData, 5000)
})

onUnmounted(() => clearInterval(interval))
</script>

<style scoped>
.employee-header {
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
h2 { font-size: 1.3em; margin-bottom: 20px; font-family: 'DM Sans', sans-serif; }

.header-right { display: flex; align-items: center; gap: 16px; }
.live-badge { color: var(--success); font-size: 0.85em; font-weight: 500; }
.welcome { color: var(--text-secondary); font-size: 0.9em; }

.tables-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
  gap: 16px;
  margin-bottom: 40px;
}

.table-card {
  background: var(--bg-card);
  border: 2px solid var(--border);
  border-radius: 16px;
  padding: 24px;
  text-align: center;
  cursor: pointer;
  transition: all 0.2s;
}

.table-card:hover { border-color: var(--accent); }
.table-card.pending { border-color: #f39c12; background: rgba(243,156,18,0.05); }
.table-card.preparing { border-color: #3498db; background: rgba(52,152,219,0.05); }
.table-card.ready { border-color: var(--success); background: rgba(76,175,125,0.05); }

.table-number {
  font-family: 'Playfair Display', serif;
  font-size: 2.5em;
  font-weight: 700;
  color: var(--text-primary);
  margin-bottom: 8px;
}

.table-status-label {
  font-size: 0.8em;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: var(--text-muted);
}

.table-card.pending .table-status-label { color: #f39c12; }
.table-card.preparing .table-status-label { color: #3498db; }
.table-card.ready .table-status-label { color: var(--success); }
.table-orders-count { margin-top: 6px; font-size: 0.75em; color: var(--text-muted); }

/* Orders */
.table-detail { margin-top: 20px; }

.order-card {
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 20px;
  margin-bottom: 12px;
}

.order-card.pending { border-top: 3px solid #f39c12; }
.order-card.preparing { border-top: 3px solid #3498db; }
.order-card.ready { border-top: 3px solid var(--success); }

.order-header {
  display: flex;
  align-items: center;
  gap: 12px;
}

.order-id { font-weight: 600; color: var(--accent); }
.order-time { color: var(--text-muted); font-size: 0.85em; margin-left: auto; }

.btn-expand {
  background: var(--bg-hover);
  border: 1px solid var(--border-light);
  color: var(--text-secondary);
  width: 28px;
  height: 28px;
  border-radius: 6px;
  cursor: pointer;
  font-size: 0.75em;
  transition: all 0.2s;
}

.btn-expand:hover { border-color: var(--accent); color: var(--accent); }

.order-status-badge {
  font-size: 0.75em;
  padding: 3px 10px;
  border-radius: 20px;
  font-weight: 600;
  text-transform: uppercase;
}

.order-status-badge.pending { background: rgba(243,156,18,0.15); color: #f39c12; }
.order-status-badge.preparing { background: rgba(52,152,219,0.15); color: #3498db; }
.order-status-badge.ready { background: rgba(76,175,125,0.15); color: var(--success); }

.order-body {
  margin-top: 16px;
  border-top: 1px solid var(--border);
  padding-top: 16px;
}

.order-items-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin-bottom: 16px;
}

.order-item-row {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 8px 12px;
  background: var(--bg-hover);
  border-radius: 8px;
}

.qty { color: var(--accent); font-weight: 600; min-width: 24px; }
.item-name { flex: 1; color: var(--text-primary); }
.item-price { color: var(--text-secondary); font-size: 0.9em; }

.btn-cancel-item {
  background: transparent;
  border: 1px solid var(--border);
  color: var(--text-muted);
  width: 26px;
  height: 26px;
  border-radius: 6px;
  cursor: pointer;
  font-size: 0.75em;
  transition: all 0.2s;
  display: flex;
  align-items: center;
  justify-content: center;
}

.btn-cancel-item:hover { border-color: var(--danger); color: var(--danger); }

.discount-section {
  margin-bottom: 16px;
  padding: 12px;
  background: var(--bg-hover);
  border-radius: 8px;
}

.discount-label {
  font-size: 0.75em;
  text-transform: uppercase;
  letter-spacing: 0.1em;
  color: var(--text-muted);
  margin-bottom: 8px;
}

.discount-row { display: flex; gap: 8px; align-items: center; }

.discount-input {
  background: var(--bg-primary);
  border: 1px solid var(--border-light);
  color: var(--text-primary);
  padding: 8px 12px;
  border-radius: 8px;
  font-size: 0.9em;
  width: 120px;
  font-family: 'DM Sans', sans-serif;
  -moz-appearance: textfield;
}

.discount-input::-webkit-outer-spin-button,
.discount-input::-webkit-inner-spin-button {
  -webkit-appearance: none;
  margin: 0;
}

.discount-input:focus { outline: none; border-color: var(--accent); }

.btn-discount {
  background: transparent;
  border: 1px solid var(--accent);
  color: var(--accent);
  padding: 8px 14px;
  border-radius: 8px;
  font-size: 0.85em;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-discount:hover { background: var(--accent); color: #0d0d0d; }
.btn-fixed { border-color: var(--success); color: var(--success); }
.btn-fixed:hover { background: var(--success); color: white; }

.order-footer {
  display: flex;
  justify-content: flex-end;
  padding-top: 12px;
  border-top: 1px solid var(--border);
}

.order-total { color: var(--accent); font-weight: 600; font-size: 1.1em; }

.item-actions {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-left: auto;
}

.item-discount-input {
  background: var(--bg-hover);
  border: 1px solid var(--border-light);
  color: var(--text-primary);
  padding: 4px 8px;
  border-radius: 6px;
  font-size: 0.8em;
  width: 52px;
  font-family: 'DM Sans', sans-serif;
  text-align: center;
  -moz-appearance: textfield;
}

.item-discount-input::-webkit-outer-spin-button,
.item-discount-input::-webkit-inner-spin-button {
  -webkit-appearance: none;
  margin: 0;
}

.item-discount-input:focus { 
  outline: none; 
  border-color: var(--accent); 
}

.btn-item-discount {
  background: transparent;
  border: 1px solid var(--accent);
  color: var(--accent);
  width: 26px;
  height: 26px;
  border-radius: 6px;
  cursor: pointer;
  font-size: 0.75em;
  font-weight: 700;
  transition: all 0.2s;
}

.btn-item-discount:hover { background: var(--accent); color: #0d0d0d; }

.payment-section {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 8px;
}

.bill-alert {
  color: #f39c12;
  font-weight: 600;
  font-size: 0.9em;
  animation: pulse 1.5s infinite;
}

.bill-paid {
  color: var(--success);
  font-weight: 600;
  font-size: 0.9em;
}

.pay-buttons {
  display: flex;
  gap: 8px;
}

.btn-pay {
  border: none;
  padding: 7px 14px;
  border-radius: 8px;
  font-size: 0.82em;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-cash { background: rgba(243,156,18,0.2); color: #f39c12; }
.btn-cash:hover { background: #f39c12; color: white; }
.btn-card { background: rgba(52,152,219,0.2); color: #3498db; }
.btn-card:hover { background: #3498db; color: white; }

@keyframes pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.5; }
}
</style>