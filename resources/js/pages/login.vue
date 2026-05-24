<template>
  <div class="login">
    <div class="login-card">
      <div class="login-brand">
        <span>☕</span>
        <span class="brand-name">Foody</span>
      </div>

      <p class="login-subtitle">Admin Panel</p>
      <h1>Welcome back</h1>

      <div class="form-group">
        <label>Email</label>
        <input
          v-model="email"
          type="email"
          placeholder="admin@foody.com"
          @keyup.enter="handleLogin"
        />
      </div>

      <div class="form-group">
        <label>Password</label>
        <input
          v-model="password"
          type="password"
          placeholder="••••••••"
          @keyup.enter="handleLogin"
        />
        <div class="forgot-link">
          <RouterLink to="/forgot-password">Forgot password?</RouterLink>
        </div>
      </div>

      <p v-if="errorMsg" class="error-msg">{{ errorMsg }}</p>

      <button @click="handleLogin" :disabled="loading" class="btn-login">
        {{ loading ? 'Signing in...' : 'Sign In' }}
      </button>
      <p class="switch-auth">
        Don't have an account?
        <RouterLink to="/register">Register</RouterLink>
      </p>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()
const router = useRouter()
const email = ref('')
const password = ref('')
const loading = ref(false)
const errorMsg = ref('')

async function handleLogin() {
  loading.value = true
  errorMsg.value = ''
  try {
    const user = await auth.login(email.value, password.value)
    // Presmeruj podľa role
    if (user.role === 'admin') router.push('/admin')
    else if (user.role === 'employee') router.push('/employee')
    else router.push('/account')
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

h1 {
  font-size: 2em;
  margin-bottom: 32px;
}

.form-group {
  margin-bottom: 16px;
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

input:focus {
  outline: none;
  border-color: var(--accent);
}

.error-msg {
  color: var(--danger);
  font-size: 0.85em;
  margin-bottom: 12px;
}

.btn-login {
  width: 100%;
  padding: 13px;
  margin-top: 8px;
  background: var(--accent);
  color: #0d0d0d;
  border: none;
  border-radius: 10px;
  font-size: 1em;
  font-weight: 600;
  transition: all 0.2s;
}

.btn-login:hover:not(:disabled) { background: var(--accent-hover); }
.btn-login:disabled { opacity: 0.5; cursor: not-allowed; }

.switch-auth {
  text-align: center;
  margin-top: 20px;
  color: var(--text-muted);
  font-size: 0.9em;
}
.switch-auth a { color: var(--accent); }

.forgot-link {
  text-align: right;
  margin-top: -8px;
  margin-bottom: 16px;
}

.forgot-link a {
  color: var(--text-muted);
  font-size: 0.85em;
  transition: color 0.2s;
}

.forgot-link a:hover { color: var(--accent); }
</style>