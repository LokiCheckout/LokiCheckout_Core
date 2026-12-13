import {Field, PaymentMethod, PlaceOrderButton, ShippingMethod, SuccessPage, waitForLokiAjaxIdle} from '@loki-checkout/checkout-objects';
import {stopBeforeLiveTest} from '@loki/helper/env';
import {setupCheckout} from '@loki/setup-checkout';
import {expect, test} from '@loki/test';
import config, {THEMES, withTheme} from './config/config';
import {configure} from './helpers/core-objects';

function observeLayout() {
  if (!/^\/checkout\/?$/.test(location.pathname)) return;
  performance.setResourceTimingBufferSize(2000);
  let start = -Infinity, last = -Infinity, score = 0, peak = 0;
  const record = (entries: PerformanceEntry[]) => {
    for (const entry of entries as (PerformanceEntry & {hadRecentInput: boolean, value: number})[]) {
      if (entry.hadRecentInput) continue;
      if (entry.startTime - last >= 1000 || entry.startTime - start >= 5000) {
        start = entry.startTime;
        score = 0;
      }
      score += entry.value;
      last = entry.startTime;
      peak = Math.max(peak, score);
    }
  };
  const observer = new PerformanceObserver(list => record(list.getEntries()));
  observer.observe({type: 'layout-shift', buffered: true});
  addEventListener('pagehide', () => {
    record(observer.takeRecords());
    sessionStorage.setItem('checkoutCLS', String(peak));
  });
}

if (process.env.CHECKOUT_BENCHMARK === '1') {
  test.describe.configure({mode: 'serial', retries: 0});
  for (const theme of THEMES) for (let run = 0; run <= 5; run++) {
    test(`benchmark ${theme} run ${run}`, async ({page, context, browser}) => {
      await page.addInitScript(observeLayout);
      await page.setExtraHTTPHeaders({'X-Checkout-Benchmark': '1'});
      const initial = {requests: 0, ajax: 0, collections: 0, flatRate: 0};
      const completion = {...initial};
      let phase = initial;
      page.on('request', request => {
        if (new URL(request.url()).pathname.startsWith('/loki_functional_tests/')) return;
        phase.requests++;
        if (['xhr', 'fetch'].includes(request.resourceType())) phase.ajax++;
      });
      page.on('response', response => {
        if (new URL(response.url()).pathname.startsWith('/loki_functional_tests/')) return;
        phase.collections += Number(response.headers()['x-rate-collections'] ?? 0);
        phase.flatRate += Number(response.headers()['x-flat-rate-calls'] ?? 0);
      });
      await setupCheckout(page, context, withTheme(config, theme, {
        config: {
          'loki_checkout/shipping/select_default_shipping_method': 0,
          'loki_checkout/billing/select_default_payment_method': 0,
        },
      }));
      await expect(new Field(page, 'customer.email').getLocator()).toBeVisible();
      await page.waitForLoadState('networkidle');
      const assets = await page.evaluate(theme => {
        const entries = performance.getEntriesByType('resource') as PerformanceResourceTiming[];
        const sizes = (suffix: string) => {
          const files = entries.filter(entry => new URL(entry.name).pathname.endsWith(suffix));
          return {
            files: files.length,
            transfer: files.reduce((total, entry) => total + entry.transferSize, 0),
            decoded: files.reduce((total, entry) => total + entry.decodedBodySize, 0),
          };
        };
        const inlineBytes = (selector: string) => Array.from(document.querySelectorAll(selector))
          .reduce((sum, node) => sum + new TextEncoder().encode(node.textContent ?? '').length, 0);
        return {
          js: sizes('.js'), css: sizes('.css'),
          inlineScripts: inlineBytes('script:not([src])'), inlineStyles: inlineBytes('style'),
          themeLoaded: entries.some(entry => entry.name.includes(`/${theme}/`)),
          supportsCLS: PerformanceObserver.supportedEntryTypes.includes('layout-shift'),
        };
      }, theme);
      expect(assets.themeLoaded, `Expected ${theme} assets`).toBeTruthy();
      expect(assets.supportsCLS).toBeTruthy();
      expect(assets.js.decoded).toBeGreaterThan(0);
      expect(assets.css.decoded).toBeGreaterThan(0);
      phase = completion;
      const ms: Record<string, number> = {};
      async function time(name: string, action: () => Promise<unknown>) {
        const start = performance.now();
        await action();
        ms[name] = Math.round(performance.now() - start);
      }
      for (const [name, value] of Object.entries({
        'customer.email': 'jane@example.com', 'shipping.firstname': 'Jane', 'shipping.lastname': 'Doe',
        'shipping.company': 'Yireo', 'shipping.city': 'Baarn', 'shipping.street0': 'Amalialaan',
        'shipping.street1': '126', 'shipping.telephone': '0123456789',
      })) {
        await time(name, async () => {
          const field = new Field(page, name);
          await field.fill(value);
          await field.expectValue(value);
          await waitForLokiAjaxIdle(page);
        });
      }
      const shipping = new ShippingMethod(page, 'flatrate_flatrate');
      const payment = new PaymentMethod(page, 'checkmo');
      const shippingSelected = await shipping.getLocator().isChecked();
      await time('shipping', () => shipping.select());
      const paymentSelected = await payment.getLocator().isChecked();
      await time('payment', () => payment.select());
      await waitForLokiAjaxIdle(page);
      const button = new PlaceOrderButton(page);
      await expect(button.getLocator()).toBeEnabled();
      expect(initial.collections + completion.collections, 'Install the rate counter fixture').toBeGreaterThan(0);
      expect(initial.flatRate + completion.flatRate).toBeGreaterThan(0);
      if (stopBeforeLiveTest(test)) return;
      const beforeSubmit = completion.requests;
      await time('order', async () => {
        await button.click();
        await new SuccessPage(page).expectToBeLoaded();
      });
      await page.waitForLoadState('networkidle');
      expect(await page.evaluate(theme => performance.getEntriesByType('resource')
        .some(entry => entry.name.includes(`/${theme}/`)), theme), `Expected ${theme} confirmation`).toBeTruthy();
      const cls = await page.evaluate(() => sessionStorage.getItem('checkoutCLS'));
      expect(cls).not.toBeNull();
      console.log('BENCHMARK ' + JSON.stringify({
        theme, run, browser: browser.version(), assets, initial, completion, shippingSelected, paymentSelected,
        submit: completion.requests - beforeSubmit, cls: Number(cls), ms,
      }));
    });
  }

  for (const theme of THEMES) for (let run = 0; run <= 5; run++) {
    test(`shipping switch ${theme} run ${run}`, async ({page, context}) => {
      try {
        await setupCheckout(page, context, withTheme(config, theme, {
          config: {
            'carriers/freeshipping/active': 1,
            'carriers/freeshipping/free_shipping_subtotal': 0,
          },
        }));
        await page.waitForLoadState('networkidle');
        expect(await page.evaluate(theme => performance.getEntriesByType('resource')
          .some(entry => entry.name.includes(`/${theme}/`)), theme)).toBeTruthy();
        await new ShippingMethod(page, 'freeshipping_freeshipping').select();
        const total = page.locator('dt:has-text("Grand Total") + dd');
        const freeTotal = await total.innerText();
        const start = performance.now();
        await new ShippingMethod(page, 'flatrate_flatrate').select();
        await expect(total).not.toHaveText(freeTotal);
        console.log('SWITCH ' + JSON.stringify({theme, run, ms: Math.round(performance.now() - start)}));
      } finally {
        await configure(page, withTheme({}, theme, {config: {'carriers/freeshipping/active': 0}}));
      }
    });
  }
}
