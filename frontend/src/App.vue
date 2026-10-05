<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import SynthwaveBackground from './components/SynthwaveBackground.vue'
import DevRewindLogo from './components/DevRewindLogo.vue'
import EntryForm from './components/EntryForm.vue'
import EntryList from './components/EntryList.vue'
import EntryFilters from './components/EntryFilters.vue'
import Pagination from './components/Pagination.vue'
import Statistics from './components/Statistics.vue'
import Modal from './components/Modal.vue'
import type { Entry, EntryFilters as EntryFiltersType } from './types'
import { getEntriesPage, deleteEntry } from './services/api'

const PAGE_SIZE = 25

const entries = ref<Entry[]>([])
const filters = ref<EntryFiltersType>({})
const loading = ref(false)
const error = ref<string | null>(null)
const editingEntry = ref<Entry | null>(null)
const statsKey = ref(0)
const isEntryModalOpen = ref(false)
const isFiltersCollapsed = ref(true)
const currentPage = ref(1)
const total = ref(0)
const totalPages = computed(() => Math.max(1, Math.ceil(total.value / PAGE_SIZE)))

// Load entries on mount
onMounted(() => {
  loadEntries()
})

/**
 * Load the current page of entries from API
 */
async function loadEntries() {
  console.log('[App] Loading entries with filters:', filters.value, 'page:', currentPage.value)
  loading.value = true
  error.value = null

  try {
    const offset = (currentPage.value - 1) * PAGE_SIZE
    const data = await getEntriesPage(filters.value, PAGE_SIZE, offset)
    console.log('[App] Loaded entries:', data.entries.length, '/', data.total)
    entries.value = data.entries
    total.value = data.total

    // Page became out of range (e.g. last item of the last page was deleted) — clamp and refetch.
    if (currentPage.value > totalPages.value) {
      currentPage.value = totalPages.value
      await loadEntries()
    }
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'Failed to load entries'
    console.error('Error loading entries:', e)
  } finally {
    loading.value = false
  }
}

/**
 * Handle pagination change
 */
function handlePageChange(page: number) {
  currentPage.value = page
  loadEntries()
}

/**
 * Handle entry created/updated
 */
function handleEntrySaved() {
  console.log('[App] Entry saved, reloading entries...')
  editingEntry.value = null
  isEntryModalOpen.value = false
  statsKey.value++ // Force statistics reload
  loadEntries()
}

/**
 * Handle filters changed
 */
function handleFiltersChanged(newFilters: EntryFiltersType) {
  filters.value = newFilters
  currentPage.value = 1
  loadEntries()
}

/**
 * Handle edit entry
 */
function handleEditEntry(entry: Entry) {
  editingEntry.value = entry
  isEntryModalOpen.value = true
}

/**
 * Handle delete entry
 */
async function handleDeleteEntry(id: number) {
  if (!confirm('Êtes-vous sûr de vouloir supprimer cette entrée ?')) {
    return
  }

  try {
    await deleteEntry(id)
    statsKey.value++ // Force statistics reload
    loadEntries()
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'Failed to delete entry'
    console.error('Error deleting entry:', e)
  }
}

/**
 * Open the entry form modal
 */
function openEntryModal() {
  editingEntry.value = null
  isEntryModalOpen.value = true
}

/**
 * Close the entry form modal
 */
function closeEntryModal() {
  isEntryModalOpen.value = false
  editingEntry.value = null
}

/**
 * Toggle filters visibility
 */
function toggleFilters() {
  isFiltersCollapsed.value = !isFiltersCollapsed.value
}
</script>

