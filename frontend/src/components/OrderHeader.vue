<script setup lang="ts">
import type { Order } from '../api/types'
import { formatDate } from '../utils/format'

defineProps<{ order: Order }>()
const emit = defineEmits<{ 'show-details': [] }>()
</script>

<template>
  <header class="head">
    <p class="head__eyebrow">Заявка от {{ formatDate(order.receivedAt) }}</p>
    <h1 class="head__title">Заявка № {{ order.number }}</h1>
    <div class="head__row">
      <a
        href="#order-timeline"
        class="badge head__status"
        :class="{
          'badge--success': order.processing.status === 'completed',
          'badge--neutral': order.processing.status === 'received',
          'badge--info': order.processing.status !== 'completed' && order.processing.status !== 'received',
        }"
        title="Этапы обработки заявки"
      >
        <span class="visually-hidden">Статус:</span>
        {{ order.processing.title }}
      </a>
      <span
        v-if="order.payment.status !== 'not_invoiced'"
        class="badge head__payment"
        :class="order.payment.status === 'paid' ? 'badge--success' : 'badge--warning'"
        :title="order.payment.description"
      >
        <span class="visually-hidden">Оплата:</span>
        {{ order.payment.title }}
      </span>
    </div>
    <p class="head__payer">
      <span class="muted">Плательщик:</span>
      <a class="head__payer-link" href="#details" title="Реквизиты плательщика" @click="emit('show-details')">
        {{ order.payer.name }}
      </a>
    </p>
  </header>
</template>

<style scoped>
.head__eyebrow {
  color: var(--text-muted);
  font-size: 0.875rem;
}

.head__title {
  font-size: clamp(1.5rem, 1.2rem + 1.4vw, 2rem);
  font-weight: 700;
  letter-spacing: -0.01em;
  line-height: 1.2;
}

.head__row {
  margin-top: 8px;
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 8px;
}

.head__payment,
.head__status {
  font-size: 0.875rem;
  padding: 6px 14px;
  border: 1px solid transparent;
}

.head__status {
  font-weight: 600;
  text-decoration: none;
  transition: border-color 0.15s;
}

.head__status:hover {
  border-color: currentColor;
}

.head__payer {
  margin-top: 10px;
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  gap: 2px 6px;
  font-size: 0.875rem;
}

.head__payer-link {
  color: var(--accent);
  font-weight: 600;
  text-decoration: none;
}

.head__payer-link:hover {
  text-decoration: underline;
}
</style>
