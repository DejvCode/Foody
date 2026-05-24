<template>
  <div class="app">
    <nav class="navbar">
      <div class="navbar-brand">
        <span class="brand-icon">☕</span>
        <span class="brand-name">Foody</span>
      </div>

      <div class="navbar-links">
        <!-- Zákazník vždy vidí -->
        <RouterLink :to="`/table/${tableId}`" class="nav-link">Menu</RouterLink>
        <RouterLink :to="`/table/${tableId}/cart`" class="nav-link cart-link">
          <span>Cart</span>
          <span v-if="cart.count > 0" class="badge">{{ cart.count }}</span>
        </RouterLink>

        <!-- Employee links -->
        <template v-if="auth.isEmployee">
          <RouterLink to="/employee" class="nav-link">Tables</RouterLink>
          <RouterLink to="/kitchen" class="nav-link">Kitchen</RouterLink>
        </template>

        <!-- Admin links -->
        <template v-if="auth.isAdmin">
          <RouterLink to="/qrcodes" class="nav-link">QR Codes</RouterLink>
          <RouterLink to="/admin" class="nav-link nav-admin">Admin</RouterLink>
        </template>

        <!-- Auth -->
        <template v-if="!auth.isLoggedIn">
          <RouterLink to="/login" class="nav-link">Login</RouterLink>
          <RouterLink to="/register" class="nav-link nav-register">Register</RouterLink>
        </template>

        <template v-if="auth.isLoggedIn">
          <RouterLink v-if="auth.isCustomer" to="/account" class="nav-link">My Account</RouterLink>
          <button @click="handleLogout" class="nav-link btn-logout-nav">Logout</button>
        </template>
      </div>
    </nav>

    <main class="main-content">
      <RouterView />
    </main>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useCartStore } from './stores/cart'
import { useAuthStore } from './stores/auth'

const cart = useCartStore()
const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const tableId = computed(() => route.params.tableId || 1)

async function handleLogout() {
  await auth.logout()
  router.push('/login')
}
</script>

<style scoped>
.app { min-height: 100vh; background: var(--bg-primary); }

.navbar {
  position: sticky;
  top: 0;
  z-index: 100;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 32px;
  height: 64px;
  background: rgba(13, 13, 13, 0.92);
  backdrop-filter: blur(12px);
  border-bottom: 1px solid var(--border);
}

.navbar-brand {
  display: flex;
  align-items: center;
  gap: 10px;
}

.brand-icon { font-size: 1.4em; }

.brand-name {
  font-family: 'Playfair Display', serif;
  font-size: 1.4em;
  font-weight: 700;
  color: var(--accent);
}

.navbar-links {
  display: flex;
  align-items: center;
  gap: 8px;
}

.nav-link {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 8px 16px;
  border-radius: 8px;
  font-size: 0.9em;
  font-weight: 500;
  color: var(--text-secondary);
  transition: all 0.2s ease;
  background: none;
  border: none;
  cursor: pointer;
  font-family: 'DM Sans', sans-serif;
}

.nav-link:hover { color: var(--text-primary); background: var(--bg-hover); }
.nav-link.router-link-active { color: var(--accent); background: rgba(201,169,110,0.1); }

.nav-admin { border: 1px solid var(--border-light); }
.nav-register { border: 1px solid var(--accent); color: var(--accent); }
.nav-register:hover { background: var(--accent); color: #0d0d0d; }

.badge {
  background: var(--accent);
  color: #0d0d0d;
  border-radius: 50%;
  width: 18px;
  height: 18px;
  font-size: 0.7em;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
}

.main-content {
  max-width: 1100px;
  margin: 0 auto;
  padding: 40px 24px;
}
</style>