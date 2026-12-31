import {Field} from '@loki-checkout/checkout-objects';
import {setupCheckout} from '@loki/setup-checkout';
import {test, expect} from '@loki/test';
import coreConfig from '@loki-checkout/config';
import merge from '@loki/util/merge';
import {configure, waitForLokiAjax} from './helpers/core-objects';

const vatIdConfig = merge(coreConfig, {
  profile: 'netherlands',
  config: {
    'customer/address/taxvat_show': '',
    'customer/create_account/vat_frontend_visibility': 1,
    'loki_checkout/fields/enable_vat_id_only_for_company': 0,
  }
});

test.describe('VAT ID', function () {
  test.afterEach(async function () {
    await configure({config: {'customer/create_account/vat_frontend_visibility': 0}});
  });

  test('should keep the VAT ID with only storefront VAT visibility enabled', async function ({page, context}) {
    await setupCheckout(page, context, vatIdConfig);

    const field = new Field(page, 'shipping.vat_id');
    await expect(field.getLocator()).toBeVisible();
    await waitForLokiAjax(page, async () => {
      await field.fill('NL000000000B00');
      await field.getLocator().blur();
    });

    await page.reload();

    await expect(field.getLocator()).toHaveValue('NL000000000B00');
  });

  test('should hide the VAT ID when both settings are off', async function ({page, context}) {
    await setupCheckout(page, context, merge(vatIdConfig, {
      config: {'customer/create_account/vat_frontend_visibility': 0}
    }));

    await expect(new Field(page, 'shipping.firstname').getLocator()).toBeVisible();
    await expect(new Field(page, 'shipping.vat_id').getLocator()).toHaveCount(0);
  });
});