<template>
  <div class="app">
    <!-- Synthwave Background -->
    <SynthwaveBackground />

    <header class="app-header glass">
      <div class="container">
        <DevRewindLogo />
      </div>
    </header>

    <main class="container">
      <!-- Error message -->
      <div v-if="error" class="error-message">
        {{ error }}
        <button @click="error = null" class="close-btn">×</button>
      </div>

      <!-- Statistics -->
      <Statistics :key="statsKey" />

      <!-- Filters -->
      <section class="card">
        <div class="card-header" @click="toggleFilters">
          <h2>
            <span class="collapse-toggle">
              <span class="toggle-icon">{{ isFiltersCollapsed ? '▶' : '▼' }}</span>
              Filtres
            </span>
          </h2>
        </div>
        <div v-show="!isFiltersCollapsed" class="card-content">
          <EntryFilters @filters-changed="handleFiltersChanged" />
        </div>
      </section>

      <!-- Entries list -->
      <section class="card">
        <div class="card-header">
          <h2>
            <span class="entries-title">
              Mes entrées
              <span class="count" v-if="total > 0">({{ total }})</span>
            </span>
          </h2>
          <button @click="openEntryModal" class="btn btn-primary btn-add-entry">
            <span class="btn-icon">+</span>
            Ajouter
          </button>
        </div>
        <div class="card-content">
          <div v-if="loading" class="loading">
            Chargement...
          </div>

          <EntryList
            v-show="!loading"
            :entries="entries"
            @edit="handleEditEntry"
            @delete="handleDeleteEntry"
          />

          <Pagination
            v-show="!loading"
            :current-page="currentPage"
            :total-pages="totalPages"
            :total="total"
            @update:current-page="handlePageChange"
          />
        </div>
      </section>
    </main>

    <!-- Entry Form Modal -->
    <Modal
      :is-open="isEntryModalOpen"
      :title="editingEntry ? 'Modifier l\'entrée' : 'Nouvelle entrée'"
      @close-modal="closeEntryModal"
    >
      <EntryForm
        :entry="editingEntry"
        @saved="handleEntrySaved"
        @cancel="closeEntryModal"
      />
    </Modal>

    <footer class="app-footer">
      <div class="container">
        <p>&copy; 2025 DevRewind - Gestion d'activité professionnelle</p>
      </div>
    </footer>
  </div>
</template>

<style scoped>
.app {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  position: relative;
}

.app-header {
  position: relative;
  z-index: var(--z-sticky);
  padding: var(--spacing-xl) 0;
  border-bottom: 1px solid var(--border-glass);
  box-shadow: var(--shadow-soft);
  background: var(--bg-card);
  backdrop-filter: var(--glass-blur);
  -webkit-backdrop-filter: var(--glass-blur);
}

.container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 var(--spacing-lg);
  width: 100%;
  position: relative;
  z-index: 1;
}

main.container {
  flex: 1;
  padding: var(--spacing-2xl) var(--spacing-lg);
}

.card {
  background: var(--bg-card);
  backdrop-filter: var(--glass-blur);
  -webkit-backdrop-filter: var(--glass-blur);
  border-radius: var(--radius-md);
  border: 1px solid var(--border-glass);
  box-shadow: var(--shadow-soft);
  margin-bottom: var(--spacing-xl);
}

.card:hover {
  background: var(--bg-card-hover);
  box-shadow: var(--shadow-medium);
}

