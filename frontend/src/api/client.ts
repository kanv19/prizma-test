import type { Order, ScenarioList } from './types'

const API_BASE = (import.meta.env.VITE_API_BASE as string | undefined) ?? '/api/v1'

export class ApiError extends Error {
  readonly status: number

  constructor(status: number, message: string) {
    super(message)
    this.status = status
  }
}

async function request<T>(path: string, signal?: AbortSignal): Promise<T> {
  const response = await fetch(`${API_BASE}${path}`, {
    headers: { Accept: 'application/json' },
    signal,
  })

  if (!response.ok) {
    const body = await response.json().catch(() => null)
    throw new ApiError(response.status, body?.message ?? `Ошибка ${response.status}`)
  }

  return response.json() as Promise<T>
}

export async function fetchOrder(number: string, scenario: string, signal?: AbortSignal): Promise<Order> {
  const query = new URLSearchParams({ scenario })
  const { data } = await request<{ data: Order }>(`/orders/${encodeURIComponent(number)}?${query}`, signal)
  return data
}

export async function fetchScenarios(signal?: AbortSignal): Promise<ScenarioList> {
  return request<ScenarioList>('/demo/scenarios', signal)
}
