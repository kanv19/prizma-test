<script setup lang="ts">
import { computed } from 'vue'
import type { OrderItem } from '../api/types'
import { formatMoney, formatQuantity } from '../utils/format'

const props = defineProps<{ item: OrderItem }>()

const isPriced = computed(() => props.item.status === 'matched' && props.item.lineTotalKopecks !== null)

const badgeClass = computed(() => {
  switch (props.item.status) {
    case 'matched':
      return 'badge--success'
    case 'clarification':
      return 'badge--warning'
    case 'pending':
      return 'badge--info'
    default:
      return 'badge--neutral'
  }
})

const placeholder = computed(() => {
  switch (props.item.status) {
    case 'pending':
      return 'Цена появится после подбора'
    case 'clarification':
      return 'Цена — после вашего ответа'
    default:
      return 'Не входит в итог'
  }
})
</script>

<template>
  <li class="row" :class="`row--${item.status}`">
    <span class="row__pos" aria-label="Позиция">{{ item.position }}</span>

    <div class="row__names">
      <p class="row__label">Вы запросили</p>
      <p class="row__client">{{ item.clientName }}</p>

      <div v-if="item.supplierName" class="row__offer">
        <p class="row__label">
          <svg width="12" height="12" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M6 4v8a4 4 0 0 0 4 4h9m0 0-4-4m4 4-4 4" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
          Предлагаем
        </p>
        <p class="row__supplier">{{ item.supplierName }}</p>
        <p v-if="item.supplierSku" class="row__sku">Артикул {{ item.supplierSku }}</p>
      </div>

      <p v-if="item.note" class="row__note" :class="{ 'row__note--warn': item.status === 'clarification' }">
        {{ item.note }}
      </p>

      <div class="row__meta">
        <span class="badge" :class="badgeClass">{{ item.statusTitle }}</span>
        <span v-if="item.shippingEta" class="row__eta">
          <svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M3 7h11v9H3zM14 10h4l3 3v3h-7M7 19a2 2 0 1 0 0-.01M17 19a2 2 0 1 0 0-.01" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" />
          </svg>
          Отгрузка: {{ item.shippingEta }}
        </span>
      </div>
    </div>

    <div class="row__qty">
      <span class="row__cell-label">Количество</span>
      {{ formatQuantity(item.quantity, item.unit) }}
    </div>

    <template v-if="isPriced">
      <div class="row__price">
        <span class="row__cell-label">Цена</span>
        {{ formatMoney(item.unitPriceKopecks!) }}
      </div>
      <div class="row__total">
        <span class="row__cell-label">Сумма</span>
        {{ formatMoney(item.lineTotalKopecks!) }}
      </div>
    </template>
    <div v-else class="row__placeholder">{{ placeholder }}</div>
  </li>
</template>

<style scoped>
.row {
  display: grid;
  grid-template-columns: 32px minmax(0, 1fr) 96px 112px 128px;
  gap: 4px 16px;
  padding: 16px 0;
  border-top: 1px solid var(--border);
  align-items: start;
}

.row__pos {
  width: 28px;
  height: 28px;
  border-radius: 8px;
  display: grid;
  place-items: center;
  background: var(--surface-muted);
  border: 1px solid var(--border);
  font-size: 0.8125rem;
  font-weight: 600;
  color: var(--text-muted);
}

.row__label {
  display: flex;
  align-items: center;
  gap: 4px;
  font-size: 0.75rem;
  color: var(--text-faint);
}

.row__client {
  font-weight: 600;
  overflow-wrap: anywhere;
}

.row__offer {
  margin-top: 8px;
  padding-left: 10px;
  border-left: 2px solid var(--accent-soft);
}

.row__supplier {
  overflow-wrap: anywhere;
}

.row__sku {
  font-size: 0.8125rem;
  color: var(--text-faint);
}

.row__note {
  margin-top: 8px;
  padding: 8px 10px;
  border-radius: var(--radius-sm);
  background: var(--info-soft);
  font-size: 0.875rem;
  color: var(--info);
}

.row__note--warn {
  background: var(--warning-soft);
  color: var(--warning);
}

.row__meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px 14px;
  margin-top: 10px;
}

.row__eta {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 0.8125rem;
  color: var(--text-muted);
}

.row__qty,
.row__price,
.row__total {
  text-align: right;
  white-space: nowrap;
  padding-top: 18px;
}

.row__total {
  font-weight: 700;
}

.row__cell-label {
  display: none;
}

.row__placeholder {
  grid-column: span 2;
  padding-top: 18px;
  text-align: right;
  font-size: 0.875rem;
  font-style: italic;
  color: var(--text-muted);
}

.row--pending .row__pos,
.row--clarification .row__pos {
  border-style: dashed;
}

.row--excluded .row__client,
.row--excluded .row__qty {
  color: var(--text-faint);
  text-decoration: line-through;
}

@media (max-width: 760px) {
  .row {
    grid-template-columns: 28px repeat(3, minmax(0, 1fr));
    gap: 10px 12px;
  }

  .row__names {
    grid-column: 2 / -1;
  }

  .row__qty {
    grid-column: 2;
  }

  .row__qty,
  .row__price,
  .row__total {
    padding-top: 0;
    text-align: left;
    white-space: normal;
  }

  .row__total {
    text-align: right;
  }

  .row__placeholder {
    grid-column: 3 / -1;
    padding-top: 0;
  }

  .row__cell-label {
    display: block;
    font-size: 0.75rem;
    font-weight: 400;
    color: var(--text-faint);
  }
}
</style>
