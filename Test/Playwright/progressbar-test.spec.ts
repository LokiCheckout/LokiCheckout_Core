import {setupCheckout} from '@loki/setup-checkout';
import {test, expect} from '@loki/test';
import config, {THEMES, withTheme} from './config/config';
import {getPlaceOrderButton, getProgressBarStep, getShippingForwardButton, skipIfThemeIsMissing} from './helpers/core-objects';

for (const theme of THEMES) test.describe(`Checkout progress bar (${theme})`, function () {
  test.beforeEach(async ({page}) => skipIfThemeIsMissing(page, test, theme));

  test('moves the current-step indicator and can return to a completed step', async function ({page, context}) {
    await setupCheckout(page, context, withTheme(config, theme, {
      config: {'loki_checkout/general/theme': 'default'},
    }));

    const currentStep = page.locator('nav[aria-label="Pagination"] li[aria-current="step"]');
    await expect(currentStep).toHaveText('Shipping');

    await getShippingForwardButton(page).click();
    await expect(page).toHaveURL(/#billing$/);
    await expect(getPlaceOrderButton(page)).toBeVisible();
    await expect(currentStep).toHaveText('Review & Payments');

    await getProgressBarStep(page, 'shipping').click();
    await expect(getShippingForwardButton(page)).toBeVisible();
    await expect(currentStep).toHaveText('Shipping');
  });
});
