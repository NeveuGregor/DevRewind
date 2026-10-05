<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue'
import type { EntryFilters, EntryType, TagCount } from '../types'
import { exportEntriesCsv, getTagCounts } from '../services/api'

const emit = defineEmits<{
  filtersChanged: [filters: EntryFilters]
}>()

const exporting = ref(false)

const filters = ref<EntryFilters>({
  type: undefined,
  dateFrom: '',
  dateTo: '',
  tags: '',
  tagExact: undefined,
  search: '',
})

const TOP_TAGS_COUNT = 10
const tagCounts = ref<TagCount[]>([])

onMounted(async () => {
  try {
    tagCounts.value = await getTagCounts()
  } catch (e) {
    console.error('Error loading tag counts:', e)
  }
})

// Grille de compétence : tags EXP-<S|F|E>-..., déjà triés par usage par le backend
const gridTagGroups = computed(() => {
  const groups: Record<'S' | 'F' | 'E', TagCount[]> = { S: [], F: [], E: [] }
  for (const tc of tagCounts.value) {
    const match = tc.tag.match(/^EXP-([SFE])-/)
    if (match) {
      groups[match[1] as 'S' | 'F' | 'E'].push(tc)
    }
  }
  return groups
})

const gridGroupLabels: Record<'S' | 'F' | 'E', string> = {
  S: 'Savoirs',
  F: 'Savoir-faire',
  E: 'Savoir-être',
}

// Only groups that actually have at least one tag in use — avoids rendering empty sections
const nonEmptyGridGroups = computed(() =>
  (['S', 'F', 'E'] as const).filter(g => gridTagGroups.value[g].length > 0)
)

// Tags libres les plus utilisés (hors grille de compétence et marqueurs de workflow)
const topTags = computed(() =>
  tagCounts.value
    .filter(tc => !tc.tag.startsWith('EXP-') && tc.tag !== 'A-VERIFIER')
    .slice(0, TOP_TAGS_COUNT)
)

/**
 * Toggle a quick-filter tag chip (click again to clear)
 */
function toggleTagExact(tag: string) {
  filters.value.tagExact = filters.value.tagExact === tag ? undefined : tag
}

const entryTypes: { value: EntryType; label: string; emoji: string }[] = [
  { value: 'development', label: 'Développement', emoji: '💻' },
  { value: 'satisfaction', label: 'Satisfaction', emoji: '✅' },
  { value: 'insatisfaction', label: 'Insatisfaction', emoji: '⚠️' },
  { value: 'interest', label: 'Point d\'intérêt', emoji: '💡' },
]

// Watch for filter changes and emit
watch(filters, (newFilters) => {
  emit('filtersChanged', { ...newFilters })
}, { deep: true })

/**
 * Reset all filters
 */
function resetFilters() {
  filters.value = {
    type: undefined,
    dateFrom: '',
    dateTo: '',
    tags: '',
    tagExact: undefined,
    search: '',
  }
}

/**
 * Set quick date range filters
 */
function setQuickDateRange(range: 'week' | 'month' | 'quarter' | 'year') {
  const today = new Date()
  const dateTo = today.toISOString().split('T')[0]
  let dateFrom = new Date(today)

  switch (range) {
    case 'week':
      dateFrom.setDate(today.getDate() - 7)
      break
    case 'month':
      dateFrom.setMonth(today.getMonth() - 1)
      break
    case 'quarter':
      dateFrom.setMonth(today.getMonth() - 3)
      break
    case 'year':
      dateFrom.setFullYear(today.getFullYear() - 1)
      break
  }

  filters.value.dateFrom = dateFrom.toISOString().split('T')[0]
  filters.value.dateTo = dateTo
}

const canExport = computed(() => !!filters.value.dateFrom && !!filters.value.dateTo)

const exportTooltip = computed(() =>
  canExport.value
    ? 'Exporter les entrées filtrées au format CSV'
    : 'Sélectionne une période (du / au) pour exporter'
)

/**
 * Trigger CSV download for current filters
 */
async function handleExport() {
  if (!canExport.value || exporting.value) return
  exporting.value = true
  try {
    await exportEntriesCsv(filters.value)
  } catch (e) {
    console.error('Export CSV failed:', e)
    alert('Échec de l\'export : ' + (e instanceof Error ? e.message : 'erreur inconnue'))
  } finally {
    exporting.value = false
  }
}
</script>

