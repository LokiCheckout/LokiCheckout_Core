import {setupCheckout} from '@loki/setup-checkout';
import {test, expect} from '@loki/test';
import config, {THEMES, withTheme} from './config/config';
import {skipIfThemeIsMissing} from './helpers/core-objects';

for (const theme of THEMES) test.describe(`Base test (${theme})`, function () {
  test.beforeEach(async ({page}) => skipIfThemeIsMissing(page, test, theme));

  test('base checks for default skin', async function ({page, context}) {
    await setupCheckout(page, context, withTheme(config, theme, {
      config: {
        'loki_checkout/general/theme': 'default',
      }
    }));

    await expect(page.locator('#loki-checkout')).toBeVisible();
    await expect(page.locator('#loki-checkout')).toHaveCount(1);
  });

  test('base checks for onestep skin', async function ({page, context}) {
    await setupCheckout(page, context, withTheme(config, theme, {
      config: {
        'loki_checkout/general/theme': 'onestep',
      }
    }));

    await expect(page.locator('#loki-checkout')).toBeVisible();
    await expect(page.locator('#loki-checkout')).toHaveCount(1);
  });
});
