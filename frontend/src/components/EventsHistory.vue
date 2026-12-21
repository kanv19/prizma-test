<script setup lang="ts">
import { computed } from 'vue'
import type { Order } from '../api/types'
import { formatDateTime, isFutureDate } from '../utils/format'

const props = defineProps<{ order: Order }>()

/** Свежие события сверху. */
const events = computed(() => [...props.order.events].reverse())
</script>

<template>
  <ol class="history">
    <li v-for="(event, index) in events" :key="`${event.type}-${event.occurredAt}`" :class="{ latest: index === 0 }">
      <time class="small faint" :datetime="event.occurredAt">{{ formatDateTime(event.occurredAt) }}</time>
      <span v-if="isFutureDate(event.occurredAt)" class="small faint"> · расчётная дата</span>
      <p class="history__title">{{ event.title }}</p>
      <p v-if="event.description" class="small muted">{{ event.description }}</p>
    </li>
  </ol>
</template>

<style scoped>
.history {
  list-style: none;
  margin: 0;
  padding: 0 0 0 16px;
  border-left: 2px solid var(--border);
  display: grid;
  gap: 14px;
}

.history li {
  position: relative;
}

.history li::before {
  content: '';
  position: absolute;
  left: -22px;
  top: 6px;
  width: 10px;
  height: 10px;
  border-radius: 50%;
  background: var(--border-strong);
  border: 2px solid var(--surface);
}

.history li.latest::before {
  background: var(--accent);
}

.history__title {
  font-weight: 600;
  font-size: 0.9375rem;
}
</style>