<template>
  <div class="entry-filters">
    <div class="filters-grid">
      <!-- Search -->
      <div class="filter-group">
        <label for="search">Recherche</label>
        <input
          id="search"
          v-model="filters.search"
          type="text"
          placeholder="Rechercher dans les descriptions..."
        />
      </div>

      <!-- Type filter -->
      <div class="filter-group">
        <label for="type">Type</label>
        <select id="type" v-model="filters.type">
          <option :value="undefined">Tous les types</option>
          <option v-for="type in entryTypes" :key="type.value" :value="type.value">
            {{ type.emoji }} {{ type.label }}
          </option>
        </select>
      </div>

      <!-- Tags filter -->
      <div class="filter-group">
        <label for="tags">Tags</label>
        <input
          id="tags"
          v-model="filters.tags"
          type="text"
          placeholder="Filtrer par tag..."
        />
      </div>

      <!-- Date range -->
      <div class="filter-group date-range-group">
        <label>Période</label>
        <div class="date-range">
          <div class="date-input">
            <label for="dateFrom" class="date-label">Du</label>
            <input
              id="dateFrom"
              v-model="filters.dateFrom"
              type="date"
              :max="filters.dateTo || new Date().toISOString().split('T')[0]"
            />
          </div>
          <div class="date-input">
            <label for="dateTo" class="date-label">Au</label>
            <input
              id="dateTo"
              v-model="filters.dateTo"
              type="date"
              :min="filters.dateFrom"
              :max="new Date().toISOString().split('T')[0]"
            />
          </div>
        </div>
      </div>
    </div>

    <!-- Quick tag filters -->
    <div v-if="topTags.length > 0" class="tag-quick-filters">
      <span class="quick-label">Tags fréquents :</span>
      <div class="tag-chips">
        <button
          v-for="tc in topTags"
          :key="tc.tag"
          class="tag-chip"
          :class="{ active: filters.tagExact === tc.tag }"
          @click="toggleTagExact(tc.tag)"
        >
          {{ tc.tag }} <span class="tag-chip-count">{{ tc.count }}</span>
        </button>
      </div>
    </div>

    <div
      v-for="group in nonEmptyGridGroups"
      :key="group"
      class="tag-quick-filters"
    >
      <span class="quick-label">Grille — {{ gridGroupLabels[group] }} :</span>
      <div class="tag-chips">
        <button
          v-for="tc in gridTagGroups[group]"
          :key="tc.tag"
          class="tag-chip tag-chip-grid"
          :class="{ active: filters.tagExact === tc.tag }"
          @click="toggleTagExact(tc.tag)"
          :title="tc.tag"
        >
          {{ tc.tag.replace('EXP-' + group + '-', '') }} <span class="tag-chip-count">{{ tc.count }}</span>
        </button>
      </div>
    </div>

    <!-- Quick date ranges -->
    <div class="quick-filters">
      <span class="quick-label">Période rapide :</span>
      <button @click="setQuickDateRange('week')" class="btn-quick">7 jours</button>
      <button @click="setQuickDateRange('month')" class="btn-quick">1 mois</button>
      <button @click="setQuickDateRange('quarter')" class="btn-quick">3 mois</button>
      <button @click="setQuickDateRange('year')" class="btn-quick">1 an</button>
      <button
        @click="handleExport"
        class="btn-export"
        :disabled="!canExport || exporting"
        :title="exportTooltip"
      >
        {{ exporting ? 'Export…' : 'Exporter CSV' }}
      </button>
      <button @click="resetFilters" class="btn-reset">Réinitialiser</button>
    </div>
  </div>
</template>

<style scoped>
.entry-filters {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
}

.filters-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: var(--spacing-md);
}

.filter-group {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-xs);
}

