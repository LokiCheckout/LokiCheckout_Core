import {PaymentMethod, PlaceOrderButton, SuccessPage} from '@loki-checkout/checkout-objects';
import {setupCheckout} from '@loki/setup-checkout';
import {test, expect} from '@loki/test';
import config, {THEMES, withTheme} from './config/config';
import {skipIfThemeIsMissing} from './helpers/core-objects';

const freeVirtualProductSku = 'loki-core-free-virtual-product';

const freeVirtualConfig = {
  profile: 'netherlands',
  sku: freeVirtualProductSku,
  product: {sku: freeVirtualProductSku, name: 'Loki Free Virtual Product', type_id: 'virtual', price: 0, qty: 10000},
};

for (const theme of THEMES) test.describe(`free virtual product (${theme})`, function () {
  test.beforeEach(async ({page}) => skipIfThemeIsMissing(page, test, theme));

  test('should not auto-select a paid payment method when the free method is disabled', async function ({page, context}) {
    await setupCheckout(page, context, withTheme(config, theme, {
      ...freeVirtualConfig,
      config: {
        'payment/free/active': '0',
        'payment/checkmo/active': '1',
      },
    }));

    await expect(page.locator('#loki-checkout-sidebar')).toContainText('Loki Free Virtual Product');
    await expect(new PaymentMethod(page, 'checkmo').getLocator()).toBeVisible();
    await expect(new PaymentMethod(page, 'checkmo').getLocator()).not.toBeChecked();
  });

  test('should auto-select the free payment method and place the order', async function ({page, context}) {
    await setupCheckout(page, context, withTheme(config, theme, {
      ...freeVirtualConfig,
      config: {
        'payment/free/active': '1',
        'payment/checkmo/active': '1',
      },
    }));

    await expect(page.locator('#loki-checkout-sidebar')).toContainText('Loki Free Virtual Product');
    await expect(page.locator('input[name="shipping_method"]')).toHaveCount(0);
    await expect(new PaymentMethod(page, 'checkmo').getLocator()).toHaveCount(0);
    await expect(new PaymentMethod(page, 'free').getLocator()).toBeChecked();

    await new PlaceOrderButton(page).click();
    await new SuccessPage(page).expectToBeLoaded();
  });
});
