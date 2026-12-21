<script setup lang="ts">
import { computed, ref } from 'vue'
import type { Order } from '../api/types'
import { formatDateTime, isFutureDate, pluralize } from '../utils/format'
import EventsHistory from './EventsHistory.vue'

const props = defineProps<{ order: Order }>()

const historyOpen = ref(false)
const lastEvent = computed(() => props.order.events.at(-1) ?? null)

/**
 * Этап подбора пройден, но часть позиций ещё ищем (например, после оплаты подобранного).
 * Показываем это прямо на шкале, чтобы зелёная галочка не обещала больше, чем есть.
 */
function isPartial(code: string, state: string): boolean {
  return code === 'matching' && state === 'done' && props.order.summary.openItems > 0
}
</script>

<template>
  <section class="card" aria-labelledby="timeline-title">
    <h2 id="timeline-title" class="card__title">Как обрабатывается заявка</h2>
    <ol class="steps">
      <li
        v-for="(stage, index) in order.processing.stages"
        :key="stage.code"
        class="step"
        :class="[`step--${stage.state}`, { 'step--partial': isPartial(stage.code, stage.state) }]"
        :aria-current="stage.state === 'current' ? 'step' : undefined"
      >
        <span class="step__marker" aria-hidden="true">
          <svg v-if="stage.state === 'done'" width="14" height="14" viewBox="0 0 24 24">
            <path d="m5 12.5 4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
          <template v-else>{{ index + 1 }}</template>
        </span>
        <div class="step__content">
          <p class="step__title">{{ stage.title }}</p>
          <p v-if="stage.code === 'matching' && (stage.state === 'current' || isPartial(stage.code, stage.state))" class="step__note">
            Подобрано {{ order.summary.matchedItems }} из {{ order.summary.totalItems }}<template v-if="isPartial(stage.code, stage.state)">,
              {{ order.summary.openItems }} {{ pluralize(order.summary.openItems, ['позицию', 'позиции', 'позиций']) }} ещё подбираем</template>
          </p>
          <p class="step__desc">{{ stage.description }}</p>
        </div>
      </li>
    </ol>
    <div v-if="order.events.length" class="history-bar">
      <p v-if="lastEvent" class="small muted history-bar__last">
        Последнее событие: <span class="history-bar__event">{{ lastEvent.title }}</span>,
        {{ formatDateTime(lastEvent.occurredAt) }}<template v-if="isFutureDate(lastEvent.occurredAt)"> (расчётная дата)</template>
      </p>
      <button
        type="button"
        class="link-btn"
        :aria-expanded="historyOpen"
        aria-controls="order-history"
        @click="historyOpen = !historyOpen"
      >
        {{ historyOpen ? 'Скрыть историю' : 'История заявки' }}
        <span class="faint">· {{ order.events.length }} {{ pluralize(order.events.length, ['событие', 'события', 'событий']) }}</span>
        <svg class="link-btn__chevron" :class="{ open: historyOpen }" width="12" height="12" viewBox="0 0 24 24" aria-hidden="true">
          <path d="m6 9 6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
      </button>
    </div>
    <div v-if="historyOpen" id="order-history" class="history-panel">
      <h3 class="visually-hidden">История заявки</h3>
      <EventsHistory :order="order" />
    </div>
  </section>
</template>

<style scoped>
.steps {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 12px;
  counter-reset: step;
}

.step {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

/* Соединительная линия между этапами */
.step:not(:last-child)::after {
  content: '';
  position: absolute;
  top: 14px;
  left: 36px;
  right: -6px;
  height: 2px;
  background: var(--border);
}

.step--done:not(:last-child)::after {
  background: var(--success);
}

.step__marker {
  width: 30px;
  height: 30px;
  border-radius: 50%;
  display: grid;
  place-items: center;
  font-size: 0.8125rem;
  font-weight: 700;
  border: 2px solid var(--border-strong);
  background: var(--surface);
  color: var(--text-faint);
  flex-shrink: 0;
}

.step--done .step__marker {
  background: var(--success);
  border-color: var(--success);
  color: #fff;
}

.step--current .step__marker {
  border-color: var(--accent);
  color: var(--accent);
}

.step__title {
  font-weight: 650;
  font-size: 0.9375rem;
}

.step--upcoming .step__title {
  color: var(--text-muted);
}

.step__note {
  font-size: 0.8125rem;
  font-weight: 600;
  color: var(--accent);
  margin-top: 2px;
}

.step--partial .step__note {
  color: var(--warning);
}

/* Подбор пройден не полностью: галочка остаётся, но в цвете «в работе» */
.step--partial .step__marker {
  background: var(--warning);
  border-color: var(--warning);
}

.step--partial:not(:last-child)::after {
  background: linear-gradient(90deg, var(--warning), var(--success));
}

.step__desc {
  font-size: 0.8125rem;
  color: var(--text-muted);
  margin-top: 2px;
}

.step--upcoming .step__desc {
  color: var(--text-faint);
}

.history-bar {
  margin-top: 16px;
  padding-top: 12px;
  border-top: 1px dashed var(--border);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px 16px;
  flex-wrap: wrap;
}

.history-bar__event {
  color: var(--text);
  font-weight: 600;
}

.link-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 0;
  border: 0;
  background: none;
  color: var(--accent);
  font-weight: 600;
  font-size: 0.875rem;
  cursor: pointer;
  white-space: nowrap;
}

.link-btn:hover {
  text-decoration: underline;
}

.link-btn__chevron {
  transition: transform 0.15s;
}

.link-btn__chevron.open {
  transform: rotate(180deg);
}

.history-panel {
  margin-top: 12px;
  padding: 16px 18px;
  border-radius: var(--radius-sm);
  background: var(--surface-muted);
  border: 1px solid var(--border);
}

/* На узких экранах — вертикальная шкала */
@media (max-width: 860px) {
  .steps {
    grid-template-columns: 1fr;
    gap: 0;
  }

  .step {
    flex-direction: row;
    gap: 14px;
    padding-bottom: 16px;
  }

  .step:not(:last-child)::after {
    top: 34px;
    bottom: 2px;
    left: 14px;
    right: auto;
    width: 2px;
    height: auto;
  }

  .step--partial:not(:last-child)::after {
    background: linear-gradient(180deg, var(--warning), var(--success));
  }

  .step__content {
    padding-top: 4px;
  }

  /* На телефоне описание только у текущего этапа, иначе шкала занимает целый экран */
  .step:not(.step--current) .step__desc {
    display: none;
  }

  .step:not(:last-child) {
    padding-bottom: 12px;
  }
}
</style>
