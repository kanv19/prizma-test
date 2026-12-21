const moneyFormatter = new Intl.NumberFormat('ru-RU', {
  style: 'currency',
  currency: 'RUB',
  minimumFractionDigits: 0,
  maximumFractionDigits: 2,
})

/** Суммы приходят в копейках — считаем в целых числах, делим только при выводе. */
export function formatMoney(kopecks: number): string {
  return moneyFormatter.format(kopecks / 100)
}

export function formatQuantity(quantity: number, unit: string): string {
  return `${new Intl.NumberFormat('ru-RU').format(quantity)} ${unit}`
}

const dateFormatter = new Intl.DateTimeFormat('ru-RU', { day: 'numeric', month: 'long' })
const dateTimeFormatter = new Intl.DateTimeFormat('ru-RU', {
  day: 'numeric',
  month: 'long',
  hour: '2-digit',
  minute: '2-digit',
})

export function formatDate(iso: string): string {
  return dateFormatter.format(new Date(iso))
}

export function formatDateTime(iso: string): string {
  return dateTimeFormatter.format(new Date(iso))
}

/**
 * Событие с датой в будущем бывает только в демо-состояниях, которые показывают
 * заявку «наперёд» (например, отгрузку по срокам поставщиков). Такие даты помечаем как расчётные.
 */
export function isFutureDate(iso: string, now: Date = new Date()): boolean {
  return new Date(iso).getTime() > now.getTime()
}

export function pluralize(count: number, forms: [string, string, string]): string {
  const mod10 = count % 10
  const mod100 = count % 100
  if (mod10 === 1 && mod100 !== 11) return forms[0]
  if (mod10 >= 2 && mod10 <= 4 && (mod100 < 10 || mod100 >= 20)) return forms[1]
  return forms[2]
}
