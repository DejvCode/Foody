<template>
  <div class="kitchen">
    <div class="kitchen-header">
      <div>
        <p class="subtitle">Live orders</p>
        <h1>Kitchen Dashboard</h1>
      </div>
      <div class="header-right">
        <span class="live-badge">● Live</span>
        <button @click="showDelivered = !showDelivered" class="btn-toggle">
          {{ showDelivered ? 'Hide Delivered' : 'Show Delivered' }}
        </button>
      </div>
    </div>

    <p v-if="filteredOrders.length === 0" class="empty">
      No active orders. Waiting... ⏳
    </p>

    <div class="orders-grid">
      <div
        v-for="order in filteredOrders"
        :key="order.id"
        class="order-card"
        :class="order.status"
      >
        <div class="order-header">
          <div class="order-meta">
            <span class="order-id">#{{ order.id }}</span>
            <span class="order-table">Table {{ order.table_id }}</span>
          </div>
          <div class="order-status-badge" :class="order.status">
            {{ statusLabel(order.status) }}
          </div>
        </div>

        <div class="order-time">{{ formatTime(order.created_at) }}</div>

        <div class="order-items">
          <div v-for="item in order.order_items" :key="item.id" class="order-item">
            <span class="quantity">{{ item.quantity }}×</span>
            <span class="name">{{ item.menu_item.name }}</span>
          </div>
        </div>

        <div class="order-footer">
          <span class="order-total">€{{ order.total }}</span>
          <div class="status-buttons">
            <button
              v-if="order.status === 'pending'"
              @click="updateStatus(order.id, 'preparing')"
              class="btn-action btn-preparing"
            >
              Start Preparing
            </button>
            <button
              v-if="order.status === 'preparing'"
              @click="updateStatus(order.id, 'ready')"
              class="btn-action btn-ready"
            >
              Mark Ready
            </button>
            <button
              v-if="order.status === 'ready'"
              @click="updateStatus(order.id, 'delivered')"
              class="btn-action btn-delivered"
            >
              Delivered
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useAuthStore } from '../stores/auth'

const orders = ref([])
const showDelivered = ref(false)
let interval = null

const auth = useAuthStore()

async function fetchOrders() {
  const response = await fetch('/api/orders', {
    headers: auth.authHeaders()
  })
  orders.value = await response.json()
}

async function updateStatus(id, status) {
  await fetch(`/api/orders/${id}/status`, {
    method: 'PATCH',
    headers: auth.authHeaders(),
    body: JSON.stringify({ status })
  })
  await fetchOrders()
}

function formatTime(datetime) {
  return new Date(datetime).toLocaleTimeString('sk-SK', {
    hour: '2-digit',
    minute: '2-digit'
  })
}

function statusLabel(status) {
  const labels = {
    pending: 'Pending',
    preparing: 'Preparing',
    ready: 'Ready',
    delivered: 'Delivered'
  }
  return labels[status]
}

const filteredOrders = computed(() => {
  if (showDelivered.value) return orders.value
  return orders.value.filter(o => o.status !== 'delivered')
})

onMounted(() => {
  fetchOrders()
  interval = setInterval(fetchOrders, 5000)
})

onUnmounted(() => {
  clearInterval(interval)
})
</script>

<style scoped>
.kitchen-header {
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

.header-right {
  display: flex;
  align-items: center;
  gap: 12px;
}

.live-badge {
  color: var(--success);
  font-size: 0.85em;
  font-weight: 500;
  letter-spacing: 0.05em;
}

.btn-toggle {
  background: var(--bg-card);
  border: 1px solid var(--border-light);
  color: var(--text-secondary);
  padding: 8px 16px;
  border-radius: 8px;
  font-size: 0.85em;
  transition: all 0.2s;
}

.btn-toggle:hover {
  border-color: var(--accent);
  color: var(--accent);
}

.empty {
  text-align: center;
  color: var(--text-muted);
  padding: 80px;
  font-size: 1.1em;
}

.orders-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
  gap: 16px;
}

.order-card {
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 20px;
  transition: all 0.2s;
}

.order-card.pending   { border-top: 3px solid #f39c12; }
.order-card.preparing { border-top: 3px solid #3498db; }
.order-card.ready     { border-top: 3px solid var(--success); }
.order-card.delivered { opacity: 0.5; }

.order-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 8px;
}

.order-meta {
  display: flex;
  align-items: center;
  gap: 10px;
}

.order-id {
  font-family: 'Playfair Display', serif;
  font-size: 1.1em;
  font-weight: 600;
  color: var(--text-primary);
}

.order-table {
  font-size: 0.8em;
  color: var(--text-muted);
  background: var(--bg-hover);
  padding: 2px 8px;
  border-radius: 4px;
}

.order-status-badge {
  font-size: 0.75em;
  font-weight: 600;
  letter-spacing: 0.05em;
  padding: 3px 10px;
  border-radius: 20px;
  text-transform: uppercase;
}

.order-status-badge.pending   { background: rgba(243,156,18,0.15); color: #f39c12; }
.order-status-badge.preparing { background: rgba(52,152,219,0.15); color: #3498db; }
.order-status-badge.ready     { background: rgba(76,175,125,0.15); color: var(--success); }
.order-status-badge.delivered { background: var(--bg-hover); color: var(--text-muted); }

.order-time {
  font-size: 0.8em;
  color: var(--text-muted);
  margin-bottom: 16px;
}

.order-items {
  border-top: 1px solid var(--border);
  border-bottom: 1px solid var(--border);
  padding: 12px 0;
  margin-bottom: 16px;
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.order-item {
  display: flex;
  gap: 8px;
  font-size: 0.9em;
}

.quantity {
  color: var(--accent);
  font-weight: 600;
  min-width: 24px;
}

.name { color: var(--text-primary); }

.order-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.order-total {
  font-weight: 600;
  color: var(--accent);
}

.btn-action {
  border: none;
  padding: 8px 14px;
  border-radius: 8px;
  font-size: 0.82em;
  font-weight: 600;
  transition: all 0.2s;
}

.btn-preparing { background: rgba(52,152,219,0.2); color: #3498db; }
.btn-preparing:hover { background: #3498db; color: white; }

.btn-ready { background: rgba(76,175,125,0.2); color: var(--success); }
.btn-ready:hover { background: var(--success); color: white; }

.btn-delivered { background: var(--bg-hover); color: var(--text-muted); }
.btn-delivered:hover { background: var(--text-muted); color: white; }
</style>