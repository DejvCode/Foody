<template>
  <div class="qrcodes">
    <div class="qr-header">
      <p class="subtitle">Restaurant management</p>
      <h1>Table QR Codes</h1>
      <p class="desc">Print and place these on each table for guests to scan</p>
    </div>

    <div class="grid">
      <div v-for="table in tables" :key="table.id" class="qr-card">
        <div class="qr-label">Table {{ table.number }}</div>
        <div class="qr-canvas-wrapper">
          <canvas :ref="el => canvases[table.id] = el"></canvas>
        </div>
        <button @click="downloadQR(table)" class="btn-download">
          ↓ Download PNG
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, nextTick } from 'vue'
import QRCode from 'qrcode'

const tables = ref([])
const canvases = ref({})

async function fetchTables() {
  const response = await fetch('/api/tables')
  tables.value = await response.json()

  await nextTick()

  for (const table of tables.value) {
    const canvas = canvases.value[table.id]
    if (canvas) {
      const url = `http://192.168.0.149:8000/table/${table.number}`
      await QRCode.toCanvas(canvas, url, {
        width: 180,
        margin: 2,
        color: {
          dark: '#f0ece4',
          light: '#1c1c1c'
        }
      })
    }
  }
}

function downloadQR(table) {
  const canvas = canvases.value[table.id]
  const link = document.createElement('a')
  link.download = `foody-table-${table.number}.png`
  link.href = canvas.toDataURL()
  link.click()
}

onMounted(() => {
  fetchTables()
})
</script>

<style scoped>
.qr-header {
  text-align: center;
  margin-bottom: 56px;
  padding-bottom: 40px;
  border-bottom: 1px solid var(--border);
}

.subtitle {
  font-size: 0.8em;
  letter-spacing: 0.2em;
  text-transform: uppercase;
  color: var(--accent);
  margin-bottom: 12px;
}

h1 { font-size: 2.5em; margin-bottom: 12px; }

.desc {
  color: var(--text-secondary);
  font-size: 0.95em;
}

.grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  gap: 20px;
}

.qr-card {
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 28px 20px;
  text-align: center;
  transition: all 0.2s;
}

.qr-card:hover {
  border-color: var(--accent);
}

.qr-label {
  font-family: 'Playfair Display', serif;
  font-size: 1.1em;
  color: var(--text-primary);
  margin-bottom: 20px;
}

.qr-canvas-wrapper {
  display: flex;
  justify-content: center;
  margin-bottom: 20px;
  border-radius: 8px;
  overflow: hidden;
}

.btn-download {
  background: transparent;
  border: 1px solid var(--border-light);
  color: var(--text-secondary);
  padding: 8px 20px;
  border-radius: 8px;
  font-size: 0.85em;
  transition: all 0.2s;
  width: 100%;
}

.btn-download:hover {
  border-color: var(--accent);
  color: var(--accent);
}
</style>