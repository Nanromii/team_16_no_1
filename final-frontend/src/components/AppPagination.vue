<script setup>
import { computed } from 'vue'
import { paginationItems } from '../utils/pagination.js'
const props = defineProps({ page: Number, totalPages: Number, disabled: Boolean, label: { type: String, default: 'Phân trang' } })
const emit = defineEmits(['change'])
const pages = computed(() => paginationItems(props.page, props.totalPages))
</script>

<template>
  <nav class="pagination" :aria-label="label">
    <span>Trang {{ page }} / {{ totalPages }}</span>
    <div class="pagination-pages">
      <button type="button" aria-label="Trang trước" :disabled="disabled || page <= 1" @click="emit('change', page - 1)">‹</button>
      <template v-for="item in pages" :key="item">
        <button v-if="typeof item === 'number'" type="button" :disabled="disabled" :aria-label="`Trang ${item}`"
          :aria-current="item === page ? 'page' : undefined" @click="emit('change', item)">{{ item }}</button>
        <span v-else class="pagination-gap" aria-hidden="true">…</span>
      </template>
      <button type="button" aria-label="Trang sau" :disabled="disabled || page >= totalPages" @click="emit('change', page + 1)">›</button>
    </div>
  </nav>
</template>

<style scoped>
.pagination { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem; margin-top: 1.25rem; color: #52667b; font: 14px/1.5 system-ui, sans-serif; }
.pagination-pages { display: flex; flex-wrap: wrap; align-items: center; gap: .35rem; }
button { min-width: 38px; min-height: 40px; padding: .4rem .65rem; border: 1px solid #bfd1e3; border-radius: 7px; background: white; color: #1a609f; font: inherit; cursor: pointer; }
button[aria-current] { background: #1a609f; color: white; border-color: #1a609f; font-weight: 700; }
button:disabled { color: #8291a1; background: #f3f6f9; cursor: not-allowed; }
button:focus-visible { outline: 3px solid #2674bf; outline-offset: 2px; }
.pagination-gap { padding: .3rem; }
</style>
