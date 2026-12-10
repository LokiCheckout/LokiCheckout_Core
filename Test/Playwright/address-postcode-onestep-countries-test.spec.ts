import {Field} from '@loki-checkout/checkout-objects';
import {setupCheckout} from '@loki/setup-checkout';
import {test, expect} from '@loki/test';
import coreConfig from '@loki-checkout/config';
import merge from '@loki/util/merge';
import type {Page} from '@playwright/test';
import {getShippingAsBillingCheckbox, waitForLokiAjax} from './helpers/core-objects';

const onestepConfig = merge(coreConfig, {
  profile: 'netherlands',
  config: {
    'loki_checkout/general/theme': 'onestep',
    'loki_checkout/fields/enable_same_as_billing': 1,
  }
});

async function setupDifferentCountries(page: Page) {
  const checkbox = getShippingAsBillingCheckbox(page);
  await waitForLokiAjax(page, () => checkbox.uncheck());
  await expect(new Field(page, 'billing.postcode').getLocator()).toBeVisible();

  await new Field(page, 'shipping.country_id').fill('NL');
  await new Field(page, 'billing.country_id').fill('BE');
}

test.describe('Postcode validation in the onestep skin', function () {
  test('should validate the billing postcode against the billing country', async function ({page, context}) {
    await setupCheckout(page, context, onestepConfig);
    await setupDifferentCountries(page);

    const billingPostcode = new Field(page, 'billing.postcode');
    await billingPostcode.fill('1000');
    await expect(billingPostcode.getLocator()).not.toHaveAttribute('aria-invalid', 'true');

    await billingPostcode.fill('1234 AB');
    await expect(billingPostcode.getLocator()).toHaveAttribute('aria-invalid', 'true');
    await expect(page.locator('#loki-checkout-billing-address-postcode-messages')).toContainText('Not a valid postcode');
  });

  test('should validate the shipping postcode against the shipping country', async function ({page, context}) {
    await setupCheckout(page, context, onestepConfig);
    await setupDifferentCountries(page);

    const shippingPostcode = new Field(page, 'shipping.postcode');
    await shippingPostcode.fill('1234 AB');
    await expect(shippingPostcode.getLocator()).not.toHaveAttribute('aria-invalid', 'true');

    await shippingPostcode.fill('1000');
    await expect(shippingPostcode.getLocator()).toHaveAttribute('aria-invalid', 'true');
    await expect(page.locator('#loki-checkout-shipping-address-postcode-messages')).toContainText('Not a valid postcode');
  });
});
