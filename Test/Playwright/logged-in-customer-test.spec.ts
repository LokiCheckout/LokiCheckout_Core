import {ShippingMethod} from '@loki-checkout/checkout-objects';
import {setupCheckout} from '@loki/setup-checkout';
import {test, expect} from '@loki/test';
import {Page} from '@playwright/test';
import config, {THEMES, withTheme} from './config/config';
import {configure, skipIfThemeIsMissing} from './helpers/core-objects';

for (const theme of THEMES) test.describe(`logged-in customer (${theme})`, function () {
  test.beforeEach(async ({page}) => skipIfThemeIsMissing(page, test, theme));

  test('login via AJAX', async function({page, context})  {
    await setupCheckout(page, context, withTheme(config, theme, {customer: {login: true}}));

    await expect(page.locator('#loki-checkout-login')).toContainText('You are logged in as');
  });

  test('modal login', async function({page, context})  {
    await setupCheckout(page, context, withTheme(config, theme));

    await loginViaModal(page);

    await expect(page.locator('#loki-checkout-login')).toContainText(/You are logged in as/);
  });

  test('keeps updating after a modal login', async function ({page, context}) {
    await setupCheckout(page, context, withTheme(config, theme, {
      config: {
        'carriers/flatrate/active': 1,
        'carriers/flatrate/price': 5,
        'carriers/flatrate/type': 'O',
        'carriers/freeshipping/active': 1,
        'carriers/freeshipping/free_shipping_subtotal': 0,
      },
    }));

    try {
      const flatRate = new ShippingMethod(page, 'flatrate_flatrate');
      const freeShipping = new ShippingMethod(page, 'freeshipping_freeshipping');
      const shippingTotal = page.locator('dt:has-text("Shipping & Handling") + dd');

      await flatRate.select();
      await expect(shippingTotal).toContainText('5.00');
      await loginViaModal(page);

      // The quote of the customer may already hold a shipping method, so pick the one that triggers an update
      const [method, total] = await freeShipping.getLocator().isChecked()
        ? [flatRate, '5.00']
        : [freeShipping, '0.00'];

      // The login invalidates the AJAX signature of the open page, so the next update reloads it
      const stale = page.waitForResponse(response => isUpdate(response.url()) && response.status() === 409);
      const reloaded = page.waitForEvent('load');
      // Not using select(), because the reload destroys the page context that it waits on
      await method.getLocator().check();
      await stale;
      await reloaded;

      await expect(page.locator('#loki-checkout-login')).toContainText(/You are logged in as/);
      await method.select();
      await expect(shippingTotal).toContainText(total);
    } finally {
      await configure(withTheme({}, theme, {
        config: {
          'carriers/freeshipping/active': 0,
          'carriers/freeshipping/free_shipping_subtotal': 0,
          'carriers/flatrate/type': 'I',
        },
      }));
    }
  });
});

const isUpdate = (url: string) => url.includes('/loki_components/index/html');

async function loginViaModal(page: Page) {
  await page.locator('#loki-checkout-login-form-button').click();

  const modal = page.locator('#loki-checkout-login-form-modal');
  await expect(modal).toBeVisible();

  await page.locator('#loki-checkout-login-form-inner-email').fill('playwright@loki-checkout.com');
  await page.locator('#loki-checkout-login-form-inner-password').fill('P@ssw0rd1234');

  const button = page.locator('#loki-checkout-login-form-inner-button');
  await expect(button).toBeEnabled();
  await button.click();

  await page.waitForSelector('#loki-checkout-login-form-inner-button', { state: 'detached' });
  await expect(modal).toHaveCount(0);
}

