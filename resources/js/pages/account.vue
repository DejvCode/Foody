<template>
  <div class="account">
    <!-- Header -->
    <div class="account-header">
      <div class="user-info">
        <div class="avatar">{{ auth.user?.name?.charAt(0).toUpperCase() }}</div>
        <div>
          <p class="subtitle">My Account</p>
          <h1>{{ auth.user?.name }}</h1>
          <p class="email">{{ auth.user?.email }}</p>
        </div>
      </div>
      <div class="points-badge">
        <p class="points-label">Current Points</p>
        <p class="points-value">{{ loyalty.points || 0 }} pts</p>
      </div>
    </div>

    <!-- Tabs -->
    <div class="tabs">
      <button v-for="tab in tabs" :key="tab.id" @click="activeTab = tab.id" class="tab" :class="{ active: activeTab === tab.id }">
        {{ tab.icon }} {{ tab.label }}
      </button>
    </div>

    <!-- Orders Tab -->
    <div v-if="activeTab === 'orders'" class="tab-content">
      <h2>Order History</h2>
      <p v-if="orders.length === 0" class="empty">No orders yet. Go grab something! 🍕</p>
      <div v-for="order in orders" :key="order.id" class="order-card">
        <div class="order-top">
          <span class="order-id">#{{ order.id }}</span>
          <span class="order-status" :class="order.status">{{ order.status }}</span>
          <span class="order-date">{{ formatDate(order.created_at) }}</span>
        </div>
        <div class="order-items">
          <span v-for="item in order.orderItems" :key="item.id" class="order-item-tag">
            {{ item.quantity }}× {{ item.menu_item?.name }}
          </span>
        </div>
        <div class="order-total">€{{ order.total }}</div>
      </div>
    </div>

    <!-- Loyalty Tab -->
    <div v-if="activeTab === 'loyalty'" class="tab-content">
      <div class="loyalty-header">
        <div class="loyalty-points">
          <p class="points-label">Available Points</p>
          <p class="points-big">{{ loyalty.points || 0 }}</p>
          <p class="points-sub">{{ loyalty.total_points_earned || 0 }} total earned</p>
        </div>

        <!-- Next milestone progress -->
        <div v-if="loyalty.next_milestone" class="next-milestone">
          <div class="milestone-info">
            <span class="milestone-icon">{{ loyalty.next_milestone.icon }}</span>
            <div>
              <p class="milestone-name">{{ loyalty.next_milestone.name }}</p>
              <p class="milestone-desc">{{ loyalty.next_milestone.description }}</p>
            </div>
            <span class="milestone-pts">{{ loyalty.next_milestone.points_required }} pts</span>
          </div>
          <div class="progress-bar">
            <div class="progress-fill" :style="{ width: progressPercent + '%' }"></div>
          </div>
          <p class="progress-label">{{ loyalty.points || 0 }} / {{ loyalty.next_milestone.points_required }} pts</p>
        </div>
      </div>

      <!-- Milestones -->
      <h2>Milestones</h2>
      <div class="milestones-grid">
        <div v-for="milestone in loyalty.milestones" :key="milestone.points_required" class="milestone-card" :class="{ achieved: milestone.can_claim }">
          <div class="milestone-card-icon">{{ milestone.icon }}</div>
          <div class="milestone-card-info">
            <p class="milestone-card-name">{{ milestone.name }}</p>
            <p class="milestone-card-desc">{{ milestone.description }}</p>
            <p class="milestone-card-pts">{{ milestone.points_required }} pts required</p>
          </div>
          <button v-if="milestone.can_claim" @click="redeemMilestone(milestone)" class="btn-redeem">
            Claim 🎁
          </button>
          <span v-else class="milestone-locked">🔒</span>
        </div>
      </div>

      <!-- My Coupons -->
      <h2>My Coupons</h2>
      <p v-if="!loyalty.my_coupons?.length" class="empty">No coupons yet. Earn points to unlock rewards!</p>
      <div class="coupons-grid">
        <div v-for="uc in loyalty.my_coupons" :key="uc.id" class="coupon-card">
          <div class="coupon-top">
            <div class="coupon-code">{{ uc.coupon.code }}</div>
            <div v-if="uc.coupon.expires_at" class="coupon-expiry">
              Expires {{ formatDate(uc.coupon.expires_at) }}
            </div>
          </div>
          <p class="coupon-desc">{{ uc.coupon.description }}</p>
          <p class="coupon-value">
            {{ uc.coupon.type === 'percentage' ? uc.coupon.value + '% off' : '€' + uc.coupon.value + ' off' }}
          </p>
        </div>
      </div>
    </div>

    <!-- Profile Tab -->
    <div v-if="activeTab === 'profile'" class="tab-content">
      <h2>Personal Information</h2>
      <div class="form-section">
        <div class="form-group">
          <label>Name</label>
          <input v-model="profileForm.name" type="text" />
        </div>
        <div class="form-group">
          <label>Email</label>
          <input v-model="profileForm.email" type="email" />
        </div>
        <button @click="updateProfile" class="btn-save">Save Changes</button>
        <p v-if="profileMsg" class="success-msg">{{ profileMsg }}</p>
      </div>

      <h2>Change Password</h2>
      <div class="form-section">
        <div class="form-group">
          <label>Current Password</label>
          <input v-model="passwordForm.current" type="password" />
        </div>
        <div class="form-group">
          <label>New Password</label>
          <input v-model="passwordForm.new" type="password" />
        </div>
        <button @click="changePassword" class="btn-save">Change Password</button>
        <p v-if="passwordMsg" class="success-msg">{{ passwordMsg }}</p>
      </div>

      <h2>Danger Zone</h2>
      <div class="form-section danger-zone">
        <p>Once you delete your account, there is no going back.</p>
        <button @click="deleteAccount" class="btn-danger">Delete Account</button>
      </div>
    </div>

    <!-- Privacy Tab -->
    <div v-if="activeTab === 'privacy'" class="tab-content">
      <h2>Privacy & Policies</h2>
      <div class="policy-section">
        <h3>Data We Collect</h3>
        <p>We collect your name, email, and order history to provide our service and personalize your experience.</p>
      </div>
      <div class="policy-section">
        <h3>How We Use Your Data</h3>
        <p>Your data is used solely for order processing, loyalty rewards, and improving our service. We never sell your data to third parties.</p>
      </div>
      <div class="policy-section">
        <h3>Your Rights</h3>
        <p>You have the right to access, modify, or delete your personal data at any time from your profile settings.</p>
      </div>
      <div class="policy-section">
        <h3>Cookies</h3>
        <p>We use essential cookies only to keep you logged in and remember your preferences.</p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()
