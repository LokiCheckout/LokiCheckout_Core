import {Field, ShippingMethod, waitForLokiAjaxIdle} from '@loki-checkout/checkout-objects';
import {setupCheckout} from '@loki/setup-checkout';
import {test, expect} from '@loki/test';
import type {Request} from '@playwright/test';
import config, {THEMES, withTheme} from './config/config';
import {configure, skipIfThemeIsMissing} from './helpers/core-objects';

function changesCountry(request: Request, country: string) {
  return request.method() === 'POST' && request.url().includes('isAjax=true')
    && request.postDataJSON()?.updates?.some(({blockName, update}) =>
      blockName === 'loki-checkout.shipping.address.country_id' && update === country);
}

for (const theme of THEMES) test.describe(`Delayed shipping updates (${theme})`, () => {
  test.beforeEach(async ({page}) => skipIfThemeIsMissing(page, test, theme));

  test('keeps the latest destination, rate and totals after rapid address changes', async ({page, context}) => {
    let release: () => void;
    const gate = new Promise<void>(resolve => release = resolve);
    try {
      await setupCheckout(page, context, withTheme(config, theme, {
        config: {
          'loki_checkout/shipping/select_default_shipping_method': 1,
          'carriers/flatrate/active': 1,
          'carriers/flatrate/price': 5,
          'carriers/freeshipping/active': 1,
          'carriers/freeshipping/free_shipping_subtotal': 0,
          'carriers/freeshipping/sallowspecific': 1,
          'carriers/freeshipping/specificcountry': 'NL,DE,FR',
          'currency/options/default': 'EUR',
          'currency/options/allow': 'EUR',
        },
      }));

      const country = new Field(page, 'shipping.country_id').getLocator();
      const postcode = new Field(page, 'shipping.postcode').getLocator();
      const flat = new ShippingMethod(page, 'flatrate_flatrate');
      const free = new ShippingMethod(page, 'freeshipping_freeshipping');
      const shipping = page.locator('dt:has-text("Shipping & Handling") + dd');
      const grand = page.locator('dt:has-text("Grand Total") + dd');
      await flat.select();
      await expect(shipping).toContainText('5.00');
      const paidTotal = await grand.innerText();
      await free.select();
      await expect(shipping).toContainText('0.00');
      await expect(grand).not.toHaveText(paidTotal);

      await page.route('**/*isAjax=true*', async route => {
        if (changesCountry(route.request(), 'DE')) {
          await gate;
        }
        await route.continue();
      });
      const delayed = page.waitForRequest(request => changesCountry(request, 'DE'));
      await country.selectOption('DE');
      await delayed;
      await country.selectOption('FR');
      await country.selectOption('BE');
      await postcode.fill('1000');
      await postcode.blur();
      const latest = page.waitForResponse(response => changesCountry(response.request(), 'BE'));
      release();
      expect((await latest).ok()).toBeTruthy();
      await waitForLokiAjaxIdle(page);

      const expectBelgianQuote = async () => {
        await expect(country).toHaveValue('BE');
        await expect(postcode).toHaveValue('1000');
        await expect(free.getLocator()).toHaveCount(0);
        await expect(flat.getLocator()).toBeChecked();
        await expect(shipping).toContainText('5.00');
        await expect(grand).toHaveText(paidTotal);
      };
      await expectBelgianQuote();
      await page.reload();
      await waitForLokiAjaxIdle(page);
      await expectBelgianQuote();
    } finally {
      release();
      await configure(page, {config: {
        'loki_checkout/shipping/select_default_shipping_method': 0,
        'carriers/freeshipping/active': 0,
        'carriers/freeshipping/sallowspecific': 0,
        'carriers/freeshipping/specificcountry': '',
      }});
    }
  });
});
