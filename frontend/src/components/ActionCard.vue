<script setup lang="ts">
import { computed } from 'vue'
import type { Order } from '../api/types'
import { formatMoney } from '../utils/format'

const props = defineProps<{ order: Order }>()

const required = computed(() => props.order.actions.length > 0)
const completed = computed(() => props.order.processing.status === 'completed')
</script>

<template>
  <section
    class="action card"
    :class="{ 'action--required': required, 'action--done': completed }"
    :aria-labelledby="required || completed ? 'action-heading' : undefined"
    :aria-label="required || completed ? undefined : 'Текущий шаг по заявке'"
  >
    <template v-if="required">
      <h2 id="action-heading" class="action__eyebrow">
        Нужно ваше действие<template v-if="order.actions.length > 1"> · {{ order.actions.length }}</template>
      </h2>

      <div v-for="action in order.actions" :key="action.kind + action.title" class="action__item">
        <div class="action__body">
          <h3 class="action__title">{{ action.title }}</h3>
          <p class="action__text">{{ action.text }}</p>
        </div>

        <div v-if="action.kind === 'payment' && order.invoice" class="action__cta">
          <p class="action__sum">
            <span class="action__sum-label small muted">К оплате</span>
            <span class="action__amount">{{ formatMoney(order.invoice.totalKopecks) }}</span>
          </p>
          <a class="btn btn--primary" :href="order.invoice.downloadUrl" download>
            <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
              <path d="M12 4v11m0 0-4.5-4.5M12 15l4.5-4.5M5 19h14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            Скачать счёт PDF
          </a>
        </div>

        <div v-else-if="action.kind === 'clarification' && order.manager.email" class="action__cta">
          <a class="btn btn--primary" :href="`mailto:${order.manager.email}?subject=Заявка ${order.number}: уточнение по позиции`">
            Ответить менеджеру
          </a>
        </div>
      </div>

      <p class="action__next small muted">
        <strong>С нашей стороны:</strong> {{ order.nextStep }}
      </p>
    </template>

    <div v-else class="action__body">
      <h2 v-if="completed" id="action-heading" class="action__title">Заявка закрыта</h2>
      <p class="action__text action__text--lead">{{ order.nextStep }}</p>
    </div>
  </section>
</template>

<style scoped>
.action {
  container: action / inline-size;
  display: grid;
  gap: 16px;
  border-left: 4px solid var(--info);
}

.action--required {
  border-left-color: var(--warning);
  background: linear-gradient(90deg, var(--warning-soft), var(--surface) 55%);
}

.action--done {
  border-left-color: var(--success);
}

.action__eyebrow {
  font-size: 0.8125rem;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--warning);
}

.action__item {
  display: flex;
  gap: 16px 32px;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
}

/* Несколько действий разделяем линией */
.action__item + .action__item {
  padding-top: 16px;
  border-top: 1px solid var(--border);
}

.action__body {
  flex: 1 1 360px;
  min-width: 0;
}

.action__title {
  font-size: 1.25rem;
  font-weight: 700;
  margin: 0 0 6px;
}

.action__text--lead {
  font-size: 1.0625rem;
}

.action__next {
  padding-top: 12px;
  border-top: 1px dashed var(--border-strong);
}

.action__cta {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 10px;
}

.action__sum {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  line-height: 1.2;
}

.action__amount {
  font-size: 1.5rem;
  font-weight: 700;
  white-space: nowrap;
}

/* Когда кнопка переносится под текст: сумма слева, кнопка справа */
@container action (max-width: 620px) {
  .action__cta {
    width: 100%;
    flex-direction: row;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
  }

  .action__sum {
    align-items: flex-start;
  }
}

/* Совсем узко: сумма сверху, кнопка на всю ширину */
@container action (max-width: 400px) {
  .action__cta {
    flex-direction: column;
    align-items: stretch;
  }

  .action__cta .btn {
    width: 100%;
  }
}
</style>
