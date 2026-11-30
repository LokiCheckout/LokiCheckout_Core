import coreConfig from '@loki/config';
import checkoutConfig from '@loki-checkout/config';
import merge from '@loki/util/merge';

export const THEMES = ['Magento/luma', 'Hyva/default-csp'];

export const withTheme = (config: object, theme: string, extra: object = {}) => merge(config, {...extra, theme});

export default merge(coreConfig, {
  ...checkoutConfig,
  modules: ['LokiCheckout_Core'],
});
