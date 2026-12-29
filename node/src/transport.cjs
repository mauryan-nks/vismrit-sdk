'use strict';

const { VismritApiError } = require('./errors.cjs');

class HttpTransport {
  constructor(config = {}) {
    this.apiKey = String(config.apiKey || '').trim();
    this.propertyApiKey = String(config.propertyApiKey || '').trim();
    this.accessToken = String(config.accessToken || '').trim();
    this.timeoutMs = Number(config.timeoutMs || 30000);
    this.userAgent = String(config.userAgent || 'vismrit-sdk-node/1.0.0');
  }

  async request(method, baseUrl, path, opts = {}) {
    const cleanBase = String(baseUrl).replace(/\/+$/, '');
    const cleanPath = path ? '/' + String(path).replace(/^\/+/, '') : '';
    let url = `${cleanBase}${cleanPath}`;

    if (opts.query && typeof opts.query === 'object') {
      const sp = new URLSearchParams();
      for (const [k, v] of Object.entries(opts.query)) {
        if (v !== undefined && v !== null && v !== '') {
          sp.append(k, String(v));
        }
      }
      const qs = sp.toString();
      if (qs) url += `?${qs}`;
    }

    const headers = {
      Accept: 'application/json',
      'User-Agent': this.userAgent,
    };

    const authMode = opts.authMode || 'api_key';
    if (authMode === 'api_key' && this.apiKey) {
      headers['X-API-Key'] = this.apiKey;
    } else if (authMode === 'ads') {
      const k = this.apiKey || this.propertyApiKey;
      if (k) {
        headers['X-API-Key'] = k;
        headers['X-VTS-Api-Key'] = k;
      }
    } else if (authMode === 'bearer' && this.accessToken) {
      headers.Authorization = `Bearer ${this.accessToken}`;
    }

    let body;
    if (opts.jsonBody !== undefined && opts.jsonBody !== null) {
      body = JSON.stringify(opts.jsonBody);
      headers['Content-Type'] = 'application/json';
    } else if (opts.formBody !== undefined && opts.formBody !== null) {
      const sp = new URLSearchParams();
      for (const [k, v] of Object.entries(opts.formBody)) {
        if (v !== undefined && v !== null) sp.append(k, String(v));
      }
      body = sp.toString();
      headers['Content-Type'] = 'application/x-www-form-urlencoded';
    }

    if (opts.headers) {
      Object.assign(headers, opts.headers);
    }

    const ctrl = new AbortController();
    const timer = setTimeout(() => ctrl.abort(), this.timeoutMs);

    try {
      const res = await fetch(url, {
        method: method.toUpperCase(),
        headers,
        body,
        signal: ctrl.signal,
      });
      const text = await res.text();
      let decoded;
      try {
        decoded = text.trim() ? JSON.parse(text) : { ok: true, statusCode: res.status };
      } catch {
        decoded = { raw: text };
      }

      if (!res.ok) {
        const msg =
          (decoded && (decoded.message || decoded.error_description || decoded.error)) ||
          `HTTP ${res.status} calling ${cleanPath}`;
        const code = (decoded && (decoded.error || decoded.code || decoded.result_code)) || null;
        throw new VismritApiError(String(msg), res.status, code ? String(code) : null, decoded);
      }

      return decoded;
    } catch (err) {
      if (err instanceof VismritApiError) throw err;
      throw new VismritApiError(`Network error calling ${url}: ${err.message}`, 0);
    } finally {
      clearTimeout(timer);
    }
  }
}

module.exports = { HttpTransport };
