import { expect, type Page } from '@playwright/test'

/** Intl.NumberFormat разделяет разряды неразрывными пробелами — нормализуем для сравнения. */
export function normalize(text: string | null): string {
  return (text ?? '').replace(/[\s\u00a0\u202f]+/g, ' ').trim()
}

export async function openOrder(page: Page, state?: string): Promise<void> {
  await page.goto(state ? `/?state=${state}` : '/')
  await expect(page.getByRole('heading', { level: 1, name: 'Заявка № 853933' })).toBeVisible()
}

/** Переключает демо-состояние: на компьютере — вкладками, на телефоне — выпадающим списком. */
export async function switchState(page: Page, title: string): Promise<void> {
  const tab = page.getByRole('tab', { name: title })
  if (await tab.isVisible()) {
    await tab.click()
  } else {
    await page.getByRole('combobox', { name: /Состояние заявки/ }).selectOption({ label: title })
  }
  await expect(page.locator('main')).toHaveAttribute('aria-busy', 'false')
}

/** Блок «Как обрабатывается заявка» показан всегда, сразу под карточкой действия. */
export async function expectTimeline(page: Page): Promise<void> {
  await expect(page.getByRole('heading', { name: 'Как обрабатывается заявка' })).toBeVisible()
}