.card-header {
  padding: var(--spacing-lg);
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.card-content {
  padding: 0 var(--spacing-lg) var(--spacing-lg);
}

.card h2 {
  margin-top: 0;
  margin-bottom: 0;
  color: var(--text-primary);
  font-size: var(--font-size-xl);
  font-family: var(--font-retro);
  display: flex;
  align-items: center;
  gap: var(--spacing-sm);
  background: var(--gradient-pastel);
  -webkit-background-clip: text;
  background-clip: text;
  -webkit-text-fill-color: transparent;
}

.count {
  font-size: var(--font-size-sm);
  color: var(--text-secondary);
  font-weight: var(--font-weight-normal);
}

.error-message {
  background: linear-gradient(135deg, rgba(255, 179, 217, 0.2) 0%, rgba(255, 205, 178, 0.2) 100%);
  color: var(--text-primary);
  padding: var(--spacing-md);
  border-radius: var(--radius-sm);
  margin-bottom: var(--spacing-md);
  display: flex;
  justify-content: space-between;
  align-items: center;
  border: 1px solid var(--color-rose);
  backdrop-filter: var(--glass-blur);
  -webkit-backdrop-filter: var(--glass-blur);
  box-shadow: var(--shadow-glow-rose);
  font-weight: var(--font-weight-medium);
}

.close-btn {
  background: none;
  border: none;
  font-size: var(--font-size-2xl);
  cursor: pointer;
  color: var(--color-rose);
  padding: 0;
  width: 32px;
  height: 32px;
  line-height: 1;
  border-radius: 50%;
  transition: var(--transition-base);
}

.close-btn:hover {
  background: rgba(255, 179, 217, 0.2);
}

.loading {
  text-align: center;
  padding: var(--spacing-2xl);
  color: var(--text-secondary);
  font-size: var(--font-size-lg);
  font-weight: var(--font-weight-medium);
}

.app-footer {
  background: var(--bg-card);
  backdrop-filter: var(--glass-blur);
  -webkit-backdrop-filter: var(--glass-blur);
  border-top: 1px solid var(--border-glass);
  padding: var(--spacing-xl) 0;
  margin-top: auto;
  text-align: center;
  color: var(--text-secondary);
  position: relative;
  z-index: var(--z-sticky);
  box-shadow: 0 -4px 20px rgba(180, 167, 255, 0.1);
}

.app-footer p {
  margin: 0;
  font-size: var(--font-size-sm);
}

.entries-title {
  margin: 0;
  font-size: var(--font-size-xl);
  color: var(--text-primary);
  font-family: var(--font-retro);
  background: var(--gradient-pastel);
  -webkit-background-clip: text;
  background-clip: text;
  -webkit-text-fill-color: transparent;
  display: flex;
  align-items: center;
  gap: var(--spacing-sm);
}

.entries-title .count {
  font-size: var(--font-size-sm);
  color: var(--text-secondary);
  font-weight: var(--font-weight-normal);
}

.btn {
  padding: var(--spacing-xs) var(--spacing-sm);
  border: none;
  border-radius: var(--radius-sm);
  font-size: var(--font-size-sm);
  font-weight: var(--font-weight-semibold);
  cursor: pointer;
  font-family: var(--font-primary);
  text-transform: uppercase;
  letter-spacing: 0.5px;
  position: relative;
  overflow: hidden;
  display: inline-flex;
  align-items: center;
  gap: var(--spacing-xs);
}

.btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
  filter: grayscale(50%);
}

.btn-primary {
  background: var(--gradient-dream);
  color: white;
  box-shadow: var(--shadow-soft);
  border: 2px solid rgba(255, 255, 255, 0.3);
}

.btn-primary:hover:not(:disabled) {
  box-shadow: var(--shadow-glow-lavender);
}

.btn-add-entry {
  min-width: auto;
  padding: var(--spacing-xs) var(--spacing-sm);
}

.btn-icon {
  font-size: var(--font-size-base);
  font-weight: var(--font-weight-bold);
}

.card-content {
  padding: var(--spacing-lg);
}

.collapse-toggle {
  display: flex;
  align-items: center;
  gap: var(--spacing-sm);
  width: 100%;
}

.toggle-icon {
  font-size: var(--font-size-sm);
}

@media (max-width: 768px) {
  .app-header {
    padding: var(--spacing-lg) 0;
  }

  main.container {
    padding: var(--spacing-xl) var(--spacing-md);
  }

  .card {
    padding: 0;
  }

  .card-header {
    padding: var(--spacing-md);
  }
  
  .card-content {
    padding: 0 var(--spacing-md) var(--spacing-md);
  }

  .card h2 {
    font-size: var(--font-size-lg);
    margin-bottom: 0;
  }
  
  .entries-header {
    flex-direction: column;
    align-items: flex-start;
    gap: var(--spacing-md);
    padding: 0 var(--spacing-md);
  }
  
  .btn-add-entry {
    align-self: flex-end;
  }
}

@media (max-width: 480px) {
  .container {
    padding: 0 var(--spacing-sm);
  }

  .card h2 {
    font-size: var(--font-size-base);
  }
  
  .btn {
    padding: var(--spacing-xs) var(--spacing-sm);
    font-size: var(--font-size-xs);
  }
  
  .btn-icon {
    font-size: var(--font-size-sm);
  }
}
</style>
