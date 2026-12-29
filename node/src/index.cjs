'use strict';

const { VismritApiError } = require('./errors.cjs');
const { HttpTransport } = require('./transport.cjs');
const { MetaClient } = require('./meta.cjs');
const { GatewayClient } = require('./gateway.cjs');
const { LicenseClient } = require('./license.cjs');
const { SsoClient } = require('./sso.cjs');
const { AdsClient, AdsPublisherClient, AdsAdvertiserClient } = require('./ads.cjs');

class VismritClient {
  constructor(config = {}) {
    this.transport = new HttpTransport(config);
    const apiBase = config.apiBaseUrl || 'https://api-v3.vismrit.tech';
    const licBase = config.licenseBaseUrl || 'https://licenses.vismrit.tech';
    const ssoBase = config.ssoBaseUrl || 'https://sso.vismrit.tech';
    const adsBase = config.adsBaseUrl || 'https://ads.vismrit.tech';

    this.meta = new MetaClient(this.transport, apiBase);
    this.gateway = new GatewayClient(this.transport, apiBase);
    this.license = new LicenseClient(this.transport, licBase);
    this.sso = new SsoClient(this.transport, ssoBase);
    this.ads = new AdsClient(this.transport, adsBase);
  }
}

module.exports = {
  VismritClient,
  VismritApiError,
  MetaClient,
  GatewayClient,
  LicenseClient,
  SsoClient,
  AdsClient,
  AdsPublisherClient,
  AdsAdvertiserClient,
  default: VismritClient,
};
