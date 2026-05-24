<template>
  <div class="cart">
    <div class="cart-header">
      <p class="cart-subtitle">Review your selection</p>
      <h1>Your Order</h1>
    </div>

    <div v-if="cart.items.length === 0" class="empty">
      <p class="empty-icon">🛒</p>
      <p class="empty-text">Your cart is empty</p>
      <RouterLink :to="`/table/${tableId}`" class="btn-back">Browse Menu</RouterLink>
    </div>

    <div v-else class="cart-content">
      <div class="cart-items">
        <div v-for="item in cart.items" :key="item.id" class="cart-item">
          <div class="cart-item-info">
            <h3>{{ item.name }}</h3>
            <span class="cart-item-price">€{{ item.price }}</span>
          </div>
          <div class="cart-item-controls">
            <button @click="cart.updateQuantity(item.id, item.quantity - 1)" class="qty-btn">−</button>
            <span class="qty">{{ item.quantity }}</span>
            <button @click="cart.updateQuantity(item.id, item.quantity + 1)" class="qty-btn">+</button>
            <button @click="cart.removeItem(item.id)" class="btn-remove">🗑</button>
          </div>
        </div>
      </div>

      <div class="cart-summary">
        <div class="summary-row">
          <span>Subtotal</span>
          <span>€{{ cart.total }}</span>
        </div>
        <div class="summary-row total">
          <span>Total</span>
          <span>€{{ cart.total }}</span>
        </div>

        <p v-if="errorMsg" class="error-msg">{{ errorMsg }}</p>

        <button @click="placeOrder" :disabled="loading" class="btn-order">
          {{ loading ? 'Placing order...' : 'Place Order' }}
        </button>
        <button @click="placeAndPay" :disabled="loading" class="btn-pay-online">
          💳 Pay Online
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useCartStore } from '../stores/cart'
import { useAuthStore } from '../stores/auth'

const cart = useCartStore()
const route = useRoute()
const router = useRouter()
const loading = ref(false)
const auth = useAuthStore()
const errorMsg = ref('')
const tableId = computed(() => route.params.tableId)

async function placeOrder() {
  loading.value = true
  errorMsg.value = ''
  try {
    const response = await fetch('/api/orders', {
    method: 'POST',
    headers: auth.isLoggedIn 
      ? auth.authHeaders() 
      : { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      table_id: route.params.tableId,
      items: cart.items.map(item => ({ id: item.id, quantity: item.quantity }))
    })
  })
    const data = await response.json()
    if (!response.ok) throw new Error(data.message || 'Something went wrong')
    cart.clearCart()
    router.push(`/order/${data.order_id}/confirmation`)
  } catch (e) {
    errorMsg.value = e.message
  } finally {
    loading.value = false
  }
}

async function placeAndPay() {
  loading.value = true
  errorMsg.value = ''
  try {
    const response = await fetch('/api/orders', {
      method: 'POST',
      headers: auth.isLoggedIn ? auth.authHeaders() : { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        table_id: route.params.tableId,
        items: cart.items.map(item => ({ id: item.id, quantity: item.quantity }))
      })
    })
    const data = await response.json()
    if (!response.ok) throw new Error(data.message || 'Something went wrong')
    cart.clearCart()
    router.push(`/order/${data.order_id}/payment`)
  } catch (e) {
    errorMsg.value = e.message
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
.cart-header {
  text-align: center;
  margin-bottom: 48px;
  padding-bottom: 32px;
  border-bottom: 1px solid var(--border);
}

.cart-subtitle {
  font-size: 0.8em;
  letter-spacing: 0.2em;
  text-transform: uppercase;
  color: var(--accent);
  margin-bottom: 12px;
}

.cart-header h1 {
  font-size: 2.5em;
}

.empty {
  text-align: center;
  padding: 80px 20px;
}

.empty-icon { font-size: 3em; margin-bottom: 16px; }
.empty-text { color: var(--text-secondary); margin-bottom: 24px; }

.btn-back {
  display: inline-block;
  padding: 10px 24px;
  border: 1px solid var(--accent);
  color: var(--accent);
  border-radius: 8px;
  font-size: 0.9em;
  transition: all 0.2s;
}
.btn-back:hover {
  background: var(--accent);
  color: #0d0d0d;
}

.cart-content {
  display: grid;
  grid-template-columns: 1fr 340px;
  gap: 32px;
  align-items: start;
}

.cart-items {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.cart-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 20px 24px;
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 12px;
  transition: all 0.2s;
}

.cart-item:hover {
  border-color: var(--border-light);
}

.cart-item-info h3 {
  font-family: 'DM Sans', sans-serif;
  font-size: 1em;
  font-weight: 500;
  margin-bottom: 4px;
}

.cart-item-price {
  color: var(--accent);
  font-size: 0.9em;
}

.cart-item-controls {
  display: flex;
  align-items: center;
  gap: 8px;
}

.qty-btn {
  background: var(--bg-hover);
  border: 1px solid var(--border-light);
  color: var(--text-primary);
  width: 32px;
  height: 32px;
  border-radius: 8px;
  font-size: 1em;
  transition: all 0.2s;
}

.qty-btn:hover {
  border-color: var(--accent);
  color: var(--accent);
}

.qty {
  min-width: 24px;
  text-align: center;
  font-weight: 500;
}

.btn-remove {
  background: transparent;
  border: 1px solid var(--border);
  color: var(--text-muted);
  width: 32px;
  height: 32px;
  border-radius: 8px;
  font-size: 0.85em;
  transition: all 0.2s;
}

.btn-remove:hover {
  border-color: var(--danger);
  color: var(--danger);
}

.cart-summary {
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 28px;
  position: sticky;
  top: 88px;
}

.summary-row {
  display: flex;
  justify-content: space-between;
  padding: 10px 0;
  color: var(--text-secondary);
  font-size: 0.95em;
  border-bottom: 1px solid var(--border);
}

.summary-row.total {
  border-bottom: none;
  padding-top: 16px;
  color: var(--text-primary);
  font-size: 1.1em;
  font-weight: 600;
}

.error-msg {
  color: var(--danger);
  font-size: 0.85em;
  margin-top: 12px;
}

.btn-order {
  width: 100%;
  padding: 14px;
  margin-top: 20px;
  background: var(--accent);
  color: #0d0d0d;
  border: none;
  border-radius: 10px;
  font-size: 1em;
  font-weight: 600;
  letter-spacing: 0.02em;
  transition: all 0.2s;
}

.btn-order:hover:not(:disabled) {
  background: var(--accent-hover);
}

.btn-order:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

@media (max-width: 700px) {
  .cart-content {
    grid-template-columns: 1fr;
  }
}

.btn-pay-online {
  width: 100%;
  padding: 14px;
  margin-top: 10px;
  background: transparent;
  color: var(--accent);
  border: 1px solid var(--accent);
  border-radius: 10px;
  font-size: 1em;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-pay-online:hover:not(:disabled) {
  background: rgba(201,169,110,0.1);
}
</style>