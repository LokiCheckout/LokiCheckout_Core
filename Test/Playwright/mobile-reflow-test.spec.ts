import type {Page} from '@playwright/test';
import {stopBeforeLiveTest} from '@loki/helper/env';
import {setupCheckout} from '@loki/setup-checkout';
import {expect, test} from '@loki/test';
import {
  Field, PaymentMethod, PlaceOrderButton, ShippingForwardButton, ShippingMethod, SuccessPage, waitForLokiAjaxIdle
} from '@loki-checkout/checkout-objects';
import config, {THEMES, withTheme} from './config/config';
import {skipIfThemeIsMissing} from './helpers/core-objects';

async function expectReflow(page: Page) {
  await waitForLokiAjaxIdle(page);
  const checkout = page.locator('.loki-checkout');
  await expect(checkout).toBeVisible();
  const issues = await checkout.evaluate(async root => {
    await document.fonts.ready;
    const viewport = document.documentElement.clientWidth;
    const issues: string[] = [];
    const controls: DOMRect[] = [];
    const selector = 'input, select, textarea, button, label, dt, dd, h2, h3, [data-item-id] p';
    for (const element of root.querySelectorAll<HTMLElement>(selector)) {
      const rect = element.getBoundingClientRect();
      if (rect.width <= 1 || !rect.height || getComputedStyle(element).visibility === 'hidden') continue;
      const name = element.id || element.innerText.trim() || element.tagName;
      if (rect.left < -1 || rect.right > viewport + 1) issues.push(`${name} outside viewport`);
      if (!element.matches('input, select, textarea') && element.scrollWidth > element.clientWidth + 1) {
        issues.push(`${name} overflowing`);
      }
      if (!element.matches('input, select, textarea, button')) continue;
      if (controls.some(other => rect.left < other.right - 1 && rect.right > other.left + 1
        && rect.top < other.bottom - 1 && rect.bottom > other.top + 1)) {
        issues.push(`${name} overlaps another control`);
      }
      controls.push(rect);
    }
    if (document.documentElement.scrollWidth > viewport) issues.push('horizontal page scroll');
    return issues;
  });
  expect(issues).toEqual([]);
}

for (const theme of THEMES) test.describe(`Mobile reflow (${theme})`, () => {
  test.beforeEach(async ({page}) => skipIfThemeIsMissing(page, test, theme));

  for (const layout of ['default', 'onestep']) {
    for (const width of [320, 375]) {
      test(`${layout} checkout fits at ${width}px`, async ({page, context}) => {
        await page.setViewportSize({width, height: 667});
        await setupCheckout(page, context, withTheme(config, theme, {
          config: {'loki_checkout/general/theme': layout}
        }));
        await expectReflow(page);

        const fields = {
          'customer.email': 'jane@example.com',
          'shipping.firstname': 'Jane',
          'shipping.lastname': 'Doe',
          'shipping.company': 'Yireo',
          'shipping.city': 'Baarn',
          'shipping.street0': 'Amalialaan',
          'shipping.street1': '126',
          'shipping.telephone': '0123456789',
        };
        for (const [name, value] of Object.entries(fields)) {
          await new Field(page, name).fill(value);
        }
        await new ShippingMethod(page, 'flatrate_flatrate').select();
        if (layout === 'default') {
          await expectReflow(page);
          await new ShippingForwardButton(page).click();
        }
        await new PaymentMethod(page, 'checkmo').select();
        await expectReflow(page);
        const button = new PlaceOrderButton(page);
        await expect(button.getLocator()).toBeEnabled();
        if (stopBeforeLiveTest(test)) return;
        await button.click();
        await new SuccessPage(page).expectToBeLoaded();
      });
    }
  }
});
