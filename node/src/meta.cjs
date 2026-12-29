'use strict';

const CHANNEL_MAP = {
  wa_qr: 'whatsapp-qr',
  qr: 'whatsapp-qr',
  whatsapp_qr: 'whatsapp-qr',
  'whatsapp-qr': 'whatsapp-qr',
  wa_official: 'whatsapp-official',
  official: 'whatsapp-official',
  whatsapp_official: 'whatsapp-official',
  'whatsapp-official': 'whatsapp-official',
  instagram: 'instagram',
  ig: 'instagram',
  facebook: 'facebook',
  fb: 'facebook',
};

function normalizeChannel(ch) {
  if (!ch) return '';
  const k = String(ch).trim().toLowerCase();
  return CHANNEL_MAP[k] || k;
}

class MetaClient {
  constructor(http, baseUrl = 'https://api-v3.vismrit.tech') {
    this.http = http;
    this.baseUrl = String(baseUrl).replace(/\/+$/, '');
  }

  discover() {
    return this.http.request('GET', this.baseUrl, '/meta');
  }

  connections(channel) {
    const slug = normalizeChannel(channel);
    const path = slug ? `/meta/${slug}/connections` : '/meta/connections';
    return this.http.request('GET', this.baseUrl, path);
  }

  templates(channel) {
    const slug = normalizeChannel(channel);
    const path = slug ? `/meta/${slug}/templates` : '/meta/templates';
    return this.http.request('GET', this.baseUrl, path);
  }

  send(params = {}) {
    const body = { ...params };
    const slug = normalizeChannel(body.channel);
    delete body.channel;
    const path = slug ? `/meta/${slug}` : '/meta/send';
    return this.http.request('POST', this.baseUrl, path, { jsonBody: body });
  }

  sendTemplate(params = {}) {
    const body = { ...params, template_mode: 'template' };
    const slug = normalizeChannel(body.channel);
    delete body.channel;
    const path = slug ? `/meta/${slug}/send-template` : '/meta/send-template';
    return this.http.request('POST', this.baseUrl, path, { jsonBody: body });
  }

  sendNoTemplate(params = {}) {
    const body = { ...params, template_mode: 'no_template' };
    const slug = normalizeChannel(body.channel);
    delete body.channel;
    const path = slug ? `/meta/${slug}/no-template` : '/meta/send';
    return this.http.request('POST', this.baseUrl, path, { jsonBody: body });
  }
}

module.exports = { MetaClient, normalizeChannel };
