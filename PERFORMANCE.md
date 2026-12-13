# One-step guest checkout performance — 13 December 2026

Hyvä requested **8 resources including the checkout document**, versus **162 on
Luma**. The median time from submitting an order to confirmed success was
**1.41 s on Hyvä and 1.80 s on Luma**. The ranges overlap. Both themes triggered
the same nine shipping-rate collections, and Luma had less layout shift.

## Initial checkout

Values are medians of five fresh browser contexts per theme after one discarded
warm-up. Single values were constant across the five measured runs. Sizes are
bytes, not KiB.

| Metric | Magento/luma | Hyva/default-csp |
|---|---:|---:|
| Initial browser requests (fetch/XHR subset) | 162 (7) | 8 (1) |
| External JavaScript files | 140 | 3 |
| JS transfer / decoded body | 2,301,504 / 2,259,504 | 217,377 / 216,477 |
| External CSS files | 6 | 1 |
| CSS transfer / decoded body | 840,174 / 838,374 | 94,685 / 94,385 |
| Inline script text / style text | 147,109 / 46 | 269,730 / 46 |
| Checkout CLS through navigation away, median (min–max) | 0.0397 (0.0397–0.0397) | 0.0527 (0.0527–0.0693) |

Resource Timing `transferSize` includes estimated response headers. Decoded
sizes exclude headers. External files are identified by `.js` and `.css` URL
paths. Inline sizes are UTF-8 DOM text at readiness, including non-executable
script data, not separate downloads. Comparing only external JS would miss the
larger inline contribution on Hyvä. CLS uses the largest five-second session
window with gaps under one second, excluding shifts after recent input.

## Completing the order

| Metric | Magento/luma | Hyva/default-csp |
|---|---:|---:|
| Additional requests from ready to settled confirmation | 211 | 13 |
| Of those, fetch/XHR | 19 | 9 |
| Of those 211 / 13 requests, submit through confirmation | 205 | 7 |
| Total browser requests including initial load | 373 | 21 |
| Shipping-rate collections, initial + completion | 2 + 7 | 2 + 7 |
| Flat-rate carrier calls, initial + completion | 2 + 7 | 2 + 7 |

Counts are Playwright request events, including documents and assets, not
unique URLs or server round trips. The setup API and cart redirect are excluded.
Readiness requires a visible email field and network idle; confirmation includes
the success page and its resources until network idle. Both themes issued six
requests between readiness and submission. Most of the difference comes
after clicking **Place Order**, not from filling the form.

The test fixture counts `Shipping::collectRates` separately from
`Flatrate::collectRates` via per-response headers. These are two views of the
same work, **not 18 recalculations**. A useful next test is to trace which
updates change the destination, cart or applicable rates before attempting to
remove any of the seven post-load collections.

## Interaction latency

Elapsed milliseconds, median (min–max). Timings include Playwright actions,
Loki AJAX waits and assertions, not just browser rendering or INP.

| Action | Magento/luma | Hyva/default-csp |
|---|---:|---:|
| Field update, pooled across 40 edits per theme | 543 (442–755) | 495 (362–1,013) |
| Email update | 529 (451–720) | 474 (453–517) |
| Free shipping → flat rate, changed grand total | 491 (475–577) | 592 (584–618) |
| Select check/money order | 472 (441–635) | 417 (379–544) |
| Place order → success assertion | 1,800 (1,268–1,961) | 1,412 (943–1,780) |

Flat rate was already selected in every baseline order. A separate set of
fresh carts measured switching from free shipping to flat rate and verified
that the grand total changed. Those requests are excluded from the order
counts. Order timing stops before the final network-idle wait.

## Reproduction

Measured on Mage-OS 4.0.0 (Magento 2.4.9), PHP 8.5.12, developer mode,
Chromium 153.0.8010.12. This is a local development baseline, not a production
forecast. Other work was using the same installation. Runs that loaded the
wrong theme were discarded and repeated. Use an exclusive disposable store
with both themes built, functional tests configured, flat rate enabled and
free shipping initially disabled with a zero threshold. The test changes store
configuration and creates **12 test orders** including warm-ups.

1. In the test store root, link the fixture and enable it in developer mode:

   ```sh
   mkdir -p app/code/Benchmark
   ln -sT "$PWD/vendor/loki-checkout/magento2-core/Test/Playwright/Fixture/RateCounter" app/code/Benchmark/RateCounter
   bin/magento module:enable Benchmark_RateCounter
   bin/magento cache:clean config
   ```

2. From the prepared Playwright environment with `MAGENTO_ROOT`, `TEST_URL`
   and `TEST_TOKEN` set and live test orders allowed, run:

   ```sh
   cd "$MAGENTO_ROOT/vendor/loki/magento2-functional-tests/Test/Playwright"
   CHECKOUT_BENCHMARK=1 npx playwright test --project=LokiCheckout_Core performance-test --workers=1 --reporter=list
   ```

   Keep the JSON following `BENCHMARK` and `SWITCH`. Exclude run 0 from
   each group; use runs 1–5 only after all theme and success checks pass.
   `SKIP_PLAYWRIGHT_LIVE_TEST=1` exercises the form without submitting or
   producing order results. Without `CHECKOUT_BENCHMARK=1` no benchmark runs.

3. Even on failure, disable the fixture in the test store root, remove the
   link and discard the test store or restore its configuration:

   ```sh
   bin/magento module:disable Benchmark_RateCounter
   unlink app/code/Benchmark/RateCounter
   sed -i "/^[[:space:]]*'Benchmark_RateCounter' => 0,$/d" app/etc/config.php
   bin/magento cache:clean config
   ```

   Disabling the fixture leaves a disabled entry in `app/etc/config.php`.
   Remove that entry as shown so subsequent integration installs do not
   request a module that is no longer registered.
