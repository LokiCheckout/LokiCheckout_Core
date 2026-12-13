import {ShippingMethod} from '@loki-checkout/checkout-objects';
import {setupCheckout} from '@loki/setup-checkout';
import {test, expect} from '@loki/test';
import config, {THEMES, withTheme} from './config/config';
import {configure, skipIfThemeIsMissing} from './helpers/core-objects';

for (const theme of THEMES) test.describe(`Shipping method totals (${theme})`, function () {
  test.beforeEach(async ({page}) => skipIfThemeIsMissing(page, test, theme));

  test('updates shipping and grand totals when switching carriers and back', async function ({page, context}) {
    await setupCheckout(page, context, withTheme(config, theme, {
      config: {
        'carriers/flatrate/active': 1,
        'carriers/flatrate/price': 5,
        'carriers/freeshipping/active': 1,
        'carriers/freeshipping/free_shipping_subtotal': 0,
        'currency/options/default': 'EUR',
        'currency/options/allow': 'EUR',
      },
    }));

    try {
      const flatRate = new ShippingMethod(page, 'flatrate_flatrate');
      const freeShipping = new ShippingMethod(page, 'freeshipping_freeshipping');
      const shippingTotal = page.locator('dt:has-text("Shipping & Handling") + dd');
      const grandTotal = page.locator('dt:has-text("Grand Total") + dd');
      const status = page.getByRole('status').and(page.locator('#loki-grand-total-status'));
      await expect(status).toHaveAttribute('aria-live', 'polite');
      await expect(status).toHaveAttribute('aria-atomic', 'true');
      await expect(status).toBeEmpty();

      await flatRate.select();
      await expect(flatRate.getLocator()).toBeChecked();
      await expect(shippingTotal).toContainText('5.00');
      const paidTotal = await grandTotal.innerText();
      const updates = await status.evaluateHandle(element => {
        const messages: string[] = [];
        new MutationObserver(() => messages.push(element.textContent.trim()))
          .observe(element, {childList: true, subtree: true, characterData: true});
        return messages;
      });

      await freeShipping.select();
      await expect(freeShipping.getLocator()).toBeChecked();
      await expect(flatRate.getLocator()).not.toBeChecked();
      await expect(shippingTotal).toContainText('0.00');
      await expect(grandTotal).not.toHaveText(paidTotal);
      const freeMessage = `Grand Total: ${await grandTotal.innerText()}`;
      await expect(status).toHaveText(freeMessage);
      await page.evaluate(() => document.dispatchEvent(new CustomEvent('loki-components.ajax.done')));

      await flatRate.select();
      await expect(flatRate.getLocator()).toBeChecked();
      await expect(shippingTotal).toContainText('5.00');
      await expect(grandTotal).toHaveText(paidTotal);
      await expect(status).toHaveText(`Grand Total: ${paidTotal}`);
      expect(await updates.jsonValue()).toEqual([freeMessage, `Grand Total: ${paidTotal}`]);
    } finally {
      await configure(page, withTheme({}, theme, {
        config: {
          'carriers/freeshipping/active': 0,
          'carriers/freeshipping/free_shipping_subtotal': 0,
        },
      }));
    }
  });
});