const router = useRouter()
const orders = ref([])
const loyalty = ref({})
const profileMsg = ref('')
const passwordMsg = ref('')
const activeTab = ref('orders')

const tabs = [
  { id: 'orders', label: 'Orders' },
  { id: 'loyalty', label: 'Rewards' },
  { id: 'profile', label: 'Profile' },
  { id: 'privacy', label: 'Privacy' },
]

const profileForm = ref({
  name: auth.user?.name || '',
  email: auth.user?.email || '',
})

const passwordForm = ref({
  current: '',
  new: '',
})

const progressPercent = computed(() => {
  if (!loyalty.value.next_milestone) return 100
  const current = loyalty.value.points || 0
  const required = loyalty.value.next_milestone.points_required
  return Math.min(100, (current / required) * 100)
})

function isAchieved(milestone) {
  return milestone.can_claim
}

function isClaimed(milestone) {
  return false
}

async function fetchOrders() {
  const response = await fetch('/api/my-orders', { headers: auth.authHeaders() })
  if (response.ok) orders.value = await response.json()
}

async function fetchLoyalty() {
  const response = await fetch('/api/loyalty', { headers: auth.authHeaders() })
  if (response.ok) loyalty.value = await response.json()
}

async function redeemMilestone(milestone) {
  const response = await fetch('/api/loyalty/redeem', {
    method: 'POST',
    headers: auth.authHeaders(),
    body: JSON.stringify({ points_cost: milestone.points_required })
  })
  if (response.ok) {
    const data = await response.json()
    await fetchLoyalty()
    alert(`${data.coupon.description}\nCode: ${data.coupon.code}`)
  }
}

async function updateProfile() {
  const response = await fetch('/api/profile', {
    method: 'PUT',
    headers: auth.authHeaders(),
    body: JSON.stringify(profileForm.value)
  })
  if (response.ok) {
    const data = await response.json()
    auth.user.name = data.name
    auth.user.email = data.email
    localStorage.setItem('auth_user', JSON.stringify(auth.user))
    profileMsg.value = 'Profile updated successfully!'
    setTimeout(() => profileMsg.value = '', 3000)
  }
}

