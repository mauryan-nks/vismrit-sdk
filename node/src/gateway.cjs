'use strict';

class GatewayClient {
  constructor(http, baseUrl = 'https://api-v3.vismrit.tech') {
    this.http = http;
    this.baseUrl = String(baseUrl).replace(/\/+$/, '');
  }

  call(slug, payload = {}, options = {}) {
    const cleanSlug = String(slug).replace(/^\/+|\/+$/g, '');
    const action = options.action ? String(options.action).replace(/^\/+|\/+$/g, '') : '';
    const path = action ? `/${cleanSlug}/${action}` : `/${cleanSlug}`;
    const method = String(options.method || 'POST').toUpperCase();
    if (method === 'GET') {
      return this.http.request('GET', this.baseUrl, path, { query: { ...(options.query || {}), ...payload } });
    }
    return this.http.request(method, this.baseUrl, path, { query: options.query, jsonBody: payload });
  }

  pan(pan, extra = {}) { return this.call('pan', { pan, ...extra }); }
  gst(gstin, extra = {}) { return this.call('gst', { gstin, ...extra }); }
  aadhaar(aadhaar, extra = {}) { return this.call('aadhaar', { aadhaar, ...extra }); }
  pincode(pincode) { return this.call('pincode', { pincode }); }
  ipLookup(ip) { return this.call('ip', { ip }); }
  emailVerify(email) { return this.call('email', { email }); }
  seoAudit(url, extra = {}) { return this.call('seo', { url, ...extra }); }
  udyam(udyamNumber, extra = {}) { return this.call('udyam', { udyam_number: udyamNumber, ...extra }); }
  mobileSearch(q) { return this.http.request('GET', this.baseUrl, '/mobile/search', { query: { q } }); }
}

module.exports = { GatewayClient };
