import {bootstrapFormKey, harnessUrl, postAction} from '@loki/helper/request';
import {expect, request as apiRequest, type APIRequestContext, type Locator, type Page} from '@playwright/test';

async function withHarness<T>(callback: (request: APIRequestContext, formKey: string) => Promise<T>): Promise<T> {
  const request = await apiRequest.newContext({ignoreHTTPSErrors: true});
  try {
    return await callback(request, await bootstrapFormKey(request));
  } finally {
    await request.dispose();
  }
}

/**
 * Skips the current test when a theme is not installed (like Hyvä in the GitLab CI image).
 * The harness answers a missing theme with a generic HTTP 500, so Magento/luma is used to rule out a broken harness.
 */
export async function skipIfThemeIsMissing(page: Page, test, theme: string) {
  if (theme === 'Magento/luma') {
    return;
  }

  const missing = await withHarness(async (request, formKey) => {
    const setTheme = async (code: string) => (await request.post(harnessUrl('configure'), {
      form: {token: getToken(), form_key: formKey, config: JSON.stringify({theme: code})},
      maxRedirects: 0,
    })).status();

    const status = await setTheme(theme);
    if (status === 200) {
      return false;
    }

    expect(status, 'Status when selecting theme "' + theme + '"').toBe(500);
    expect(await setTheme('Magento/luma'), 'Status when selecting theme "Magento/luma"').toBe(200);

    return true;
  });

  test.skip(missing, 'Theme "' + theme + '" is not installed');
}

export function getToken(): string {
  const token = process.env.TEST_TOKEN;
  if (!token) {
    throw new Error('TEST_TOKEN is not set');
  }

  return token;
}

export async function configure(config: object) {
  await withHarness((request, formKey) => postAction(request, 'configure', config, formKey));
}

export async function addToCart(page: Page, config: object) {
  const formKey = await bootstrapFormKey(page.request);
  await postAction(page.request, 'addtocart', config, formKey);
}

export async function waitForLokiAjax(page: Page, action: () => Promise<void>) {
  const ajaxDone = page.evaluate(() => new Promise(resolve => {
    document.addEventListener('loki-components.ajax.done', resolve, {once: true});
    setTimeout(resolve, 10000);
  }));

  await action();
  await ajaxDone;
}

export function getShippingAsBillingCheckbox(page: Page): Locator {
  return page.locator('#loki-checkout-billing-address-shipping-as-billing-field');
}

export function getShippingForwardButton(page: Page): Locator {
  return page.locator('#loki-checkout-steps-shipping-forward-button');
}

export function getBillingBackwardButton(page: Page): Locator {
  return page.locator('#loki-checkout-steps-billing-backward-button');
}

export function getPlaceOrderButton(page: Page): Locator {
  return page.locator('#loki-checkout-steps-billing-forward-button');
}

export function getProgressBarStep(page: Page, stepCode: string): Locator {
  return page.locator('nav[aria-label="Pagination"] button[data-step="' + stepCode + '"]');
}

export async function getFormKey(page: Page): Promise<string> {
  const formKey = (await page.context().cookies()).find(cookie => cookie.name === 'form_key')?.value;
  expect(formKey, 'form_key cookie').toBeTruthy();

  return formKey as string;
}
