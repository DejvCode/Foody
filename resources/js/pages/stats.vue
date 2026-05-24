<template>
  <div class="stats">
    <!-- Header -->
    <div class="stats-header">
      <div>
        <p class="subtitle">Restaurant management</p>
        <h1>Statistics</h1>
      </div>
      <div class="header-right">
        <RouterLink to="/admin" class="btn-back">← Back to Admin</RouterLink>
      </div>
    </div>

    <!-- Period selector -->
    <div class="period-selector">
      <button
        v-for="p in periods"
        :key="p.value"
        @click="selectPeriod(p.value)"
        class="period-btn"
        :class="{ active: period === p.value }"
      >
        {{ p.label }}
      </button>
    </div>

    <div v-if="loading" class="loading">Loading statistics...</div>

    <div v-else>
      <!-- Summary cards -->
      <div class="summary-cards">
        <div class="summary-card">
          <p class="card-label">Total Revenue</p>
          <p class="card-value">€{{ data.summary.total_revenue }}</p>
        </div>
        <div class="summary-card">
          <p class="card-label">Total Orders</p>
          <p class="card-value">{{ data.summary.total_orders }}</p>
        </div>
        <div class="summary-card">
          <p class="card-label">Avg. Order Value</p>
          <p class="card-value">€{{ data.summary.avg_order }}</p>
        </div>
      </div>

      <!-- Revenue chart -->
      <div class="chart-card">
        <h2>Revenue Over Time</h2>
        <canvas ref="revenueChart"></canvas>
      </div>

      <div class="bottom-grid">
        <!-- Top items -->
        <div class="table-card">
          <h2>🏆 Best Sellers</h2>
          <div class="data-table">
            <div class="data-header">
              <span>Item</span>
              <span>Category</span>
              <span>Sold</span>
              <span>Revenue</span>
            </div>
            <div v-for="(item, index) in data.top_items" :key="item.menu_item_id" class="data-row">
              <span class="item-rank">
                <span class="rank">{{ index + 1 }}</span>
                {{ item.menu_item?.name }}
              </span>
              <span class="category-tag">{{ item.menu_item?.category }}</span>
              <span class="number">{{ item.total_sold }}x</span>
              <span class="revenue">€{{ Number(item.total_revenue).toFixed(2) }}</span>
            </div>
            <div v-if="data.top_items.length === 0" class="no-data">No data for this period</div>
          </div>
        </div>

        <!-- Table stats -->
        <div class="table-card">
          <h2>🪑 Table Performance</h2>
          <div class="data-table">
            <div class="data-header">
              <span>Table</span>
              <span>Orders</span>
              <span>Revenue</span>
            </div>
            <div v-for="table in data.table_stats" :key="table.table_id" class="data-row">
              <span>Table {{ table.table_id }}</span>
              <span class="number">{{ table.total_orders }}</span>
              <span class="revenue">€{{ Number(table.total_revenue).toFixed(2) }}</span>
            </div>
            <div v-if="data.table_stats.length === 0" class="no-data">No data for this period</div>
          </div>
        </div>
      </div>

      <!-- Category breakdown -->
      <div class="bottom-grid" v-if="data.revenue_by_category.length > 0">
        <div class="table-card">
          <h2>📂 Revenue by Category</h2>
          <div class="data-table">
            <div class="data-header">
              <span>Category</span>
              <span>Revenue</span>
            </div>
            <div v-for="cat in data.revenue_by_category" :key="cat.category" class="data-row">
              <span>{{ cat.category }}</span>
              <span class="revenue">€{{ Number(cat.revenue).toFixed(2) }}</span>
            </div>
          </div>
        </div>

        <div class="chart-card-small">
          <h2>Category Split</h2>
          <canvas ref="categoryChart"></canvas>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, nextTick, watch } from 'vue'
import { useAuthStore } from '../stores/auth'
import Chart from 'chart.js/auto'

const auth = useAuthStore()
const loading = ref(true)
const period = ref('month')
const data = ref({ summary: { total_revenue: 0, total_orders: 0, avg_order: 0 }, top_items: [], table_stats: [], revenue_by_day: [], revenue_by_category: [] })

const revenueChart = ref(null)
const categoryChart = ref(null)
let revenueChartInstance = null
let categoryChartInstance = null

const periods = [
  { label: 'Hour',     value: 'hour' },
  { label: 'Today',    value: 'day' },
  { label: 'Week',     value: 'week' },
  { label: 'Month',    value: 'month' },
  { label: '3 Months', value: '3months' },
  { label: 'Year',     value: 'year' },
  { label: 'All Time', value: 'all' },
]

