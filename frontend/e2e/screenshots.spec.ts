import { test } from '@playwright/test'
import { openOrder } from './helpers'

/**
 * Скриншоты всех демо-состояний для README: docs/screenshots/<project>-<state>.png
 * Запуск: npm run screenshots
 */
const states = ['received', 'matching', 'clarification', 'paid', 'completed']

test.describe('screenshots @screenshots', () => {
  for (const state of states) {
    test(state, async ({ page }, testInfo) => {
      await openOrder(page, state)
      await page.evaluate(() => document.fonts.ready)
      // Демо-полоса прилипает к низу окна: на снимке всей страницы она застыла бы посередине
      // и закрыла бы контент. Для снимка ставим её в конец страницы.
      await page.addStyleTag({ content: '.demo { position: static !important; }' })
      await page.screenshot({
        path: `../docs/screenshots/${testInfo.project.name}-${state}.png`,
        fullPage: true,
      })
    })
  }
})