.filter-group label {
  font-weight: var(--font-weight-semibold);
  font-size: var(--font-size-xs);
  color: var(--text-primary);
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.filter-group input,
.filter-group select {
  padding: var(--spacing-sm) var(--spacing-md);
  border: 2px solid var(--border-light);
  border-radius: var(--radius-sm);
  font-size: var(--font-size-sm);
  font-family: var(--font-primary);
  background: rgba(255, 255, 255, 0.5);
  color: var(--text-primary);
  font-weight: var(--font-weight-medium);
}

.filter-group input:focus,
.filter-group select:focus {
  outline: none;
  border-color: var(--color-lavender);
  box-shadow: var(--shadow-glow-lavender);
  background: rgba(255, 255, 255, 0.8);
}

.filter-group select {
  cursor: pointer;
  appearance: none;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23B4A7FF' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
  background-repeat: no-repeat;
  background-position: right var(--spacing-md) center;
  padding-right: calc(var(--spacing-md) * 3);
}

/* Date range specific styles */
.date-range-group {
  grid-column: span 3;
}

.date-range {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: var(--spacing-md);
  max-width: 600px;
}

.date-input {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-xs);
}

.date-label {
  font-size: var(--font-size-xs);
  font-weight: var(--font-weight-medium);
  color: var(--text-tertiary);
  text-transform: none;
  letter-spacing: normal;
}

.tag-quick-filters {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-sm);
  align-items: center;
  padding-top: var(--spacing-sm);
  margin-top: var(--spacing-xs);
  border-top: 1px solid var(--border-light);
}

.tag-chips {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-xs);
}

.tag-chip {
  display: inline-flex;
  align-items: center;
  gap: var(--spacing-xs);
  padding: var(--spacing-xs) var(--spacing-md);
  border: 2px solid var(--border-light);
  border-radius: var(--radius-full);
  background: rgba(180, 167, 255, 0.15);
  backdrop-filter: var(--glass-blur);
  color: var(--text-primary);
  font-size: var(--font-size-xs);
  font-weight: var(--font-weight-medium);
  cursor: pointer;
}

.tag-chip:hover {
  background: rgba(180, 167, 255, 0.3);
  box-shadow: var(--shadow-soft);
}

.tag-chip.active {
  background: var(--gradient-dream);
  color: white;
  border-color: transparent;
  box-shadow: var(--shadow-glow-lavender);
}

.tag-chip-grid {
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.tag-chip-count {
  opacity: 0.7;
  font-size: var(--font-size-xs);
}

.quick-filters {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-sm);
  align-items: center;
  padding-top: var(--spacing-sm);
  margin-top: var(--spacing-xs);
  border-top: 1px solid var(--border-light);
}

.quick-label {
  font-size: var(--font-size-xs);
  color: var(--text-secondary);
  font-weight: var(--font-weight-semibold);
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.btn-quick,
.btn-export,
.btn-reset {
  padding: var(--spacing-xs) var(--spacing-md);
  border: 2px solid var(--border-light);
  border-radius: var(--radius-sm);
  background: rgba(199, 206, 234, 0.2);
  backdrop-filter: var(--glass-blur);
  color: var(--text-primary);
  font-size: var(--font-size-xs);
  font-weight: var(--font-weight-semibold);
  cursor: pointer;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.btn-quick:hover {
  background: rgba(199, 206, 234, 0.4);
  border-color: var(--color-lavender);
  box-shadow: var(--shadow-soft);
}

.btn-export {
  margin-left: auto;
  border-color: var(--color-mint);
  background: rgba(181, 234, 215, 0.25);
  color: var(--text-primary);
}

.btn-export:hover:not(:disabled) {
  background: rgba(181, 234, 215, 0.5);
  box-shadow: var(--shadow-glow-mint);
}

.btn-export:disabled {
  opacity: 0.45;
  cursor: not-allowed;
  filter: grayscale(40%);
}

.btn-reset {
  border-color: var(--color-rose);
  background: rgba(255, 179, 217, 0.2);
  color: var(--text-primary);
}

.btn-reset:hover {
  background: rgba(255, 179, 217, 0.4);
  box-shadow: var(--shadow-glow-rose);
}

@media (max-width: 1024px) {
  .filters-grid {
    grid-template-columns: repeat(2, 1fr);
  }

  .date-range-group {
    grid-column: span 2;
  }
}

@media (max-width: 768px) {
  .filters-grid {
    grid-template-columns: 1fr;
  }

  .date-range-group {
    grid-column: span 1;
  }

  .quick-filters {
    justify-content: center;
  }

  .quick-label {
    width: 100%;
    text-align: center;
  }

  .btn-export,
  .btn-reset {
    margin-left: 0;
    width: 100%;
  }
}

@media (max-width: 480px) {
  .date-range {
    grid-template-columns: 1fr;
  }
}
</style>
