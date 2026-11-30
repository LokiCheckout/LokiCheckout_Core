import {Field} from '@loki-checkout/checkout-objects';
import {setupCheckout} from '@loki/setup-checkout';
import {test, expect} from '@loki/test';
import config, {THEMES, withTheme} from './config/config';
import {getShippingAsBillingCheckbox, skipIfThemeIsMissing} from './helpers/core-objects';

for (const theme of THEMES) test.describe(`Checkout theme assets (${theme})`, function () {
  test.beforeEach(async ({page}) => skipIfThemeIsMissing(page, test, theme));

  test('loads checkout styles and initializes checkout scripts without console errors', async function ({page, context}) {
    const checkoutCss = theme === 'Magento/luma'
      ? /\/Magento\/luma\/[^/]+\/LokiCheckout_Luma\/css\/tailwind\.css$/
      : /\/Hyva\/default-csp\/[^/]+\/css\/styles\.css$/;
    const errors: string[] = [];
    page.on('console', message => {
      if (message.type() === 'error') {
        errors.push(message.text());
      }
    });
    const stylesheet = page.waitForResponse(response => checkoutCss.test(new URL(response.url()).pathname));
    const checkoutScript = page.waitForResponse(response =>
      /\/Loki_FieldComponents\/js\/alpine-mask\.min\.js$/.test(new URL(response.url()).pathname)
    );

    await setupCheckout(page, context, withTheme(config, theme, {
      config: {'loki_checkout/fields/enable_same_as_billing': 1},
    }));

    await getShippingAsBillingCheckbox(page).uncheck();
    await expect(new Field(page, 'billing.firstname').getLocator()).toBeVisible();
    expect(errors, 'Browser console errors').toEqual([]);

    const [css, js] = await Promise.all([stylesheet, checkoutScript]);
    expect(css.ok(), css.url()).toBeTruthy();
    expect(js.ok(), js.url()).toBeTruthy();
    if (theme === 'Magento/luma') {
      expect(await css.text(), 'Checkout rules in the loaded stylesheet').toContain('.loki-checkout');
    }
  });
});
