<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import type { Statistics as StatsType } from '../types'
import { getStatistics } from '../services/api'

const stats = ref<StatsType | null>(null)
const loading = ref(false)
const error = ref<string | null>(null)

const typeConfig = [
  { key: 'development', label: 'Développement', emoji: '💻', color: 'var(--color-lavender)', gradient: 'var(--gradient-dream)' },
  { key: 'satisfaction', label: 'Satisfactions', emoji: '✅', color: 'var(--color-mint)', gradient: 'var(--gradient-ocean)' },
  { key: 'insatisfaction', label: 'Insatisfactions', emoji: '⚠️', color: 'var(--color-rose)', gradient: 'var(--gradient-sunset)' },
  { key: 'interest', label: 'Points d\'intérêt', emoji: '💡', color: 'var(--color-peach)', gradient: 'var(--gradient-retro)' },
]

const totalEntries = computed(() => {
  if (!stats.value) return 0
  return Object.values(stats.value).reduce((sum, count) => sum + count, 0)
})

onMounted(() => {
  loadStatistics()
})

async function loadStatistics() {
  loading.value = true
  error.value = null

  try {
    stats.value = await getStatistics()
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'Failed to load statistics'
    console.error('Error loading statistics:', e)
  } finally {
    loading.value = false
  }
}

function getPercentage(count: number): number {
  if (totalEntries.value === 0) return 0
  return Math.round((count / totalEntries.value) * 100)
}
</script>

<template>
  <section class="statistics">
    <div v-if="loading" class="loading">Chargement des statistiques...</div>

    <div v-else-if="error" class="error">{{ error }}</div>

    <div v-else-if="stats" class="stats-grid">
      <div
        v-for="type in typeConfig"
        :key="type.key"
        class="stat-card glass"
        :style="{ borderTopColor: type.color }"
      >
        <div class="stat-icon" :style="{ background: type.gradient }">
          {{ type.emoji }}
        </div>
        <div class="stat-content">
          <h3 class="stat-label">{{ type.label }}</h3>
          <div class="stat-value">{{ stats[type.key as keyof StatsType] }}</div>
          <div class="stat-percentage">
            {{ getPercentage(stats[type.key as keyof StatsType]) }}%
          </div>
        </div>
      </div>

      <div class="stat-card stat-total">
        <div class="stat-icon">📊</div>
        <div class="stat-content">
          <h3 class="stat-label">Total</h3>
          <div class="stat-value">{{ totalEntries }}</div>
          <div class="stat-percentage">entrées</div>
        </div>
      </div>
    </div>
  </section>
</template>

<style scoped>
.statistics {
  margin-bottom: var(--spacing-xl);
}

.loading,
.error {
  text-align: center;
  padding: var(--spacing-lg);
  color: var(--text-secondary);
  font-weight: var(--font-weight-medium);
}

.error {
  color: var(--text-primary);
  background: linear-gradient(135deg, rgba(255, 179, 217, 0.2) 0%, rgba(255, 205, 178, 0.2) 100%);
  border-radius: var(--radius-sm);
  border: 1px solid var(--color-rose);
  backdrop-filter: var(--glass-blur);
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(5, 1fr);
  gap: var(--spacing-md);
}

.stat-card {
  background: var(--bg-card);
  backdrop-filter: var(--glass-backdrop);
  -webkit-backdrop-filter: var(--glass-backdrop);
  border-radius: var(--radius-md);
  padding: var(--spacing-lg);
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: var(--spacing-md);
  box-shadow: var(--shadow-soft);
  border: 1px solid var(--border-glass);
  border-top: 3px solid var(--border-medium);
  position: relative;
  overflow: hidden;
  text-align: center;
}

.stat-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: linear-gradient(135deg, transparent 0%, rgba(255, 255, 255, 0.1) 100%);
  opacity: 0;
}

.stat-card:hover {
  box-shadow: var(--shadow-medium);
}

.stat-card:hover::before {
  opacity: 1;
}

.stat-total {
  border-top-color: var(--color-violet);
  background: linear-gradient(135deg, rgba(199, 206, 234, 0.1) 0%, rgba(255, 255, 255, 0.8) 100%);
}

.stat-icon {
  width: 48px;
  height: 48px;
  border-radius: var(--radius-md);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: var(--font-size-2xl);
  color: white;
  flex-shrink: 0;
  box-shadow: var(--shadow-soft);
  border: 2px solid rgba(255, 255, 255, 0.5);
  position: relative;
  z-index: 1;
}

.stat-total .stat-icon {
  background: var(--gradient-pastel);
}

.stat-content {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-xs);
  position: relative;
  z-index: 1;
  width: 100%;
}

.stat-label {
  margin: 0;
  font-size: var(--font-size-xs);
  color: var(--text-secondary);
  font-weight: var(--font-weight-semibold);
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.stat-value {
  font-size: var(--font-size-3xl);
  font-weight: var(--font-weight-bold);
  font-family: var(--font-retro);
  background: var(--gradient-pastel);
  -webkit-background-clip: text;
  background-clip: text;
  -webkit-text-fill-color: transparent;
  margin: 0;
  line-height: var(--line-height-tight);
}

.stat-percentage {
  font-size: var(--font-size-xs);
  color: var(--text-tertiary);
  font-weight: var(--font-weight-medium);
}

@media (max-width: 1024px) {
  .stats-grid {
    grid-template-columns: repeat(3, 1fr);
  }
}

@media (max-width: 768px) {
  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
    gap: var(--spacing-sm);
  }

  .stat-card {
    padding: var(--spacing-md);
  }

  .stat-icon {
    width: 40px;
    height: 40px;
    font-size: var(--font-size-xl);
  }

  .stat-value {
    font-size: var(--font-size-2xl);
  }
}

@media (max-width: 480px) {
  .stats-grid {
    grid-template-columns: 1fr;
  }

  .stat-value {
    font-size: var(--font-size-3xl);
  }
}
</style>
