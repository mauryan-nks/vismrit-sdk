'use strict';

const crypto = require('node:crypto');

function b64urlEncode(buf) {
  return buf.toString('base64').replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/g, '');
}

class SsoClient {
  constructor(http, baseUrl = 'https://sso.vismrit.tech') {
    this.http = http;
    this.baseUrl = String(baseUrl).replace(/\/+$/, '');
  }

  static generatePkcePair(bytes = 48) {
    const verifier = b64urlEncode(crypto.randomBytes(Math.max(32, Math.min(64, bytes))));
    const challenge = b64urlEncode(crypto.createHash('sha256').update(verifier).digest());
    return { codeVerifier: verifier, codeChallenge: challenge };
  }

  openidConfiguration() {
    return this.http.request('GET', this.baseUrl, '/.well-known/openid-configuration', { authMode: 'none' });
  }

  authorizationUrl({
    clientId,
    redirectUri,
    state,
    scopes = ['openid', 'profile', 'email'],
    codeChallenge,
    codeChallengeMethod = 'S256',
  }) {
    const sp = new URLSearchParams({
      response_type: 'code',
      client_id: clientId,
      redirect_uri: redirectUri,
      scope: scopes.join(' '),
      state: state || crypto.randomBytes(16).toString('hex'),
    });
    if (codeChallenge) {
      sp.set('code_challenge', codeChallenge);
      sp.set('code_challenge_method', codeChallengeMethod);
    }
    return `${this.baseUrl}/authorize?${sp.toString()}`;
  }

  exchangeCode({ clientId, code, redirectUri, clientSecret, codeVerifier }) {
    const formBody = {
      grant_type: 'authorization_code',
      client_id: clientId,
      code,
      redirect_uri: redirectUri,
    };
    if (clientSecret) formBody.client_secret = clientSecret;
    if (codeVerifier) formBody.code_verifier = codeVerifier;
    return this.http.request('POST', this.baseUrl, '/token', { formBody, authMode: 'none' });
  }

  userinfo(accessToken) {
    const headers = accessToken ? { Authorization: `Bearer ${accessToken}` } : undefined;
    return this.http.request('GET', this.baseUrl, '/userinfo', {
      headers,
      authMode: accessToken ? 'none' : 'bearer',
    });
  }

  revoke(token) {
    return this.http.request('POST', this.baseUrl, '/revoke', {
      formBody: { token },
      authMode: 'none',
    });
  }
}

module.exports = { SsoClient };
