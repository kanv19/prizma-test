<script setup lang="ts">
import ActionCard from './components/ActionCard.vue'
import DemoSwitcher from './components/DemoSwitcher.vue'
import ItemsList from './components/ItemsList.vue'
import OrderHeader from './components/OrderHeader.vue'
import OrderTabs, { type OrderTab } from './components/OrderTabs.vue'
import PayerCard from './components/PayerCard.vue'
import ProcessTimeline from './components/ProcessTimeline.vue'
import SummaryCard from './components/SummaryCard.vue'
import { nextTick, onBeforeUnmount, ref, watch } from 'vue'
import { useOrder } from './composables/useOrder'

const { order, scenarios, scenario, loading, error, reload } = useOrder()

/** Вкладка хранится в якоре адреса (#details), поэтому на неё можно дать ссылку. */
const readTab = (): OrderTab => (window.location.hash === '#details' ? 'details' : 'items')
const tab = ref<OrderTab>(readTab())

function onHashChange(): void {
  tab.value = readTab()
}
window.addEventListener('hashchange', onHashChange)
onBeforeUnmount(() => window.removeEventListener('hashchange', onHashChange))

/**
 * Ссылка на плательщика в шапке открывает «Реквизиты и контакты» и прокручивает к ним.
 * Прокручиваем сами: содержимое вкладки появляется только после смены якоря,
 * а при повторном клике (#details уже в адресе) браузер якорь не обрабатывает.
 */
const detailsEl = ref<HTMLElement | null>(null)

async function showDetails(): Promise<void> {
  tab.value = 'details'
  await nextTick()
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
  detailsEl.value?.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' })
}

// Открыли ссылку вида …/#details — после загрузки заявки сразу показываем реквизиты
const stopInitialScroll = watch(order, (value) => {
  if (!value) return
  stopInitialScroll()
  if (tab.value === 'details') void showDetails()
})
</script>

<template>
  <div class="topbar">
    <div class="topbar__inner">
      <span class="topbar__logo" aria-hidden="true">
        <svg width="28" height="28" viewBox="0 0 32 32"><rect width="32" height="32" rx="8" fill="#2453d6" /><path d="M9 11h14M9 16h14M9 21h9" stroke="#fff" stroke-width="2.4" stroke-linecap="round" /></svg>
      </span>
      <span class="topbar__name">Кабинет покупателя</span>
    </div>
  </div>

  <main class="page" :aria-busy="loading">
    <div v-if="error && !order" class="card state">
      <p class="state__title">Не удалось загрузить заявку</p>
      <p class="muted">{{ error }}</p>
      <button class="btn btn--secondary" type="button" @click="reload">Попробовать снова</button>
    </div>

    <div v-else-if="!order" class="state state--loading" role="status">Загружаем заявку…</div>

    <template v-else>
      <OrderHeader :order="order" @show-details="showDetails" />

      <div class="layout__main" :class="{ 'layout--loading': loading }">
        <ActionCard :order="order" />
        <ProcessTimeline id="order-timeline" :order="order" />
      </div>

      <div ref="detailsEl" class="tabbed" :class="{ 'layout--loading': loading }">
        <OrderTabs :tab="tab" />
        <div v-if="tab === 'items'" class="layout">
          <div class="layout__main">
            <ItemsList :order="order" />
          </div>
          <div class="layout__side">
            <SummaryCard :order="order" />
          </div>
        </div>
        <PayerCard v-else :order="order" />
      </div>
    </template>
  </main>

  <DemoSwitcher v-if="scenarios.length" v-model="scenario" :scenarios="scenarios" />
</template>

<style scoped>
.topbar {
  background: var(--surface);
  border-bottom: 1px solid var(--border);
}

.topbar__inner {
  max-width: 1200px;
  margin: 0 auto;
  padding: 12px 24px;
  display: flex;
  align-items: center;
  gap: 10px;
}

.topbar__logo {
  display: flex;
}

.topbar__name {
  font-weight: 700;
}

.page {
  max-width: 1200px;
  margin: 0 auto;
  padding: 28px 24px 40px;
  display: grid;
  gap: 20px;
}

.layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 340px;
  gap: 20px;
  align-items: start;
  transition: opacity 0.15s;
}

.tabbed {
  scroll-margin-top: 16px;
  display: grid;
  gap: 16px;
  transition: opacity 0.15s;
}

.layout--loading {
  opacity: 0.55;
}

.layout__main,
.layout__side {
  display: grid;
  gap: 20px;
  min-width: 0;
}

.layout__side {
  position: sticky;
  top: 16px;
}

.state {
  display: grid;
  gap: 10px;
  justify-items: start;
}

.state__title {
  font-weight: 700;
}

.state--loading {
  padding: 48px 0;
  text-align: center;
  justify-items: center;
  color: var(--text-muted);
}

@media (max-width: 1024px) {
  .layout {
    grid-template-columns: minmax(0, 1fr);
  }

  .layout__side {
    position: static;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  }
}

@media (max-width: 640px) {
  .page {
    padding: 20px 12px 32px;
    gap: 16px;
  }

  .layout,
  .layout__main,
  .layout__side {
    gap: 16px;
  }

  .topbar__inner {
    padding-left: 16px;
    padding-right: 16px;
  }
}
</style>
