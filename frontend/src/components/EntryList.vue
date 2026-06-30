<script setup lang="ts">
import type { Entry } from '../types'

defineProps<{
  entries: Entry[]
}>()

const emit = defineEmits<{
  edit: [entry: Entry]
  delete: [id: number]
}>()

const typeConfig = {
  development: { label: 'Développement', emoji: '💻', color: 'var(--color-lavender)', gradient: 'var(--gradient-dream)' },
  satisfaction: { label: 'Satisfaction', emoji: '✅', color: 'var(--color-mint)', gradient: 'var(--gradient-ocean)' },
  insatisfaction: { label: 'Insatisfaction', emoji: '⚠️', color: 'var(--color-rose)', gradient: 'var(--gradient-sunset)' },
  interest: { label: 'Point d\'intérêt', emoji: '💡', color: 'var(--color-peach)', gradient: 'var(--gradient-retro)' },
}

/**
 * Format date for display
 */
function formatDate(dateString: string): string {
  const date = new Date(dateString)
  return date.toLocaleDateString('fr-FR', {
    day: '2-digit',
    month: 'long',
    year: 'numeric',
  })
}

/**
 * Get tags as array
 */
function getTags(tagsString: string): string[] {
  return tagsString
    .split(',')
    .map(tag => tag.trim())
    .filter(tag => tag.length > 0)
}
</script>

<template>
  <div class="entry-list">
    <div v-if="entries.length === 0" class="empty-state">
      <p>Aucune entrée trouvée</p>
      <p class="hint">Ajoutez votre première activité ci-dessus</p>
    </div>

    <div v-else class="entries">
      <article
        v-for="entry in entries"
        :key="entry.id"
        class="entry-item"
        :data-type="entry.type"
      >
        <div class="entry-header">
          <div class="entry-meta">
            <span
              class="entry-type"
              :style="{ background: typeConfig[entry.type].gradient }"
            >
              {{ typeConfig[entry.type].emoji }} {{ typeConfig[entry.type].label }}
            </span>
            <span class="entry-date">{{ formatDate(entry.date) }}</span>
          </div>

          <div class="entry-actions">
            <button
              @click="emit('edit', entry)"
              class="btn-icon"
              title="Modifier"
              aria-label="Modifier l'entrée"
            >
              ✏️
            </button>
            <button
              @click="emit('delete', entry.id!)"
              class="btn-icon btn-delete"
              title="Supprimer"
              aria-label="Supprimer l'entrée"
            >
              🗑️
            </button>
          </div>
        </div>

        <div class="entry-content">
          <p class="entry-description">{{ entry.description }}</p>

          <div v-if="getTags(entry.tags).length > 0" class="entry-tags">
            <span
              v-for="tag in getTags(entry.tags)"
              :key="tag"
              class="tag"
            >
              #{{ tag }}
            </span>
          </div>
        </div>
      </article>
    </div>
  </div>
</template>

<style scoped>
.entry-list {
  width: 100%;
}

.empty-state {
  text-align: center;
  padding: var(--spacing-3xl) var(--spacing-lg);
  color: var(--text-secondary);
}

.empty-state p {
  margin: var(--spacing-sm) 0;
  font-size: var(--font-size-lg);
  font-weight: var(--font-weight-medium);
}

.empty-state .hint {
  font-size: var(--font-size-base);
  color: var(--text-tertiary);
}

.entries {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-lg);
}

.entry-item {
  background: var(--bg-card);
  backdrop-filter: var(--glass-backdrop);
  -webkit-backdrop-filter: var(--glass-backdrop);
  border-left: 4px solid var(--border-medium);
  border: 1px solid var(--border-glass);
  border-left: 4px solid;
  border-radius: var(--radius-md);
  padding: var(--spacing-xl);
  position: relative;
  overflow: hidden;
}

.entry-item::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 4px;
  height: 100%;
  background: linear-gradient(180deg, currentColor 0%, transparent 100%);
  opacity: 0.5;
}

.entry-item:hover {
  box-shadow: var(--shadow-medium);
  background: var(--bg-card-hover);
}

.entry-item[data-type="development"] {
  border-left-color: var(--color-lavender);
}

.entry-item[data-type="satisfaction"] {
  border-left-color: var(--color-mint);
}

.entry-item[data-type="insatisfaction"] {
  border-left-color: var(--color-rose);
}

.entry-item[data-type="interest"] {
  border-left-color: var(--color-peach);
}

.entry-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: var(--spacing-md);
  flex-wrap: wrap;
  gap: var(--spacing-sm);
}

.entry-meta {
  display: flex;
  align-items: center;
  gap: var(--spacing-md);
  flex-wrap: wrap;
}

.entry-type {
  display: inline-flex;
  align-items: center;
  gap: var(--spacing-xs);
  padding: var(--spacing-xs) var(--spacing-md);
  border-radius: var(--radius-full);
  color: white;
  font-size: var(--font-size-sm);
  font-weight: var(--font-weight-semibold);
  box-shadow: var(--shadow-soft);
  border: 2px solid rgba(255, 255, 255, 0.3);
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.entry-date {
  color: var(--text-secondary);
  font-size: var(--font-size-sm);
  font-weight: var(--font-weight-medium);
}

.entry-actions {
  display: flex;
  gap: var(--spacing-xs);
}

.btn-icon {
  background: rgba(199, 206, 234, 0.2);
  border: 1px solid var(--border-light);
  font-size: var(--font-size-xl);
  cursor: pointer;
  padding: var(--spacing-sm);
  border-radius: var(--radius-sm);
  width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.btn-icon:hover {
  background: rgba(199, 206, 234, 0.4);
  box-shadow: var(--shadow-soft);
}

.btn-delete:hover {
  background: rgba(255, 179, 217, 0.3);
  border-color: var(--color-rose);
  box-shadow: var(--shadow-glow-rose);
}

.entry-content {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
}

.entry-description {
  color: var(--text-primary);
  line-height: var(--line-height-relaxed);
  margin: 0;
  white-space: pre-wrap;
  font-size: var(--font-size-base);
}

.entry-tags {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-sm);
}

.tag {
  display: inline-flex;
  align-items: center;
  padding: var(--spacing-xs) var(--spacing-md);
  background: rgba(180, 167, 255, 0.15);
  backdrop-filter: var(--glass-blur);
  border: 1px solid var(--border-light);
  border-radius: var(--radius-full);
  font-size: var(--font-size-sm);
  color: var(--text-primary);
  font-weight: var(--font-weight-medium);
}

.tag:hover {
  background: rgba(180, 167, 255, 0.25);
  box-shadow: var(--shadow-soft);
}

@media (max-width: 768px) {
  .entry-item {
    padding: var(--spacing-lg);
  }

  .entry-header {
    flex-direction: column;
    align-items: flex-start;
  }

  .entry-actions {
    align-self: flex-end;
  }
}
</style>
