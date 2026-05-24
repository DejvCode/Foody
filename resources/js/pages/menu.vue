<template>
  <div class="menu">
    <div class="menu-header">
      <p class="menu-subtitle">Table {{ tableId }}</p>
      <h1 class="menu-title">Our Menu</h1>
      <p class="menu-desc">Fresh ingredients, crafted with care</p>
    </div>

    <p v-if="loading" class="loading">Loading menu...</p>
    <p v-if="error" class="error">Something went wrong. Please try again.</p>

    <div v-for="(items, category) in groupedItems" :key="category" class="category">
      <div class="category-header">
        <h2>{{ category }}</h2>
        <div class="category-line"></div>
      </div>

      <div class="items">
        <div v-for="item in items" :key="item.id" class="item">
          <div class="item-info">
            <h3>{{ item.name }}</h3>
            <p>{{ item.description }}</p>
          </div>
          <div class="item-right">
            <span class="item-price">€{{ item.price }}</span>
            <button @click="addToCart(item)" class="btn-add">
              + Add
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { useCartStore } from '../stores/cart'

const cart = useCartStore()
const route = useRoute()
const tableId = computed(() => route.params.tableId)
const menuItems = ref([])
const loading = ref(true)
const error = ref(false)

onMounted(async () => {
  try {
    const response = await fetch('/api/menu')
    menuItems.value = await response.json()
  } catch (e) {
    error.value = true
  } finally {
    loading.value = false
  }
})

const groupedItems = computed(() => {
  return menuItems.value.reduce((groups, item) => {
    if (!groups[item.category]) groups[item.category] = []
    groups[item.category].push(item)
    return groups
  }, {})
})

function addToCart(item) {
  cart.addItem(item)
}
</script>

<style scoped>
.menu-header {
  text-align: center;
  margin-bottom: 56px;
  padding-bottom: 40px;
  border-bottom: 1px solid var(--border);
}

.menu-subtitle {
  font-size: 0.8em;
  font-weight: 500;
  letter-spacing: 0.2em;
  text-transform: uppercase;
  color: var(--accent);
  margin-bottom: 12px;
}

.menu-title {
  font-size: 3em;
  color: var(--text-primary);
  margin-bottom: 12px;
}

.menu-desc {
  color: var(--text-secondary);
  font-size: 1em;
}

.loading, .error {
  text-align: center;
  color: var(--text-secondary);
  padding: 40px;
}

.category {
  margin-bottom: 48px;
}

.category-header {
  display: flex;
  align-items: center;
  gap: 16px;
  margin-bottom: 20px;
}

.category-header h2 {
  font-size: 1.3em;
  color: var(--text-secondary);
  white-space: nowrap;
  font-weight: 400;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  font-size: 0.85em;
}

.category-line {
  flex: 1;
  height: 1px;
  background: var(--border);
}

.items {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 20px 24px;
  border-radius: 12px;
  background: var(--bg-card);
  border: 1px solid var(--border);
  transition: all 0.2s ease;
}

.item:hover {
  background: var(--bg-hover);
  border-color: var(--border-light);
}

.item-info h3 {
  font-family: 'DM Sans', sans-serif;
  font-size: 1em;
  font-weight: 500;
  color: var(--text-primary);
  margin-bottom: 4px;
}

.item-info p {
  font-size: 0.85em;
  color: var(--text-muted);
}

.item-right {
  display: flex;
  align-items: center;
  gap: 16px;
  flex-shrink: 0;
  margin-left: 20px;
}

.item-price {
  font-size: 1em;
  font-weight: 500;
  color: var(--accent);
  min-width: 48px;
  text-align: right;
}

.btn-add {
  background: transparent;
  color: var(--accent);
  border: 1px solid var(--accent);
  padding: 7px 16px;
  border-radius: 8px;
  font-size: 0.85em;
  font-weight: 500;
  transition: all 0.2s ease;
  white-space: nowrap;
}

.btn-add:hover {
  background: var(--accent);
  color: #0d0d0d;
}
</style>