async function changePassword() {
  const response = await fetch('/api/profile/password', {
    method: 'PUT',
    headers: auth.authHeaders(),
    body: JSON.stringify(passwordForm.value)
  })
  if (response.ok) {
    passwordMsg.value = 'Password changed successfully!'
    passwordForm.value = { current: '', new: '' }
    setTimeout(() => passwordMsg.value = '', 3000)
  }
}

async function deleteAccount() {
  if (!confirm('Are you sure? This cannot be undone.')) return
  await fetch('/api/profile', {
    method: 'DELETE',
    headers: auth.authHeaders()
  })
  auth.clearAuth()
  router.push('/')
}

function formatDate(datetime) {
  return new Date(datetime).toLocaleDateString('sk-SK')
}

onMounted(() => {
  fetchOrders()
  fetchLoyalty()
})
</script>

<style scoped>
.account-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 40px;
  padding-bottom: 32px;
  border-bottom: 1px solid var(--border);
}

.user-info { display: flex; align-items: center; gap: 20px; }

.avatar {
  width: 64px;
  height: 64px;
  background: rgba(201,169,110,0.15);
  border: 2px solid var(--accent);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-family: 'Playfair Display', serif;
  font-size: 1.8em;
  color: var(--accent);
}

.subtitle {
  font-size: 0.8em;
  letter-spacing: 0.2em;
  text-transform: uppercase;
  color: var(--accent);
  margin-bottom: 4px;
}

h1 { font-size: 2em; margin-bottom: 4px; }
.email { color: var(--text-muted); font-size: 0.9em; }

.points-badge {
  background: rgba(201,169,110,0.1);
  border: 1px solid var(--accent);
  border-radius: 16px;
  padding: 16px 24px;
  text-align: center;
}

.points-label { font-size: 0.75em; text-transform: uppercase; letter-spacing: 0.1em; color: var(--text-muted); margin-bottom: 4px; }
.points-value { font-family: 'Playfair Display', serif; font-size: 1.8em; color: var(--accent); font-weight: 700; }

.tabs {
  display: flex;
  gap: 4px;
  margin-bottom: 32px;
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 4px;
}

.tab {
  flex: 1;
  padding: 10px;
  background: transparent;
  border: none;
  color: var(--text-muted);
  border-radius: 8px;
  font-size: 0.9em;
  font-family: 'DM Sans', sans-serif;
  cursor: pointer;
  transition: all 0.2s;
}

.tab:hover { color: var(--text-primary); }
.tab.active { background: var(--bg-hover); color: var(--accent); font-weight: 600; }

.tab-content h2 {
  font-size: 1.2em;
  margin-bottom: 20px;
  margin-top: 32px;
  font-family: 'DM Sans', sans-serif;
  color: var(--text-secondary);
  text-transform: uppercase;
  font-size: 0.8em;
  letter-spacing: 0.1em;
}

.tab-content h2:first-child { margin-top: 0; }

.empty { color: var(--text-muted); padding: 20px 0; }

/* Orders */
.order-card {
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 20px;
  margin-bottom: 12px;
}

