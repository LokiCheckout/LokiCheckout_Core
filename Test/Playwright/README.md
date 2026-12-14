# Checkout screenshots

The `checkout-visual` specs compare the checkout area on Luma and Hyvä CSP at
1440×900 and 390×844. Each theme has separate shipping, billing and one-step
baselines. The `hyva` filename routes that spec to the Hyvä CI job.

Run from the configured Linux Chromium Playwright environment, in
`vendor/loki/magento2-functional-tests/Test/Playwright` with `MAGENTO_ROOT` set:

```sh
npx playwright test checkout-visual --project=LokiCheckout_Core --update-snapshots=none
```

Inspect the expected, actual and diff PNGs in the failing job's `checkout-visual`
artifact. For an intentional change, use the same browser and fonts as CI,
replace `--update-snapshots=none` with `--update-snapshots=changed` and narrow
the run with `-g` if needed. Review each changed PNG in the adjacent
`*.spec.ts-snapshots` directories, rerun without updates and commit only
approved changes. Never regenerate snapshots just to clear a failing check.
