import {PaymentMethod, waitForLokiAjaxIdle} from '@loki-checkout/checkout-objects';
import {setupCheckout} from '@loki/setup-checkout';
import {expect, test} from '@loki/test';
import type {Page} from '@playwright/test';
import config, {withTheme} from '../config/config';
import {getPlaceOrderButton, getShippingForwardButton} from './core-objects';

const viewports = {
  desktop: {width: 1440, height: 900},
  mobile: {width: 390, height: 844},
};

async function compareCheckout(page: Page, name: string) {
  await waitForLokiAjaxIdle(page);
  await page.evaluate(async () => { await document.fonts.ready; });
  const snapshot = process.env.CI === 'true' ? `ci-${name}.png` : `${name}.png`;
  await expect(page.locator('.loki-checkout')).toHaveScreenshot(snapshot, {
    animations: 'disabled',
  });
}

export function checkoutVisualTests(theme: string) {
  for (const [device, viewport] of Object.entries(viewports)) {
    test.describe(`${theme} checkout (${device})`, () => {
      test.use({viewport});

      for (const skin of ['default', 'onestep']) {
        test(skin, async ({page, context}) => {
          await setupCheckout(page, context, withTheme(config, theme, {
            profile: 'netherlands',
            config: {
              'loki_checkout/general/theme': skin,
              'loki_checkout/fields/hide_region_when_optional': 0,
              'loki_checkout/fields/enable_same_as_billing': 1,
              'loki_field_components/fields/use_required_block': process.env.CI === 'true' && theme === 'Magento/luma' ? 1 : 0,
              'customer/address/middlename_show': 1,
              'customer/address/fax_show': 'opt',
              'customer/address/taxvat_show': 'opt',
              'currency/options/default': 'EUR',
              'currency/options/allow': 'EUR',
              'payment/checkmo/active': 1,
              'payment/banktransfer/active': 1,
              'payment/cashondelivery/active': 1,
            },
          }));

          await page.locator('select[name="profile_switcher"]').evaluateAll(elements => {
            for (const element of elements) element.setAttribute('hidden', '');
          });
          const closeMessage = page.getByRole('button', {name: 'Close message'});
          await closeMessage.click();
          await expect(closeMessage).toBeHidden();

          const forward = getShippingForwardButton(page);
          if (skin === 'default') {
            await expect(forward).toBeVisible();
            await expect(forward).not.toHaveAttribute('aria-disabled', 'true');
            await compareCheckout(page, `${device}-shipping`);
            await forward.click();
            await expect(page).toHaveURL(/#billing$/);
          }

          await expect(forward).toHaveCount(0);
          await expect(new PaymentMethod(page, 'checkmo').getLocator()).toBeVisible();
          await expect(getPlaceOrderButton(page)).toBeVisible();
          await compareCheckout(page, `${device}-${skin === 'default' ? 'billing' : 'onestep'}`);
        });
      }
    });
  }
}
