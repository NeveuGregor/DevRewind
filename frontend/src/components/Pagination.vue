<script setup lang="ts">
defineProps<{
  currentPage: number
  totalPages: number
  total: number
}>()

const emit = defineEmits<{
  'update:currentPage': [page: number]
}>()

function goTo(page: number) {
  emit('update:currentPage', page)
}
</script>

<template>
  <div class="pagination" v-if="totalPages > 1">
    <button
      class="btn-page"
      :disabled="currentPage <= 1"
      @click="goTo(currentPage - 1)"
    >
      ◀ Précédent
    </button>

    <span class="page-info">
      Page {{ currentPage }} / {{ totalPages }}
      <span class="page-total">({{ total }} entrées)</span>
    </span>

    <button
      class="btn-page"
      :disabled="currentPage >= totalPages"
      @click="goTo(currentPage + 1)"
    >
      Suivant ▶
    </button>
  </div>
</template>

<style scoped>
.pagination {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: var(--spacing-md);
  padding-top: var(--spacing-lg);
  margin-top: var(--spacing-lg);
  border-top: 1px solid var(--border-light);
}

.btn-page {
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

.btn-page:hover:not(:disabled) {
  background: rgba(199, 206, 234, 0.4);
  border-color: var(--color-lavender);
  box-shadow: var(--shadow-soft);
}

.btn-page:disabled {
  opacity: 0.45;
  cursor: not-allowed;
  filter: grayscale(40%);
}

.page-info {
  font-size: var(--font-size-sm);
  font-weight: var(--font-weight-medium);
  color: var(--text-primary);
  text-align: center;
}

.page-total {
  color: var(--text-secondary);
  font-weight: var(--font-weight-normal);
}

@media (max-width: 480px) {
  .pagination {
    flex-wrap: wrap;
  }
}
</style>
