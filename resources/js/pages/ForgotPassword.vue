<template>
  <div class="login">
    <div class="login-card">
      <div class="login-brand">
        <span>☕</span>
        <span class="brand-name">Foody</span>
      </div>

      <p class="login-subtitle">Account Recovery</p>
      <h1>Forgot Password</h1>

      <div v-if="!sent">
        <p class="info-text">Enter your email and we'll send you a reset link.</p>
        <div class="form-group">
          <label>Email</label>
          <input v-model="email" type="email" placeholder="your@email.com" @keyup.enter="handleSubmit" />
        </div>
        <p v-if="errorMsg" class="error-msg">{{ errorMsg }}</p>
        <button @click="handleSubmit" :disabled="loading" class="btn-login">
          {{ loading ? 'Sending...' : 'Send Reset Link' }}
        </button>
      </div>

      <div v-else class="success-box">
        <p class="success-icon">📧</p>
        <p class="success-text">Reset link sent! Check your email inbox.</p>
        <p class="success-sub">Open Mailpit at <a href="http://127.0.0.1:8025" target="_blank">127.0.0.1:8025</a> to see the email.</p>
      </div>

      <p class="switch-auth">
        Remember your password?
        <RouterLink to="/login">Sign in</RouterLink>
      </p>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'

const email = ref('')
const loading = ref(false)
const errorMsg = ref('')
const sent = ref(false)

async function handleSubmit() {
  loading.value = true
  errorMsg.value = ''
  try {
    const response = await fetch('/api/auth/forgot-password', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email: email.value })
    })
    if (!response.ok) throw new Error('Email not found')
    sent.value = true
  } catch (e) {
    errorMsg.value = e.message
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
.login {
  min-height: 80vh;
  display: flex;
  align-items: center;
  justify-content: center;
}

.login-card {
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 24px;
  padding: 48px;
  width: 100%;
  max-width: 420px;
}

.login-brand {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 32px;
  font-size: 1.4em;
}

.brand-name {
  font-family: 'Playfair Display', serif;
  color: var(--accent);
  font-weight: 700;
}

.login-subtitle {
  font-size: 0.8em;
  letter-spacing: 0.2em;
  text-transform: uppercase;
  color: var(--accent);
  margin-bottom: 8px;
}

h1 { font-size: 2em; margin-bottom: 24px; }

.info-text { color: var(--text-muted); font-size: 0.9em; margin-bottom: 20px; }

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
  padding: 12px 16px;
  border-radius: 10px;
  font-size: 0.95em;
  font-family: 'DM Sans', sans-serif;
  transition: all 0.2s;
}

input:focus { outline: none; border-color: var(--accent); }

.error-msg { color: var(--danger); font-size: 0.85em; margin-bottom: 12px; }

.btn-login {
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
  margin-top: 8px;
}

.btn-login:hover:not(:disabled) { background: var(--accent-hover); }
.btn-login:disabled { opacity: 0.5; cursor: not-allowed; }

.success-box { text-align: center; padding: 20px 0; }
.success-icon { font-size: 3em; margin-bottom: 16px; }
.success-text { color: var(--text-primary); font-weight: 500; margin-bottom: 8px; }
.success-sub { color: var(--text-muted); font-size: 0.85em; }
.success-sub a { color: var(--accent); }

.switch-auth {
  text-align: center;
  margin-top: 24px;
  color: var(--text-muted);
  font-size: 0.9em;
}

.switch-auth a { color: var(--accent); }
</style>