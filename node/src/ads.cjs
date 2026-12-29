'use strict';

class AdsPublisherClient {
  constructor(http, baseUrl = 'https://ads.vismrit.tech') {
    this.http = http;
    this.baseUrl = String(baseUrl).replace(/\/+$/, '');
  }

  verifyProperty(params) {
    return this.http.request('POST', this.baseUrl, '/v1/verify', { jsonBody: params, authMode: 'ads' });
  }

  serve(params) {
    return this.http.request('GET', this.baseUrl, '/v1/serve', { query: params, authMode: 'ads' });
  }

  trackImpression(token) {
    return this.http.request('POST', this.baseUrl, '/v1/impression', { jsonBody: { token }, authMode: 'none' });
  }

  trackClick(token) {
    return this.http.request('POST', this.baseUrl, '/v1/click', { jsonBody: { token }, authMode: 'none' });
  }

  summary() {
    return this.http.request('GET', this.baseUrl, '/v1/publisher/summary', { authMode: 'ads' });
  }

  listProperties() {
    return this.http.request('GET', this.baseUrl, '/v1/publisher/properties', { authMode: 'ads' });
  }

  createProperty(params) {
    return this.http.request('POST', this.baseUrl, '/v1/publisher/properties', { jsonBody: params, authMode: 'ads' });
  }

  createUnit(params) {
    return this.http.request('POST', this.baseUrl, '/v1/publisher/units', { jsonBody: params, authMode: 'ads' });
  }

  depositEarnings() {
    return this.http.request('POST', this.baseUrl, '/v1/publisher/deposit', { jsonBody: {}, authMode: 'ads' });
  }

  payouts() {
    return this.http.request('GET', this.baseUrl, '/v1/publisher/payouts', { authMode: 'api_key' });
  }

  requestPayout(params) {
    return this.http.request('POST', this.baseUrl, '/v1/publisher/payouts', { jsonBody: params, authMode: 'api_key' });
  }
}

class AdsAdvertiserClient {
  constructor(http, baseUrl = 'https://ads.vismrit.tech') {
    this.http = http;
    this.baseUrl = String(baseUrl).replace(/\/+$/, '');
  }

  summary() {
    return this.http.request('GET', this.baseUrl, '/v1/advertiser/summary', { authMode: 'api_key' });
  }

  listCampaigns() {
    return this.http.request('GET', this.baseUrl, '/v1/advertiser/campaigns', { authMode: 'api_key' });
  }

  createCampaign(params) {
    return this.http.request('POST', this.baseUrl, '/v1/advertiser/campaigns', { jsonBody: params, authMode: 'api_key' });
  }

  toggleCampaign(campaignId) {
    const isNum = typeof campaignId === 'number' || /^\d+$/.test(String(campaignId));
    const body = isNum ? { campaign_id: campaignId } : { campaign_uid: campaignId };
    return this.http.request('POST', this.baseUrl, '/v1/advertiser/campaigns/toggle', { jsonBody: body, authMode: 'api_key' });
  }

  fundCampaign(campaignId, amount) {
    const isNum = typeof campaignId === 'number' || /^\d+$/.test(String(campaignId));
    const body = isNum ? { campaign_id: campaignId, amount } : { campaign_uid: campaignId, amount };
    return this.http.request('POST', this.baseUrl, '/v1/advertiser/campaigns/fund', { jsonBody: body, authMode: 'api_key' });
  }

  trackConversion(params) {
    return this.http.request('POST', this.baseUrl, '/v1/advertiser/conversion', { jsonBody: params, authMode: 'api_key' });
  }
}

class AdsClient {
  constructor(http, baseUrl = 'https://ads.vismrit.tech') {
    this.publisher = new AdsPublisherClient(http, baseUrl);
    this.advertiser = new AdsAdvertiserClient(http, baseUrl);
  }
}

module.exports = { AdsClient, AdsPublisherClient, AdsAdvertiserClient };
