import {Field} from '@loki-checkout/checkout-objects';
import {setupCheckout} from '@loki/setup-checkout';
import {test, expect} from '@loki/test';
import config, {THEMES, withTheme} from './config/config';
import {getShippingAsBillingCheckbox, skipIfThemeIsMissing} from './helpers/core-objects';

for (const theme of THEMES) test.describe(`Same billing and shipping address (${theme})`, function () {
  test.beforeEach(async ({page}) => skipIfThemeIsMissing(page, test, theme));

  test('shows and hides the separate billing form without changing shipping details', async function ({page, context}) {
    await setupCheckout(page, context, withTheme(config, theme, {
      config: {'loki_checkout/fields/enable_same_as_billing': 1},
    }));

    const checkbox = getShippingAsBillingCheckbox(page);
    const billingName = new Field(page, 'billing.firstname').getLocator();
    const shippingName = new Field(page, 'shipping.firstname').getLocator();
    const originalName = await shippingName.inputValue();
    expect(originalName).not.toBe('');
    await expect(checkbox).toBeChecked();
    await expect(billingName).toHaveCount(0);

    await checkbox.uncheck();
    await expect(checkbox).not.toBeChecked();
    await expect(billingName).toBeVisible();

    await checkbox.check();
    await expect(checkbox).toBeChecked();
    await expect(billingName).toHaveCount(0);
    await expect(shippingName).toHaveValue(originalName);
  });
});
