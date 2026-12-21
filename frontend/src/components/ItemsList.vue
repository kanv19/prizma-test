<script setup lang="ts">
import type { Order } from '../api/types'
import { formatMoney, pluralize } from '../utils/format'
import ItemRow from './ItemRow.vue'

defineProps<{ order: Order }>()
</script>

<template>
  <section class="card" aria-labelledby="items-title">
    <div class="items__head">
      <h2 id="items-title" class="card__title">Товары по заявке</h2>
      <p class="small muted">
        {{ order.summary.totalItems }} {{ pluralize(order.summary.totalItems, ['позиция', 'позиции', 'позиций']) }} ·
        подобрано {{ order.summary.matchedItems }}
        <template v-if="order.summary.openItems">· в работе {{ order.summary.openItems }}</template>
        <template v-if="order.summary.excludedItems">· исключено {{ order.summary.excludedItems }}</template>
      </p>
    </div>

    <div class="items__columns" aria-hidden="true">
      <span>№</span>
      <span>Ваша позиция → предложение поставщика</span>
      <span>Кол-во</span>
      <span>Цена</span>
      <span>Сумма</span>
    </div>

    <ol class="items__list">
      <ItemRow v-for="item in order.items" :key="item.position" :item="item" />
    </ol>

    <div v-if="order.summary.matchedItems > 0" class="items__total">
      <span>
        {{ order.summary.isFinal ? 'Итого' : 'Итого по подобранным позициям' }}
        <span class="faint">({{ order.summary.matchedItems }} из {{ order.summary.totalItems }})</span>
      </span>
      <strong>{{ formatMoney(order.summary.pricedTotalKopecks) }}</strong>
    </div>
    <!-- Пока ничего не подобрано, «0 ₽» читалось бы как бесплатный заказ: суммы нет вовсе -->
    <p v-else class="items__total items__total--empty muted">
      Итог появится, когда менеджер подберёт товары и подтвердит цены.
    </p>
  </section>
</template>

<style scoped>
.items__head {
  display: flex;
  justify-content: space-between;
  align-items: baseline;
  flex-wrap: wrap;
  gap: 0 16px;
}

.items__columns {
  display: grid;
  grid-template-columns: 32px minmax(0, 1fr) 96px 112px 128px;
  gap: 16px;
  padding-bottom: 8px;
  font-size: 0.75rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: var(--text-faint);
}

.items__columns span:nth-child(n + 3) {
  text-align: right;
}

.items__list {
  list-style: none;
  margin: 0;
  padding: 0;
}

.items__total {
  display: flex;
  justify-content: space-between;
  align-items: baseline;
  gap: 16px;
  padding-top: 16px;
  border-top: 2px solid var(--text);
  font-weight: 600;
}

.items__total--empty {
  border-top-width: 1px;
  border-top-color: var(--border-strong);
  font-weight: 400;
}

.items__total strong {
  font-size: 1.25rem;
  white-space: nowrap;
}

@media (max-width: 760px) {
  .items__columns {
    display: none;
  }
}
</style>
