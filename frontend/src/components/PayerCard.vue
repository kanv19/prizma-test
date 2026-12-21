<script setup lang="ts">
import type { Order } from '../api/types'

defineProps<{ order: Order }>()
</script>

<template>
  <div class="details">
    <section class="card" aria-labelledby="payer-title">
      <h2 id="payer-title" class="card__title">Покупатель и плательщик</h2>
      <dl class="props">
        <div class="props__wide">
          <dt>Организация</dt>
          <dd class="props__strong">{{ order.payer.name }}</dd>
        </div>
        <div>
          <dt>ИНН</dt>
          <dd>{{ order.payer.inn }}</dd>
        </div>
        <div v-if="order.payer.kpp">
          <dt>КПП</dt>
          <dd>{{ order.payer.kpp }}</dd>
        </div>
        <div class="props__wide">
          <dt>Адрес</dt>
          <dd>{{ order.payer.address }}</dd>
        </div>
        <div class="props__wide">
          <dt>Email для документов</dt>
          <dd>{{ order.payer.email }}</dd>
        </div>
      </dl>
    </section>

    <section v-if="order.manager.name" class="card" aria-labelledby="manager-title">
      <h2 id="manager-title" class="card__title">Ваш менеджер</h2>
      <p class="manager__name">{{ order.manager.name }}</p>
      <p class="small muted">Подбирает товары, выставляет счета и отвечает на вопросы по заявке.</p>
      <a
        v-if="order.manager.email"
        class="btn btn--secondary manager__btn"
        :href="`mailto:${order.manager.email}?subject=Заявка ${order.number}`"
      >
        Написать менеджеру
      </a>
      <p v-if="order.manager.email" class="small faint">{{ order.manager.email }}</p>
    </section>
  </div>
</template>

<style scoped>
.details {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 340px;
  gap: 20px;
  align-items: start;
}

.props {
  margin: 0;
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px 24px;
}

.props__wide {
  grid-column: 1 / -1;
}

.props dt {
  font-size: 0.75rem;
  color: var(--text-faint);
}

.props dd {
  margin: 0;
  overflow-wrap: anywhere;
}

.props__strong {
  font-weight: 600;
}


.manager__name {
  font-weight: 650;
  font-size: 1.0625rem;
}

.manager__btn {
  width: 100%;
  margin: 14px 0 6px;
}

@media (max-width: 1024px) {
  .details {
    grid-template-columns: minmax(0, 1fr);
  }
}

@media (max-width: 640px) {
  .details {
    gap: 16px;
  }
}
</style>
