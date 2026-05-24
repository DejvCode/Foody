<template>
  <div class="confirmation">
    <div class="card">
      <div class="icon">✓</div>
      <p class="subtitle">Order confirmed</p>
      <h1>Thank you!</h1>
      <p class="order-num">Order <span>#{{ orderId }}</span> has been received</p>
      <p class="desc">Sit back and relax — we'll bring everything to your table shortly.</p>

      <div class="bill-section">
        <p class="bill-title">Ready to pay?</p>
        <button
          v-if="billStatus === 'unpaid'"
          @click="requestBill"
          class="btn-bill"
          :disabled="loading"
        >
          {{ loading ? 'Requesting...' : '🧾 Request Bill' }}
        </button>
        <div v-else-if="billStatus === 'requested'" class="bill-requested">
          <p>✅ Bill requested! A waiter will come to your table shortly.</p>
        </div>
        <div v-else-if="billStatus === 'paid'" class="bill-paid">
          <p>💚 Paid! Thank you for visiting us.</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'

const route = useRoute()
const orderId = route.params.orderId
const billStatus = ref('unpaid')
const loading = ref(false)

async function fetchOrder() {
  const response = await fetch(`/api/orders/${orderId}`)
  if (response.ok) {
    const data = await response.json()
    billStatus.value = data.payment_status || 'unpaid'
  }
}

async function requestBill() {
  loading.value = true
  const response = await fetch(`/api/orders/${orderId}/request-bill`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' }
  })
  if (response.ok) billStatus.value = 'requested'
  loading.value = false
}

onMounted(fetchOrder)
</script>

<style scoped>
.confirmation {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 60vh;
}

.card {
  text-align: center;
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 24px;
  padding: 60px 48px;
  max-width: 480px;
  width: 100%;
}

.icon {
  width: 64px;
  height: 64px;
  background: rgba(76, 175, 125, 0.15);
  border: 2px solid var(--success);
  color: var(--success);
  border-radius: 50%;
  font-size: 1.8em;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 24px;
}

.subtitle {
  font-size: 0.8em;
  letter-spacing: 0.2em;
  text-transform: uppercase;
  color: var(--accent);
  margin-bottom: 12px;
}

h1 { font-size: 2.5em; margin-bottom: 16px; }

.order-num { color: var(--text-secondary); margin-bottom: 12px; }
.order-num span { color: var(--accent); font-weight: 600; }

.desc { color: var(--text-muted); font-size: 0.9em; line-height: 1.7; margin-bottom: 32px; }

.bill-section {
  border-top: 1px solid var(--border);
  padding-top: 28px;
}

.bill-title {
  font-size: 0.85em;
  color: var(--text-muted);
  margin-bottom: 16px;
  text-transform: uppercase;
  letter-spacing: 0.1em;
}

.btn-bill {
  width: 100%;
  padding: 13px;
  background: var(--accent);
  color: #0d0d0d;
  border: none;
  border-radius: 10px;
  font-size: 1em;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-bill:hover:not(:disabled) { background: var(--accent-hover); }
.btn-bill:disabled { opacity: 0.5; cursor: not-allowed; }

.bill-requested {
  background: rgba(52,152,219,0.1);
  border: 1px solid #3498db;
  border-radius: 10px;
  padding: 16px;
  color: #3498db;
  font-size: 0.9em;
}

.bill-paid {
  background: rgba(76,175,125,0.1);
  border: 1px solid var(--success);
  border-radius: 10px;
  padding: 16px;
  color: var(--success);
  font-size: 0.9em;
}
</style>