import {setupCheckout} from '@loki/setup-checkout';
import {test, expect} from '@loki/test';
import config, {THEMES, withTheme} from './config/config';
import {skipIfThemeIsMissing} from './helpers/core-objects';

for (const theme of THEMES) test.describe(`logged-in customer (${theme})`, function () {
  test.beforeEach(async ({page}) => skipIfThemeIsMissing(page, test, theme));

  test('login via AJAX', async function({page, context})  {
    await setupCheckout(page, context, withTheme(config, theme, {customer: {login: true}}));

    await expect(page.locator('#loki-checkout-login')).toContainText('You are logged in as');
  });

  test('modal login', async function({page, context})  {
    await setupCheckout(page, context, withTheme(config, theme));

    await page.locator('#loki-checkout-login-form-button').click();

    const modal = page.locator('#loki-checkout-login-form-modal');
    await expect(modal).toHaveAccessibleName('Sign In');

    await page.locator('#loki-checkout-login-form-inner-email').fill('playwright@loki-checkout.com');
    await page.locator('#loki-checkout-login-form-inner-password').fill('P@ssw0rd1234');

    const button = page.locator('#loki-checkout-login-form-inner-button');
    await expect(button).toBeEnabled();
    await button.click();

    await page.waitForSelector('#loki-checkout-login-form-inner-button', { state: 'detached' });
    await expect(modal).toHaveCount(0);

    await expect(page.locator('#loki-checkout-login')).toContainText(/You are logged in as/);
  });
});
