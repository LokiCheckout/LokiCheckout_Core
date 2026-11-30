import {setupCheckout} from '@loki/setup-checkout';
import {test, expect} from '@loki/test';
import config, {THEMES, withTheme} from './config/config';
import {skipIfThemeIsMissing} from './helpers/core-objects';

for (const theme of THEMES) test.describe(`Saved shipping addresses (${theme})`, function () {
  test.beforeEach(async ({page}) => skipIfThemeIsMissing(page, test, theme));

  test('keeps a different saved address selected after a reload', async function ({page, context}) {
    await setupCheckout(page, context, withTheme(config, theme, {
      customer: {login: true},
    }));

    const address = page.getByRole('combobox', {name: 'Select your Shipping Address'});
    await expect(address).toBeEnabled();
    await expect(address).toHaveValue(/^[1-9]\d*$/);
    const originalAddress = await address.inputValue();
    const options = await address.locator('option').evaluateAll(nodes =>
      nodes.map(node => (node as HTMLOptionElement).value)
    );
    const otherAddressId = options.find(value => /^[1-9]\d*$/.test(value) && value !== originalAddress);
    expect(otherAddressId, 'A second saved shipping address').toBeDefined();

    const saved = page.waitForResponse(response =>
      /loki_components\/index\/html/.test(response.url()) &&
      (response.request().postData() ?? '').includes('loki-checkout.shipping.address.select')
    );
    await address.selectOption(otherAddressId!);
    expect((await saved).ok()).toBeTruthy();

    await page.reload();
    await expect(address).toHaveValue(otherAddressId!);
  });
});
