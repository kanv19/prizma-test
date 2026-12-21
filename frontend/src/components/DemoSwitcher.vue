<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import type { Scenario } from '../api/types'

const props = defineProps<{ scenarios: Scenario[] }>()
const model = defineModel<string>({ required: true })

// Кнопки статусов остаются в разметке и в компактном режиме (скрыты),
// чтобы по ним можно было мерить, помещаются ли они в строку целиком.
const controlEl = ref<HTMLElement | null>(null)
const tabsEl = ref<HTMLElement | null>(null)
const compact = ref(false)

function measure() {
  const tabs = tabsEl.value
  if (!tabs) return
  compact.value = tabs.scrollWidth > tabs.clientWidth + 1
}

let observer: ResizeObserver | null = null

onMounted(() => {
  measure()
  observer = new ResizeObserver(measure)
  if (controlEl.value) observer.observe(controlEl.value)
  document.fonts?.ready.then(measure)
})

onBeforeUnmount(() => observer?.disconnect())

// Активная кнопка набрана полужирным, поэтому ширина ряда зависит и от выбора.
watch(
  () => [props.scenarios, model.value],
  () => nextTick(measure),
)
</script>

<template>
  <aside class="demo" aria-label="Демонстрация состояний">
    <div class="demo__inner">
      <!-- Переключатель — инструмент прототипа, а не часть кабинета: это видно по метке «Демо» -->
      <span id="demo-status-label" class="demo__label">
        <span class="demo__tag">Демо</span>
        <span class="demo__label-text">Состояние заявки</span>
      </span>
      <div ref="controlEl" class="demo__control" :class="{ 'demo__control--compact': compact }">
        <div
          ref="tabsEl"
          class="demo__tabs"
          role="tablist"
          aria-labelledby="demo-status-label"
          :aria-hidden="compact || undefined"
          :inert="compact || undefined"
        >
          <button
            v-for="item in scenarios"
            :key="item.code"
            type="button"
            role="tab"
            class="demo__tab"
            :class="{ 'demo__tab--active': item.code === model }"
            :aria-selected="item.code === model"
            :title="item.description"
            @click="model = item.code"
          >
            {{ item.title }}
          </button>
        </div>
        <select v-if="compact" v-model="model" class="demo__select" aria-labelledby="demo-status-label">
          <option v-for="item in scenarios" :key="item.code" :value="item.code">{{ item.title }}</option>
        </select>
      </div>
    </div>
  </aside>
</template>

<style scoped>
.demo {
  position: sticky;
  bottom: 0;
  z-index: 10;
  border-top: 1px solid #2d3848;
  box-shadow: 0 -6px 20px rgba(20, 30, 50, 0.18);
  background: #1b2330;
  color: #dfe5ee;
  font-size: 0.875rem;
}

.demo__inner {
  max-width: 1200px;
  margin: 0 auto;
  padding: 10px 24px;
  display: flex;
  align-items: center;
  gap: 14px;
}

.demo__label {
  flex: none;
  display: flex;
  align-items: center;
  gap: 8px;
  color: #dfe5ee;
  font-weight: 600;
  white-space: nowrap;
}

.demo__tag {
  padding: 1px 8px;
  border: 1px dashed #f0b44c;
  border-radius: 6px;
  color: #f0b44c;
  font-size: 0.75rem;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.demo__control {
  position: relative;
  flex: 1;
  min-width: 0;
}

.demo__tabs {
  display: flex;
  flex-wrap: nowrap;
  gap: 6px;
  overflow: hidden;
}

.demo__control--compact .demo__tabs {
  position: absolute;
  inset: 0 0 auto 0;
  visibility: hidden;
  pointer-events: none;
}

.demo__tab {
  flex: none;
  border: 1px solid #3a4658;
  background: transparent;
  color: #dfe5ee;
  border-radius: 999px;
  padding: 5px 14px;
  font: inherit;
  line-height: 1.3;
  white-space: nowrap;
  cursor: pointer;
}

.demo__tab:hover {
  border-color: #7d8ba0;
}

.demo__tab--active {
  background: #fff;
  border-color: #fff;
  color: #1b2330;
  font-weight: 600;
}

.demo__select {
  display: block;
  width: 100%;
  padding: 6px 10px;
  border-radius: 8px;
  border: 1px solid #3a4658;
  background: #263042;
  color: #fff;
  font: inherit;
}

@media (max-width: 860px) {
  .demo__inner {
    padding-left: 16px;
    padding-right: 16px;
    gap: 10px;
  }
}

/* На телефоне остаётся только метка «Демо»: так выпадающему списку хватает ширины.
   Текст подписи скрыт визуально, но остаётся в доступном имени списка. */
@media (max-width: 520px) {
  .demo__label-text {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
    white-space: nowrap;
  }
}
</style>