.order-top { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; }
.order-id { font-weight: 600; color: var(--accent); }
.order-date { color: var(--text-muted); font-size: 0.85em; margin-left: auto; }
.order-status { font-size: 0.75em; padding: 3px 10px; border-radius: 20px; font-weight: 600; text-transform: uppercase; }
.order-status.pending   { background: rgba(243,156,18,0.15); color: #f39c12; }
.order-status.preparing { background: rgba(52,152,219,0.15); color: #3498db; }
.order-status.ready     { background: rgba(76,175,125,0.15); color: var(--success); }
.order-status.delivered { background: var(--bg-hover); color: var(--text-muted); }
.order-items { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
.order-item-tag { background: var(--bg-hover); color: var(--text-secondary); padding: 4px 10px; border-radius: 6px; font-size: 0.85em; }
.order-total { color: var(--accent); font-weight: 600; text-align: right; }

/* Loyalty */
.loyalty-header {
  display: grid;
  grid-template-columns: auto 1fr;
  gap: 24px;
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 28px;
  margin-bottom: 32px;
}

.loyalty-points { text-align: center; padding-right: 24px; border-right: 1px solid var(--border); }
.points-big { font-family: 'Playfair Display', serif; font-size: 3em; color: var(--accent); font-weight: 700; line-height: 1; }
.points-sub { color: var(--text-muted); font-size: 0.8em; margin-top: 4px; }

.next-milestone { padding-left: 8px; }
.milestone-info { display: flex; align-items: center; gap: 12px; margin-bottom: 16px; }
.milestone-icon { font-size: 2em; }
.milestone-name { font-weight: 600; color: var(--text-primary); }
.milestone-desc { color: var(--text-muted); font-size: 0.85em; }
.milestone-pts { margin-left: auto; color: var(--accent); font-weight: 600; white-space: nowrap; }

.progress-bar { background: var(--bg-hover); border-radius: 20px; height: 8px; margin-bottom: 8px; overflow: hidden; }
.progress-fill { background: var(--accent); height: 100%; border-radius: 20px; transition: width 0.5s ease; }
.progress-label { color: var(--text-muted); font-size: 0.8em; }

.milestones-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 12px; margin-bottom: 32px; }

.milestone-card {
  display: flex;
  align-items: center;
  gap: 16px;
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 16px;
  opacity: 0.5;
  transition: all 0.2s;
}

.milestone-card.achieved { opacity: 1; border-color: var(--accent); background: rgba(201,169,110,0.05); }
.milestone-card-icon { font-size: 2em; }
.milestone-card-name { font-weight: 600; color: var(--text-primary); margin-bottom: 2px; }
.milestone-card-desc { color: var(--text-muted); font-size: 0.8em; }
.milestone-card-pts { color: var(--accent); font-size: 0.75em; margin-top: 4px; }
.btn-redeem { margin-left: auto; background: var(--accent); color: #0d0d0d; border: none; padding: 8px 14px; border-radius: 8px; font-size: 0.85em; font-weight: 600; cursor: pointer; white-space: nowrap; }
.milestone-locked { margin-left: auto; font-size: 1.2em; }

.coupons-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 12px; }

.coupon-card {
  background: var(--bg-card);
  border: 1px dashed var(--accent);
  border-radius: 12px;
  padding: 20px;
  text-align: center;
}

.coupon-code { font-family: monospace; font-size: 1.1em; font-weight: 700; color: var(--accent); margin-bottom: 8px; letter-spacing: 0.1em; }
.coupon-desc { color: var(--text-secondary); font-size: 0.85em; margin-bottom: 8px; }
.coupon-value { color: var(--success); font-weight: 600; }

/* Profile */
.form-section {
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 28px;
  margin-bottom: 24px;
}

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

.btn-save {
  background: var(--accent);
  color: #0d0d0d;
  border: none;
  padding: 10px 24px;
  border-radius: 10px;
  font-size: 0.9em;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
  margin-top: 8px;
}

.btn-save:hover { background: var(--accent-hover); }
.success-msg { color: var(--success); font-size: 0.85em; margin-top: 8px; }

.danger-zone { border-color: var(--danger); }
.danger-zone p { color: var(--text-muted); margin-bottom: 16px; }

.btn-danger {
  background: transparent;
  border: 1px solid var(--danger);
  color: var(--danger);
  padding: 10px 24px;
  border-radius: 10px;
  font-size: 0.9em;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-danger:hover { background: var(--danger); color: white; }

/* Privacy */
.policy-section { margin-bottom: 24px; }
.policy-section h3 { font-family: 'DM Sans', sans-serif; font-size: 1em; font-weight: 600; color: var(--text-primary); margin-bottom: 8px; }
.policy-section p { color: var(--text-secondary); line-height: 1.7; font-size: 0.95em; }

@media (max-width: 700px) {
  .loyalty-header { grid-template-columns: 1fr; }
  .loyalty-points { border-right: none; border-bottom: 1px solid var(--border); padding-right: 0; padding-bottom: 20px; }
  .account-header { flex-direction: column; align-items: flex-start; }
}

.milestone-card.claimed { 
  opacity: 0.6; 
  border-color: var(--success); 
  background: rgba(76,175,125,0.05); 
}
.claimed-label { 
  margin-left: auto; 
  color: var(--success); 
  font-size: 0.85em; 
  font-weight: 600; 
  white-space: nowrap;
}

.coupon-top {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 8px;
}
.coupon-expiry {
  font-size: 0.7em;
  color: var(--text-muted);
}
</style>