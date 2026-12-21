<script setup lang="ts">
import type { Order } from '../api/types'
import { formatDate, formatMoney, pluralize } from '../utils/format'

defineProps<{ order: Order }>()
</script>

<template>
  <section class="card summary" aria-labelledby="summary-title">
    <h2 id="summary-title" class="card__title">Сумма и счёт</h2>

    <template v-if="order.summary.matchedItems > 0">
      <p class="summary__label muted small">
        {{ order.summary.isFinal ? 'Итоговая сумма' : 'Предварительная сумма' }}
      </p>
      <p class="summary__amount">{{ formatMoney(order.summary.pricedTotalKopecks) }}</p>
      <p class="small muted">
        за {{ order.summary.matchedItems }} {{ pluralize(order.summary.matchedItems, ['позицию', 'позиции', 'позиций']) }}
        из {{ order.summary.totalItems }}
      </p>

      <div v-if="!order.summary.isFinal" class="summary__notice">
        <strong>Сумма может вырасти.</strong>
        Ещё не оценено: {{ order.summary.openItems }} {{ pluralize(order.summary.openItems, ['позиция', 'позиции', 'позиций']) }}.
        Когда менеджер подберёт товар, его стоимость добавится отдельным счётом — уже выставленный счёт не изменится.
      </div>
      <p v-else-if="order.summary.excludedItems" class="small muted summary__final">
        Сумма окончательная. Исключённые позиции в неё не входят.
      </p>
    </template>
    <p v-else class="muted">Сумма появится, когда менеджер подберёт товары и подтвердит цены у поставщиков.</p>

    <div v-if="order.payment.status !== 'not_invoiced'" class="summary__payment">
      <div class="summary__row">
        <span class="muted">Оплата</span>
        <span
          class="badge"
          :class="{
            'badge--success': order.payment.status === 'paid',
            'badge--warning': order.payment.status === 'unpaid',
          }"
        >{{ order.payment.title }}</span>
      </div>
      <p class="small muted">{{ order.payment.description }}</p>
    </div>

    <div v-if="order.invoice" class="invoice">
      <div class="invoice__icon" aria-hidden="true">PDF</div>
      <div class="invoice__info">
        <p class="invoice__name">Счёт {{ order.invoice.number }}</p>
        <p class="small muted">
          от {{ formatDate(order.invoice.issuedAt) }} · {{ formatMoney(order.invoice.totalKopecks) }}
        </p>
      </div>
      <a class="btn btn--secondary invoice__btn" :href="order.invoice.downloadUrl" download>Скачать</a>
    </div>
  </section>
</template>

<style scoped>
.summary__amount {
  font-size: 2rem;
  font-weight: 750;
  letter-spacing: -0.01em;
  line-height: 1.2;
}

.summary__notice {
  margin-top: 14px;
  padding: 12px 14px;
  border-radius: var(--radius-sm);
  background: var(--info-soft);
  color: var(--info);
  font-size: 0.875rem;
}

.summary__final {
  margin-top: 10px;
}

.summary__payment {
  margin-top: 18px;
  padding-top: 16px;
  border-top: 1px solid var(--border);
}

.summary__row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 4px;
}

.invoice {
  margin-top: 16px;
  display: grid;
  grid-template-columns: 44px minmax(0, 1fr);
  gap: 4px 12px;
  padding: 14px;
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  background: var(--surface-muted);
}

.invoice__icon {
  width: 44px;
  height: 52px;
  border-radius: 6px;
  background: #d6453d;
  color: #fff;
  font-size: 0.75rem;
  font-weight: 700;
  display: grid;
  place-items: center;
}

.invoice__name {
  font-weight: 650;
}

.invoice__btn {
  grid-column: 1 / -1;
  margin-top: 10px;
}
</style>
