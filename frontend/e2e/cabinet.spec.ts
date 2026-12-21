import { expect, test } from '@playwright/test'
import { expectTimeline, normalize, openOrder, switchState } from './helpers'

test.describe('Кабинет покупателя: заявка 853933', () => {
  test('показывает номер заявки, реквизиты и действие для покупателя', async ({ page }) => {
    await openOrder(page)

    await expect(page.locator('.action--required')).toBeVisible()
    await expect(page.getByRole('heading', { name: 'Оплатите счёт DEMO-853933' })).toBeVisible()
    await expectTimeline(page)
    await expect(page.locator('[aria-current="step"]')).toContainText('Подбор товаров')
    await expect(page.locator('[aria-current="step"]')).toContainText('Подобрано 9 из 10')

    // Плательщик виден в шапке, полные реквизиты — в отдельном разделе
    await expect(page.locator('.head__payer')).toHaveText(/^Плательщик:\s*ООО Учебный покупатель$/)
    await expect(page.getByRole('heading', { name: 'Покупатель и плательщик' })).toHaveCount(0)
    await page.getByRole('link', { name: 'Реквизиты и контакты' }).click()
    await expect(page).toHaveURL(/#details$/)
    const payer = page.locator('section', { has: page.getByRole('heading', { name: 'Покупатель и плательщик' }) })
    await expect(payer).toContainText('ООО Учебный покупатель')
    await expect(payer).toContainText('0000000000')
    await expect(payer).toContainText('buyer@example.com')
  })

  test('название плательщика в шапке ведёт к реквизитам и прокручивает к ним', async ({ page }) => {
    await openOrder(page)
    const payer = page.locator('section', { has: page.getByRole('heading', { name: 'Покупатель и плательщик' }) })

    await page.getByRole('link', { name: 'ООО Учебный покупатель' }).click()
    await expect(page).toHaveURL(/#details$/)
    await expect(payer).toBeInViewport()

    // Повторный клик, когда #details уже в адресе, снова возвращает к реквизитам
    await page.evaluate(() => window.scrollTo(0, 0))
    await expect(payer).not.toBeInViewport({ ratio: 0.9 })
    await page.getByRole('link', { name: 'ООО Учебный покупатель' }).click()
    await expect(payer).toBeInViewport()
  })

  test('ссылка с #details сразу открывает реквизиты', async ({ page }) => {
    await page.goto('/#details')
    const payer = page.locator('section', { has: page.getByRole('heading', { name: 'Покупатель и плательщик' }) })
    await expect(payer).toBeInViewport()
  })

  test('этапы видны сразу, история — по ссылке в блоке этапов', async ({ page }) => {
    await openOrder(page)
    await expectTimeline(page)
    await expect(page.locator('.step--done')).toHaveCount(1)

    const toggle = page.getByRole('button', { name: /История заявки/ })
    await expect(toggle).toHaveAttribute('aria-expanded', 'false')
    await toggle.click()
    await expect(page.locator('#order-history')).toContainText('Выставлен счёт на подобранные позиции')
  })

  test('выводит 10 позиций и итог 131 786 ₽ по 9 подобранным', async ({ page }) => {
    await openOrder(page)

    const rows = page.locator('li.row')
    await expect(rows).toHaveCount(10)
    await expect(page.locator('li.row--matched')).toHaveCount(9)

    // связь «позиция клиента → товар поставщика»
    const first = rows.first()
    await expect(first).toContainText('Труба НПВХ для наружной канализации SN4 Ду110, 3 м')
    await expect(first).toContainText('Труба ПВХ Sinikon DN110×3,2 SN4, 3000 мм')
    expect(normalize(await first.textContent())).toContain('16 304 ₽')
    await expect(first).toContainText('2-3 рабочих дня после оплаты')

    const total = normalize(await page.locator('.items__total').innerText())
    expect(total).toContain('131 786 ₽')
    expect(total).toContain('9 из 10')
  })

  test('неподобранная позиция не выглядит бесплатной', async ({ page }) => {
    await openOrder(page)

    const pending = page.locator('li.row--pending')
    await expect(pending).toHaveCount(1)
    await expect(pending).toContainText('Тройник DN160/110 45°')
    await expect(pending).toContainText('Ожидает подбора')
    await expect(pending).toContainText('Цена появится после подбора')
    expect(normalize(await pending.textContent())).not.toMatch(/\b0 ₽/)

    await expect(page.getByText('Сумма может вырасти.')).toBeVisible()
  })

  test('скачивает PDF-счёт', async ({ page }) => {
    await openOrder(page)

    const downloadPromise = page.waitForEvent('download')
    await page.getByRole('link', { name: 'Скачать счёт PDF' }).click()
    const download = await downloadPromise

    expect(download.suggestedFilename()).toBe('schet-DEMO-853933.pdf')
    const stream = await download.createReadStream()
    const chunks: Buffer[] = []
    for await (const chunk of stream) chunks.push(chunk as Buffer)
    const pdf = Buffer.concat(chunks)
    expect(pdf.subarray(0, 5).toString()).toBe('%PDF-')
  })

  test('переключает демо-состояния и меняет интерфейс', async ({ page }) => {
    await openOrder(page)

    await switchState(page, 'Только что получена')
    await expect(page).toHaveURL(/state=received/)
    // Пока счёта нет, блок «Оплата» не показываем
    await expect(page.locator('.summary__payment')).toHaveCount(0)
    await expect(page.getByText('Сумма появится, когда менеджер подберёт товары')).toBeVisible()
    await expect(page.getByRole('link', { name: /Скачать/ })).toHaveCount(0)
    await expect(page.locator('li.row--pending')).toHaveCount(10)
    // Пока ничего не подобрано, итога «0 ₽» нет
    const emptyTotal = normalize(await page.locator('.items__total').innerText())
    expect(emptyTotal).toContain('Итог появится')
    expect(emptyTotal).not.toMatch(/\b0 ₽/)

    await switchState(page, 'Нужно уточнение от покупателя')
    await expect(page.getByRole('heading', { name: 'Ответьте на вопрос по позиции 10' })).toBeVisible()
    // Вопрос касается позиции вне счёта, поэтому призыв оплатить не пропадает
    await expect(page.getByRole('heading', { name: 'Оплатите счёт DEMO-853933' })).toBeVisible()
    await expect(page.getByRole('heading', { name: /Нужно ваше действие · 2/ })).toBeVisible()
    await expect(page.locator('li.row--clarification')).toHaveCount(1)

    await switchState(page, 'Оплачено, комплектуем')
    await expect(page.locator('main .badge', { hasText: 'Оплачено' }).first()).toBeVisible()
    await expect(page.locator('[aria-current="step"]')).toContainText('Комплектация')
    // Подбор пройден не полностью: позиция 10 ещё ищется
    await expect(page.locator('.step--partial')).toContainText('1 позицию ещё подбираем')
    await expect(page.locator('.action--required')).toHaveCount(0)
    await expect(page.getByText('От вас ничего не требуется')).toHaveCount(0)

    await switchState(page, 'Выполнена')
    await expect(page.getByRole('heading', { name: 'Заявка закрыта' })).toBeVisible()
    await expect(page.locator('li.row--excluded')).toHaveCount(1)
    expect(normalize(await page.locator('.items__total').innerText())).toMatch(/^Итого \(9 из 10\) 131 786 ₽$/)
  })

  test('состояние открывается по прямой ссылке', async ({ page }) => {
    await openOrder(page, 'paid')
    await expectTimeline(page)
    await expect(page.locator('[aria-current="step"]')).toContainText('Комплектация')
  })

  test('страница не скроллится по горизонтали', async ({ page }) => {
    await openOrder(page)
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)
    expect(overflow).toBeLessThanOrEqual(0)
  })
})
