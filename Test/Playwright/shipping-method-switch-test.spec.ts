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

      await flatRate.select();
      await expect(flatRate.getLocator()).toBeChecked();
      await expect(shippingTotal).toContainText('5.00');
      const paidTotal = await grandTotal.innerText();

      await freeShipping.select();
      await expect(freeShipping.getLocator()).toBeChecked();
      await expect(flatRate.getLocator()).not.toBeChecked();
      await expect(shippingTotal).toContainText('0.00');
      await expect(grandTotal).not.toHaveText(paidTotal);

      await flatRate.select();
      await expect(flatRate.getLocator()).toBeChecked();
      await expect(shippingTotal).toContainText('5.00');
      await expect(grandTotal).toHaveText(paidTotal);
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
