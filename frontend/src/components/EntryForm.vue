<script setup lang="ts">
import { ref, watch } from 'vue'
import type { Entry, EntryType } from '../types'
import { createEntry, updateEntry } from '../services/api'

const props = defineProps<{
  entry?: Entry | null
}>()

const emit = defineEmits<{
  saved: []
  cancel: []
}>()

const form = ref({
  date: '',
  type: 'development' as EntryType,
  description: '',
  tags: '',
})

const loading = ref(false)
const error = ref<string | null>(null)

const entryTypes: { value: EntryType; label: string; emoji: string }[] = [
  { value: 'development', label: 'Développement', emoji: '💻' },
  { value: 'satisfaction', label: 'Satisfaction', emoji: '✅' },
  { value: 'insatisfaction', label: 'Insatisfaction', emoji: '⚠️' },
  { value: 'interest', label: 'Point d\'intérêt', emoji: '💡' },
]

// Watch for editing entry
watch(() => props.entry, (entry) => {
  if (entry) {
    form.value = {
      date: entry.date,
      type: entry.type,
      description: entry.description,
      tags: entry.tags,
    }
  } else {
    resetForm()
  }
}, { immediate: true })

/**
 * Reset form to default values
 */
function resetForm() {
  const today = new Date().toISOString().split('T')[0]
  form.value = {
    date: today,
    type: 'development',
    description: '',
    tags: '',
  }
}

/**
 * Submit form
 */
async function handleSubmit() {
  error.value = null

  // Validation
  if (!form.value.description.trim()) {
    error.value = 'La description est requise'
    return
  }

  loading.value = true

  try {
    if (props.entry?.id) {
      // Update existing entry
      console.log('[EntryForm] Updating entry:', props.entry.id)
      await updateEntry(props.entry.id, form.value)
    } else {
      // Create new entry
      console.log('[EntryForm] Creating new entry')
      await createEntry(form.value)
    }

    console.log('[EntryForm] Entry saved successfully, emitting saved event')
    resetForm()
    emit('saved')
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'Une erreur est survenue'
    console.error('Error saving entry:', e)
  } finally {
    loading.value = false
  }
}

/**
 * Cancel editing
 */
function handleCancel() {
  resetForm()
  emit('cancel')
}
</script>

<template>
  <form @submit.prevent="handleSubmit" class="entry-form">
    <div v-if="error" class="form-error">
      {{ error }}
    </div>

    <div class="form-row">
      <div class="form-group">
        <label for="date">Date</label>
        <input
          id="date"
          v-model="form.date"
          type="date"
          required
          :max="new Date().toISOString().split('T')[0]"
        />
      </div>

      <div class="form-group">
        <label for="type">Type</label>
        <select id="type" v-model="form.type" required>
          <option v-for="type in entryTypes" :key="type.value" :value="type.value">
            {{ type.emoji }} {{ type.label }}
          </option>
        </select>
      </div>
    </div>

    <div class="form-group">
      <label for="description">Description</label>
      <textarea
        id="description"
        v-model="form.description"
        rows="4"
        placeholder="Décrivez votre activité, réussite, difficulté ou observation..."
        required
      ></textarea>
    </div>

    <div class="form-group">
      <label for="tags">
        Tags
        <span class="hint">(séparés par des virgules)</span>
      </label>
      <input
        id="tags"
        v-model="form.tags"
        type="text"
        placeholder="php, vue.js, projet-x, bug-fix..."
      />
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary" :disabled="loading">
        {{ loading ? 'Enregistrement...' : (entry ? 'Modifier' : 'Ajouter') }}
      </button>
      <button
        v-if="entry"
        type="button"
        class="btn btn-secondary"
        @click="handleCancel"
        :disabled="loading"
      >
        Annuler
      </button>
    </div>
  </form>
</template>

<style scoped>
.entry-form {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-lg);
}

.form-error {
  background: linear-gradient(135deg, rgba(255, 179, 217, 0.2) 0%, rgba(255, 205, 178, 0.2) 100%);
  color: var(--text-primary);
  padding: var(--spacing-md);
  border-radius: var(--radius-sm);
  font-size: var(--font-size-sm);
  font-weight: var(--font-weight-medium);
  border: 1px solid var(--color-rose);
  backdrop-filter: var(--glass-blur);
  box-shadow: var(--shadow-glow-rose);
}

.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: var(--spacing-lg);
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-sm);
}

.form-group label {
  font-weight: var(--font-weight-semibold);
  color: var(--text-primary);
  font-size: var(--font-size-sm);
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.hint {
  font-weight: var(--font-weight-normal);
  color: var(--text-tertiary);
  font-size: var(--font-size-xs);
  text-transform: none;
  letter-spacing: normal;
}

.form-group input,
.form-group select,
.form-group textarea {
  padding: var(--spacing-md);
  border: 2px solid var(--border-light);
  border-radius: var(--radius-sm);
  font-size: var(--font-size-base);
  font-family: var(--font-primary);
  background: rgba(255, 255, 255, 0.5);
  color: var(--text-primary);
  font-weight: var(--font-weight-medium);
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
  outline: none;
  border-color: var(--color-lavender);
  box-shadow: var(--shadow-glow-lavender);
  background: rgba(255, 255, 255, 0.8);
}

.form-group select {
  cursor: pointer;
  appearance: none;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23B4A7FF' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
  background-repeat: no-repeat;
  background-position: right var(--spacing-md) center;
  padding-right: calc(var(--spacing-md) * 3);
}

.form-group textarea {
  resize: vertical;
  min-height: 120px;
  line-height: var(--line-height-relaxed);
}

.form-actions {
  display: flex;
  gap: var(--spacing-md);
  margin-top: var(--spacing-sm);
}

.btn {
  padding: var(--spacing-md) var(--spacing-xl);
  border: none;
  border-radius: var(--radius-sm);
  font-size: var(--font-size-base);
  font-weight: var(--font-weight-semibold);
  cursor: pointer;
  font-family: var(--font-primary);
  text-transform: uppercase;
  letter-spacing: 0.5px;
  position: relative;
  overflow: hidden;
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

.btn-secondary {
  background: rgba(199, 206, 234, 0.3);
  color: var(--text-primary);
  backdrop-filter: var(--glass-blur);
  border: 2px solid var(--border-medium);
}

.btn-secondary:hover:not(:disabled) {
  background: rgba(199, 206, 234, 0.5);
}

@media (max-width: 768px) {
  .form-row {
    grid-template-columns: 1fr;
  }

  .form-actions {
    flex-direction: column;
  }
}
</style>
