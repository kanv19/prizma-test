export type StageState = 'done' | 'current' | 'upcoming'
export type ItemStatus = 'pending' | 'clarification' | 'matched' | 'excluded'
export type PaymentStatus = 'not_invoiced' | 'unpaid' | 'paid'
export type ActionKind = 'payment' | 'clarification'

/** Что нужно сделать покупателю. Действий может быть несколько: оплата и уточнение независимы. */
export interface CustomerAction {
  kind: ActionKind
  title: string
  text: string
}

export interface Stage {
  code: string
  title: string
  description: string
  state: StageState
}

export interface OrderItem {
  position: number
  clientName: string
  supplierName: string | null
  supplierSku: string | null
  quantity: number
  unit: string
  unitPriceKopecks: number | null
  lineTotalKopecks: number | null
  shippingEta: string | null
  status: ItemStatus
  statusTitle: string
  note: string | null
}

export interface OrderEvent {
  type: string
  title: string
  description: string | null
  occurredAt: string
}

export interface Invoice {
  number: string
  totalKopecks: number
  itemsCount: number
  issuedAt: string
  isTraining: boolean
  note: string | null
  downloadUrl: string
}

export interface Order {
  number: string
  currency: string
  receivedAt: string
  manager: { name: string | null; email: string | null }
  scenario: { code: string; title: string }
  processing: { status: string; title: string; description: string; stages: Stage[] }
  payment: { status: PaymentStatus; title: string; description: string }
  actions: CustomerAction[]
  nextStep: string
  summary: {
    totalItems: number
    matchedItems: number
    openItems: number
    excludedItems: number
    pricedTotalKopecks: number
    isFinal: boolean
  }
  payer: {
    name: string
    inn: string
    kpp: string | null
    address: string
    email: string
    isFictional: boolean
    note: string | null
  }
  invoice: Invoice | null
  items: OrderItem[]
  events: OrderEvent[]
}

export interface Scenario {
  code: string
  title: string
  description: string
}

export interface ScenarioList {
  default: string
  items: Scenario[]
}
