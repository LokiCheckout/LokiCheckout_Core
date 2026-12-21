import {PaymentMethod, PlaceOrderButton, ShippingMethod, SuccessPage} from '@loki-checkout/checkout-objects';
import {setupCheckout} from '@loki/setup-checkout';
import {test, expect} from '@loki/test';
import config, {THEMES, withTheme} from './config/config';
import {skipIfThemeIsMissing} from './helpers/core-objects';
import type {Locator, Page} from '@playwright/test';

const agreementTitle = 'Agree to terms and conditions';

const agreementConfig = {
  profile: 'netherlands',
  agreement: {
    title: agreementTitle,
    text: 'Actual terms and conditions',
  },
  config: {
    'checkout/options/enable_agreements': 1,
  }
};

function getAgreementCheckbox(page: Page): Locator {
  return page
    .locator('[x-data="LokiCheckoutAgreementComponent"]')
    .filter({hasText: agreementTitle})
    .locator('input[type="checkbox"]');
}

async function waitForLokiAjax(page: Page, action: () => Promise<void>) {
  const response = page.waitForResponse(/loki_components\/index\/html/);
  await action();
  await response;
  await expect((new PlaceOrderButton(page)).getLocator()).not.toHaveAttribute('disabled');
}

async function prepareCheckout(page: Page) {
  await (new ShippingMethod(page, 'flatrate_flatrate')).select();
  await waitForLokiAjax(page, () => (new PaymentMethod(page, 'checkmo')).select());
}

for (const theme of THEMES) test.describe(`Terms and conditions (${theme})`, function () {
  test.beforeEach(async ({page}) => skipIfThemeIsMissing(page, test, theme));

  test('should render the terms and conditions checkbox unchecked', async function ({page, context}) {
    await setupCheckout(page, context, withTheme(config, theme, agreementConfig));

    const agreementCheckbox = getAgreementCheckbox(page);
    await expect(agreementCheckbox).toBeVisible();
    await expect(agreementCheckbox).not.toBeChecked();
  });

  test('should let shoppers read the agreement without accepting it', async function ({page, context}) {
    await setupCheckout(page, context, withTheme(config, theme, agreementConfig));

    const agreement = page.locator('[x-data="LokiCheckoutAgreementComponent"]').filter({hasText: agreementTitle});
    const checkbox = getAgreementCheckbox(page);
    const dialog = agreement.locator('dialog');
    await expect(dialog).toBeHidden();

    await agreement.getByText('View terms', {exact: true}).click();
    await expect(dialog).toBeVisible();
    await expect(dialog).toContainText(agreementConfig.agreement.text);
    await dialog.getByRole('button', {name: 'Close', exact: true}).click();

    await expect(dialog).toBeHidden();
    await expect(checkbox).not.toBeChecked();
  });

  test('should not allow me to finalize the checkout without agreeing to the terms', async function ({page, context}) {
    await setupCheckout(page, context, withTheme(config, theme, agreementConfig));
    await prepareCheckout(page);

    const agreementCheckbox = getAgreementCheckbox(page);
    await expect(agreementCheckbox).toBeVisible();
    if (await agreementCheckbox.isChecked()) {
      await waitForLokiAjax(page, () => agreementCheckbox.uncheck());
    }

    await expect(agreementCheckbox).not.toBeChecked();

    const placeOrderButton = (new PlaceOrderButton(page)).getLocator();
    await placeOrderButton.click({force: true});

    const reachedSuccessPage = await page
      .waitForURL(/checkout\/onepage\/success/, {timeout: 10000})
      .then(() => true)
      .catch(() => false);

    expect(reachedSuccessPage, 'Order was placed without agreeing to the terms').toBe(false);
    await expect(placeOrderButton).toHaveAttribute('aria-disabled', 'true');
  });

  test('should reject the order server-side without agreeing to the terms', async function ({page, context}) {
    await setupCheckout(page, context, withTheme(config, theme, agreementConfig));
    await prepareCheckout(page);

    await expect(getAgreementCheckbox(page)).not.toBeChecked();

    // Bypass the client-side validation by posting the place order component directly
    const navigation = page.waitForEvent('framenavigated', {timeout: 15000});
    await page.evaluate(() => {
      const button = document.querySelector('#loki-checkout-steps-billing-forward-button');
      const component = (window as any).Alpine.$data(button!.closest('[x-data]'));
      component.post();
    });
    await navigation;
    await page.waitForLoadState();

    await new SuccessPage(page).expectNotToBeLoaded();
    await expect(page).toHaveURL(/\/checkout\/?(#.*)?$/);
    await expect(page.getByText(/the order wasn't placed.*agree to the terms and conditions/i)).toBeVisible();
  });

  test('should allow me to finalize the checkout when agreeing to the terms', async function ({page, context}) {
    await setupCheckout(page, context, withTheme(config, theme, agreementConfig));
    await prepareCheckout(page);

    const agreementCheckbox = getAgreementCheckbox(page);
    await expect(agreementCheckbox).toBeVisible();
    if (!(await agreementCheckbox.isChecked())) {
      await waitForLokiAjax(page, () => agreementCheckbox.check());
    }

    await expect(agreementCheckbox).toBeChecked();

    const placeOrderButton = new PlaceOrderButton(page);
    await placeOrderButton.click();

    await new SuccessPage(page).expectToBeLoaded();
  });
});
