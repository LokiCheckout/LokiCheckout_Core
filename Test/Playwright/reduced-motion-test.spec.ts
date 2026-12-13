import {setupCheckout} from '@loki/setup-checkout';
import {test, expect} from '@loki/test';
import config, {THEMES, withTheme} from './config/config';
import {getShippingForwardButton, skipIfThemeIsMissing} from './helpers/core-objects';

for (const theme of ['Hersir/luma', 'Loki/hyva-dev']) test.describe(`Checkout motion styles (${theme})`, function () {
  test.beforeEach(async ({page}) => skipIfThemeIsMissing(page, test, theme));

  for (const reducedMotion of ['reduce', 'no-preference'] as const) {
    test(`respects ${reducedMotion}`, async function ({page, context}) {
      await page.emulateMedia({reducedMotion});
      await setupCheckout(page, context, withTheme(config, theme, {
        config: {'loki_checkout/general/theme': 'default'},
      }));

      const button = getShippingForwardButton(page);
      await expect(button).toBeVisible();
      const reduced = reducedMotion === 'reduce';
      const spinner = button.locator('span[x-show="loading"]');
      await spinner.evaluate(element => {
        (window as any).Alpine.$data(element).loading = true;
      });
      await expect(spinner).toBeVisible();
      await expect(page.locator('#loki-checkout')).toHaveAttribute('aria-busy', 'true');
      await expect(spinner).toHaveCSS('animation-name', reduced ? 'none' : 'spin');

      const tooltip = await page.evaluate(() => {
        const element = document.createElement('div');
        element.className = 'tooltip-element';
        document.body.append(element);
        const duration = getComputedStyle(element).transitionDuration;
        element.remove();
        return duration;
      });
      expect(tooltip).toBe(reduced ? '0s' : '0.5s');
    });
  }
});

for (const theme of THEMES) test.describe(`Checkout step scrolling (${theme})`, function () {
  test.beforeEach(async ({page}) => skipIfThemeIsMissing(page, test, theme));

  for (const reducedMotion of ['reduce', 'no-preference'] as const) {
    test(`respects ${reducedMotion}`, async function ({page, context}) {
      await page.emulateMedia({reducedMotion});
      await setupCheckout(page, context, withTheme(config, theme, {
        config: {'loki_checkout/general/theme': 'default'},
      }));
      const reduced = reducedMotion === 'reduce';
      const button = getShippingForwardButton(page);
      await expect(button).toBeVisible();
      await page.evaluate(() => {
        document.documentElement.style.scrollBehavior = 'smooth';
        window.scrollTo = new Proxy(window.scrollTo, {
          apply(target, receiver, args) {
            if (args[0]?.top === 0 || args[1] === 0) {
              document.documentElement.dataset.scrollMode = args[0]?.behavior ?? 'auto';
            }
            return Reflect.apply(target, receiver, args);
          },
        });
      });
      await button.click();
      await expect(page).toHaveURL(/#billing$/);
      await expect(page.locator('html')).toHaveAttribute('data-scroll-mode', reduced ? 'instant' : 'auto');
    });
  }
});