async function fetchStats() {
  loading.value = true
  try {
    const response = await fetch(`/api/admin/stats?period=${period.value}`)
    data.value = await response.json()
    await nextTick()
    setTimeout(() => {
      renderCharts()
    }, 300)
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
}

function selectPeriod(p) {
  period.value = p
  fetchStats()
}

function renderCharts() {
    console.log('canvas refs:', revenueChart.value, categoryChart.value)
    console.log('rendering charts', data.value.revenue_by_day, data.value.revenue_by_category)
  // Revenue chart
  if (revenueChartInstance) revenueChartInstance.destroy()
  if (revenueChart.value && data.value.revenue_by_day.length > 0) {
    revenueChartInstance = new Chart(revenueChart.value, {
      type: 'line',
      data: {
        labels: data.value.revenue_by_day.map(d => d.date),
        datasets: [{
          label: 'Revenue (€)',
          data: data.value.revenue_by_day.map(d => d.revenue),
          borderColor: '#c9a96e',
          backgroundColor: 'rgba(201,169,110,0.1)',
          fill: true,
          tension: 0.4,
          pointBackgroundColor: '#c9a96e',
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { labels: { color: '#9a9488' } } },
        scales: {
          x: { ticks: { color: '#5a5650' }, grid: { color: '#2a2a2a' } },
          y: { ticks: { color: '#5a5650', callback: v => '€' + v }, grid: { color: '#2a2a2a' } }
        }
      }
    })
  }

  // Category pie chart
  if (categoryChartInstance) categoryChartInstance.destroy()
  if (categoryChart.value && data.value.revenue_by_category.length > 0) {
    categoryChartInstance = new Chart(categoryChart.value, {
      type: 'doughnut',
      data: {
        labels: data.value.revenue_by_category.map(c => c.category),
        datasets: [{
          data: data.value.revenue_by_category.map(c => c.revenue),
          backgroundColor: ['#c9a96e', '#4caf7d', '#3498db', '#e05c5c', '#9b59b6'],
        }]
      },
      options: {
        responsive: true,
        plugins: {
          legend: { position: 'bottom', labels: { color: '#9a9488', padding: 16 } }
        }
      }
    })
  }
}

onMounted(fetchStats)
</script>

<style scoped>
.stats-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  margin-bottom: 32px;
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
h2 { font-size: 1.1em; margin-bottom: 20px; font-family: 'DM Sans', sans-serif; font-weight: 600; }

.btn-back {
  background: transparent;
  border: 1px solid var(--border-light);
  color: var(--text-secondary);
  padding: 10px 20px;
  border-radius: 10px;
  font-size: 0.9em;
  transition: all 0.2s;
}

.btn-back:hover {
  border-color: var(--accent);
  color: var(--accent);
}

.period-selector {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  margin-bottom: 32px;
}

.period-btn {
  background: var(--bg-card);
  border: 1px solid var(--border);
  color: var(--text-secondary);
  padding: 8px 16px;
  border-radius: 8px;
  font-size: 0.85em;
  transition: all 0.2s;
}

.period-btn:hover {
  border-color: var(--accent);
  color: var(--accent);
}

.period-btn.active {
  background: rgba(201,169,110,0.15);
  border-color: var(--accent);
  color: var(--accent);
  font-weight: 600;
}

.loading {
  text-align: center;
  color: var(--text-muted);
  padding: 80px;
}

.summary-cards {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 16px;
  margin-bottom: 24px;
}

.summary-card {
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 24px;
}

.card-label {
  font-size: 0.8em;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: var(--text-muted);
  margin-bottom: 8px;
}

.card-value {
  font-family: 'Playfair Display', serif;
  font-size: 2em;
  font-weight: 700;
  color: var(--accent);
}

.chart-card {
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 28px;
  margin-bottom: 24px;
}

.chart-card-small {
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 28px;
}

.bottom-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
  margin-bottom: 24px;
}

.table-card {
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 28px;
}

.data-table {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.data-header {
  display: grid;
  grid-template-columns: 2fr 1fr 0.7fr 1fr;
  padding: 8px 12px;
  font-size: 0.75em;
  font-weight: 600;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: var(--text-muted);
}

.data-row {
  display: grid;
  grid-template-columns: 2fr 1fr 0.7fr 1fr;
  padding: 12px;
  border-radius: 8px;
  font-size: 0.9em;
  transition: all 0.2s;
}

.data-row:hover { background: var(--bg-hover); }

.item-rank {
  display: flex;
  align-items: center;
  gap: 10px;
}

.rank {
  background: rgba(201,169,110,0.15);
  color: var(--accent);
  width: 22px;
  height: 22px;
  border-radius: 50%;
  font-size: 0.75em;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.category-tag {
  font-size: 0.8em;
  background: var(--bg-hover);
  color: var(--text-secondary);
  padding: 2px 8px;
  border-radius: 20px;
  display: inline-flex;
  align-items: center;
  width: fit-content;
}

.number { color: var(--text-primary); font-weight: 500; }
.revenue { color: var(--accent); font-weight: 500; }
.no-data { color: var(--text-muted); font-size: 0.9em; padding: 16px 12px; }

@media (max-width: 768px) {
  .summary-cards { grid-template-columns: 1fr; }
  .bottom-grid { grid-template-columns: 1fr; }
  .period-selector { gap: 6px; }
  .period-btn { padding: 6px 12px; font-size: 0.8em; }
}
</style>