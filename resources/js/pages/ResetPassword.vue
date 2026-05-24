<template>
  <div class="login">
    <div class="login-card">
      <div class="login-brand">
        <span>☕</span>
        <span class="brand-name">Foody</span>
      </div>

      <p class="login-subtitle">Account Recovery</p>
      <h1>New Password</h1>

      <div v-if="!done">
        <div class="form-group">
          <label>New Password</label>
          <input v-model="password" type="password" placeholder="Min. 6 characters" @keyup.enter="handleReset" />
        </div>
        <p v-if="errorMsg" class="error-msg">{{ errorMsg }}</p>
        <button @click="handleReset" :disabled="loading" class="btn-login">
          {{ loading ? 'Resetting...' : 'Reset Password' }}
        </button>
      </div>

      <div v-else class="success-box">
        <p class="success-icon">✅</p>
        <p class="success-text">Password reset successfully!</p>
        <RouterLink to="/login" class="btn-login" style="display:block; text-align:center; margin-top:16px;">
          Sign In
        </RouterLink>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRoute } from 'vue-router'

const route = useRoute()
const password = ref('')
const loading = ref(false)
const errorMsg = ref('')
const done = ref(false)

async function handleReset() {
  loading.value = true
  errorMsg.value = ''
  try {
    const response = await fetch('/api/auth/reset-password', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        token: route.query.token,
        email: route.query.email,
        password: password.value,
      })
    })
    const data = await response.json()
    if (!response.ok) throw new Error(data.message || 'Something went wrong')
    done.value = true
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
  text-decoration: none;
}

.btn-login:hover:not(:disabled) { background: var(--accent-hover); }
.btn-login:disabled { opacity: 0.5; cursor: not-allowed; }

.success-box { text-align: center; padding: 20px 0; }
.success-icon { font-size: 3em; margin-bottom: 16px; }
.success-text { color: var(--text-primary); font-weight: 500; }
</style>