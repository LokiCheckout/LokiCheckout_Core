import {setupCheckout} from '@loki/setup-checkout';
import {expect, test} from '@loki/test';
import {PaymentMethod, waitForLokiAjaxIdle} from '@loki-checkout/checkout-objects';
import config, {withTheme} from './config/config';
import {getPlaceOrderButton, getShippingForwardButton, skipIfThemeIsMissing} from './helpers/core-objects';

test.use({viewport: {width: 1280, height: 960}});

for (const theme of ['Hersir/luma', 'Loki/hyva-dev']) {
  for (const layout of ['default', 'onestep']) {
    testReflow(theme, layout);
  }
}

function testReflow(theme: string, layout: string) {
  test(`${layout} checkout reflows when the desktop viewport shrinks (${theme})`, async ({page, context}) => {
    await skipIfThemeIsMissing(page, test, theme);
    await setupCheckout(page, context, withTheme(config, theme, {
      profile: 'netherlands',
      config: {'loki_checkout/general/theme': layout},
    }));

    const closeMessage = page.getByRole('button', {name: 'Close message'});
    if (await closeMessage.isVisible()) {
      await closeMessage.click();
    }
    await page.locator('#loki-checkout-dev-profiles-profile-switcher').evaluateAll(elements => {
      elements.forEach(element => element.remove());
    });

    const sidebar = page.locator('.loki-checkout aside');
    const checkReflow = async () => {
      await waitForLokiAjaxIdle(page);
      await expect(sidebar).toBeVisible();
      for (const width of [1280, 800, 640, 320]) {
        await page.setViewportSize({width, height: width * 0.75});
        const bounds = await sidebar.evaluate(element => {
          const summary = element.getBoundingClientRect();
          const steps = element.previousElementSibling!.getBoundingClientRect();
          return {
            overflow: document.documentElement.scrollWidth > document.documentElement.clientWidth,
            stacked: summary.top >= steps.bottom && Math.abs(summary.width - steps.width) < 1,
            wide: summary.left >= steps.right && steps.width > summary.width,
          };
        });
        expect.soft(bounds, `${layout} at ${width}px`).toEqual({
          overflow: false, stacked: width < 1024, wide: width >= 1024,
        });
      }
    };

    await checkReflow();
    if (layout === 'default') {
      await getShippingForwardButton(page).click();
      await expect(page).toHaveURL(/#billing$/);
      await checkReflow();
    }
    await new PaymentMethod(page, 'checkmo').select();
    await waitForLokiAjaxIdle(page);
    await getPlaceOrderButton(page).click({trial: true, timeout: 5000});
  });
}
