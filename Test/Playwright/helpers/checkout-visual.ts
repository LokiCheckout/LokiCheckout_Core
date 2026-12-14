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
  await expect(page.locator('.loki-checkout')).toHaveScreenshot(`${name}.png`, {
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
            config: {'loki_checkout/general/theme': skin},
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
