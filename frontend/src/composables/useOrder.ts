import { ref, watch, type Ref } from 'vue'
import { fetchOrder, fetchScenarios } from '../api/client'
import type { Order, Scenario } from '../api/types'

const ORDER_NUMBER = (import.meta.env.VITE_ORDER_NUMBER as string | undefined) ?? '853933'

function readScenarioFromUrl(): string | null {
  return new URLSearchParams(window.location.search).get('state')
}

function writeScenarioToUrl(code: string, defaultCode: string): void {
  const url = new URL(window.location.href)
  if (code === defaultCode) url.searchParams.delete('state')
  else url.searchParams.set('state', code)
  window.history.replaceState(null, '', url)
}

/**
 * Загружает заявку и список демо-состояний.
 * Выбранное состояние хранится в адресе (?state=paid), поэтому им можно поделиться ссылкой.
 */
export function useOrder() {
  const order: Ref<Order | null> = ref(null)
  const scenarios = ref<Scenario[]>([])
  const scenario = ref<string>(readScenarioFromUrl() ?? '')
  const defaultScenario = ref('matching')
  const loading = ref(true)
  const error = ref<string | null>(null)

  let controller: AbortController | null = null

  async function load(): Promise<void> {
    controller?.abort()
    controller = new AbortController()
    loading.value = true
    error.value = null

    try {
      order.value = await fetchOrder(ORDER_NUMBER, scenario.value, controller.signal)
    } catch (e) {
      if ((e as Error).name === 'AbortError') return
      error.value = (e as Error).message || 'Не удалось загрузить заявку'
    } finally {
      loading.value = false
    }
  }

  async function init(): Promise<void> {
    try {
      const list = await fetchScenarios()
      scenarios.value = list.items
      defaultScenario.value = list.default
      if (!list.items.some((s) => s.code === scenario.value)) scenario.value = list.default
    } catch {
      scenario.value ||= defaultScenario.value
    }
    await load()
  }

  watch(scenario, (code, previous) => {
    if (!previous) return
    writeScenarioToUrl(code, defaultScenario.value)
    void load()
  })

  void init()

  return { order, scenarios, scenario, loading, error, reload: load }
}
