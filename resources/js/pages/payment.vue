<template>
  <div class="payment">
    <div class="payment-card">
      <p class="subtitle">Secure Payment</p>
      <h1>Pay Online</h1>

      <div class="order-summary">
        <p class="summary-label">Order #{{ orderId }}</p>
        <p class="summary-total">€{{ amount }}</p>
      </div>

      <div v-if="loading" class="loading">Setting up payment...</div>

      <div v-else-if="paid" class="success-box">
        <p class="success-icon">✅</p>
        <p class="success-text">Payment successful!</p>
        <RouterLink :to="`/order/${orderId}/confirmation`" class="btn-continue">
          View Order
        </RouterLink>
      </div>

      <div v-else>
        <div class="card-field">
          <label>Card Number</label>
          <div id="card-element"></div>
        </div>
        <p v-if="errorMsg" class="error-msg">{{ errorMsg }}</p>
        <button @click="handlePayment" :disabled="processing" class="btn-pay">
          {{ processing ? 'Processing...' : `Pay €${amount}` }}
        </button>
      </div>

      <div class="test-info">
        <p>🧪 Test card: <strong>4242 4242 4242 4242</strong></p>
        <p>Any future date · Any CVC</p>
      </div>
    </div>
  </div>
</template>

<script setup>

import { useRoute } from 'vue-router'
import { loadStripe } from '@stripe/stripe-js'
import { ref, onMounted, nextTick } from 'vue'

const route = useRoute()
const orderId = route.params.orderId
const amount = ref(0)
const loading = ref(true)
const processing = ref(false)
const paid = ref(false)
const errorMsg = ref('')

let stripe = null
let cardElement = null
let clientSecret = null

onMounted(async () => {
  try {
    stripe = await loadStripe(import.meta.env.VITE_STRIPE_KEY)

    const response = await fetch('/api/payments/create-intent', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ order_id: orderId })
    })

    const data = await response.json()
    clientSecret = data.client_secret
    amount.value = data.amount

  } catch (e) {
    console.error(e)
    errorMsg.value = 'Failed to load payment form.'
  } finally {
    loading.value = false
    await nextTick()
    mountCard()
  }
})

function mountCard() {
  try {
    const elements = stripe.elements()
    cardElement = elements.create('card', {
        hidePostalCode: true,
        style: {
        base: {
          color: '#f0ece4',
          fontFamily: 'DM Sans, sans-serif',
          fontSize: '16px',
          '::placeholder': { color: '#5a5650' },
        },
        invalid: { color: '#e05c5c' },
      }
    })
    cardElement.mount('#card-element')
  } catch (e) {
    console.error(e)
    errorMsg.value = 'Failed to load payment form.'
  }
}

async function handlePayment() {
  processing.value = true
  errorMsg.value = ''

  const { error, paymentIntent } = await stripe.confirmCardPayment(clientSecret, {
    payment_method: { card: cardElement }
  })

  if (error) {
    errorMsg.value = error.message
    processing.value = false
    return
  }

  if (paymentIntent.status === 'succeeded') {
    await fetch('/api/payments/confirm', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        order_id: orderId,
        payment_intent_id: paymentIntent.id
      })
    })
    paid.value = true
  }

  processing.value = false
}
</script>

<style scoped>
.payment {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 70vh;
}

.payment-card {
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 24px;
  padding: 48px;
  width: 100%;
  max-width: 480px;
}

.subtitle {
  font-size: 0.8em;
  letter-spacing: 0.2em;
  text-transform: uppercase;
  color: var(--accent);
  margin-bottom: 8px;
}

h1 { font-size: 2em; margin-bottom: 24px; }

.order-summary {
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: var(--bg-hover);
  border-radius: 12px;
  padding: 16px 20px;
  margin-bottom: 28px;
}

.summary-label { color: var(--text-secondary); }
.summary-total {
  font-size: 1.4em;
  font-weight: 700;
  color: var(--accent);
  font-family: 'Playfair Display', serif;
}

.loading { text-align: center; color: var(--text-muted); padding: 40px; }

.card-field {
  margin-bottom: 20px;
}

.card-field label {
  display: block;
  font-size: 0.8em;
  font-weight: 600;
  letter-spacing: 0.05em;
  text-transform: uppercase;
  color: var(--text-muted);
  margin-bottom: 8px;
}

#card-element {
  background: var(--bg-primary);
  border: 1px solid var(--border-light);
  border-radius: 10px;
  padding: 14px 16px;
  transition: border-color 0.2s;
}

#card-element:focus-within {
  border-color: var(--accent);
}

.error-msg { color: var(--danger); font-size: 0.85em; margin-bottom: 12px; }

.btn-pay {
  width: 100%;
  padding: 14px;
  background: var(--accent);
  color: #0d0d0d;
  border: none;
  border-radius: 10px;
  font-size: 1em;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-pay:hover:not(:disabled) { background: var(--accent-hover); }
.btn-pay:disabled { opacity: 0.5; cursor: not-allowed; }

.success-box { text-align: center; padding: 20px 0; }
.success-icon { font-size: 3em; margin-bottom: 16px; }
.success-text { color: var(--text-primary); font-weight: 500; margin-bottom: 20px; }

.btn-continue {
  display: inline-block;
  padding: 12px 24px;
  background: var(--accent);
  color: #0d0d0d;
  border-radius: 10px;
  font-weight: 600;
  text-decoration: none;
}

.test-info {
  margin-top: 24px;
  padding: 16px;
  background: rgba(52,152,219,0.1);
  border: 1px solid rgba(52,152,219,0.3);
  border-radius: 10px;
  text-align: center;
  font-size: 0.85em;
  color: var(--text-muted);
}

.test-info strong { color: #3498db; }
</style>