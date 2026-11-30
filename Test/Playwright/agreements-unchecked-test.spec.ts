import {setupCheckout} from '@loki/setup-checkout';
import {test, expect} from '@loki/test';
import config, {THEMES, withTheme} from './config/config';
import {skipIfThemeIsMissing} from './helpers/core-objects';

for (const theme of THEMES) test.describe(`Active checkout agreements (${theme})`, function () {
  test.beforeEach(async ({page}) => skipIfThemeIsMissing(page, test, theme));

  test('requires explicit acceptance of an active agreement', async function ({page, context}) {
    const title = 'Agree to terms and conditions';
    const component = '[x-data="LokiCheckoutAgreementComponent"]';
    const checkoutResponse = page.waitForResponse(response =>
      response.request().isNavigationRequest() && /\/checkout\/?$/.test(new URL(response.url()).pathname)
    );

    await setupCheckout(page, context, withTheme(config, theme, {
      agreement: {title, text: 'Actual terms and conditions'},
      config: {'checkout/options/enable_agreements': 1},
    }));

    const checkbox = page.locator(component)
      .filter({hasText: title}).locator('input[type="checkbox"]');
    await expect(checkbox).toBeVisible();
    await expect(checkbox).not.toBeChecked();

    const html = await (await checkoutResponse).text();
    const initialChecked = await page.evaluate(({html, component, title}) => {
      const document = new DOMParser().parseFromString(html, 'text/html');
      const agreement = Array.from(document.querySelectorAll(component))
        .find(element => element.textContent?.includes(title));
      return agreement?.querySelector<HTMLInputElement>('input[type="checkbox"]')?.defaultChecked;
    }, {html, component, title});
    expect(initialChecked, 'Server-rendered agreement checkbox').toBe(false);
  });
});
