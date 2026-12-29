'use strict';

const crypto = require('node:crypto');
const { VismritApiError } = require('./errors.cjs');

// Standard ASN.1 SPKI prefix for a raw 32-byte Ed25519 public key
const ED25519_SPKI_PREFIX = Buffer.from('302a300506032b6570032100', 'hex');

function b64urlDecode(str) {
  const s = String(str).trim().replace(/-/g, '+').replace(/_/g, '/');
  const pad = '='.repeat((4 - (s.length % 4)) % 4);
  return Buffer.from(s + pad, 'base64');
}

class LicenseClient {
  constructor(http, baseUrl = 'https://licenses.vismrit.tech') {
    this.http = http;
    this.baseUrl = String(baseUrl).replace(/\/+$/, '');
  }

  publicKey() {
    return this.http.request('GET', this.baseUrl, '/license/v1/public-key', { authMode: 'none' });
  }

  async verify(params, options = {}) {
    const envelope = await this.http.request('POST', this.baseUrl, '/license/v1/verify', {
      jsonBody: params,
      authMode: 'none',
    });
    if (!options.verifySignature) return envelope;
    const keys = { ...(options.trustedPublicKeys || {}) };
    if (Object.keys(keys).length === 0) {
      const pk = await this.publicKey();
      if (pk.key_id && pk.public_key) keys[pk.key_id] = pk.public_key;
    }
    const payload = LicenseClient.verifySignedEnvelope(envelope, keys);
    return { ...payload, envelope, payload };
  }

  async verifyEvspanel(params, options = {}) {
    const envelope = await this.http.request('POST', this.baseUrl, '/license/v1/verify/evspanel', {
      jsonBody: params,
      authMode: 'none',
    });
    if (!options.verifySignature) return envelope;
    const keys = { ...(options.trustedPublicKeys || {}) };
    if (Object.keys(keys).length === 0) {
      const pk = await this.publicKey();
      if (pk.key_id && pk.public_key) keys[pk.key_id] = pk.public_key;
    }
    const payload = LicenseClient.verifySignedEnvelope(envelope, keys);
    return { ...payload, envelope, payload };
  }

  static verifySignedEnvelope(envelope, trustedPublicKeys = {}) {
    for (const f of ['payload', 'signature', 'signature_algorithm', 'key_id']) {
      if (typeof envelope?.[f] !== 'string' || !envelope[f]) {
        throw new VismritApiError(`Signed envelope is missing '${f}'.`, 422, 'INCOMPLETE_ENVELOPE');
      }
    }
    if (envelope.signature_algorithm !== 'Ed25519') {
      throw new VismritApiError('Unsupported signature algorithm.', 422, 'UNSUPPORTED_ALG');
    }
    const keyId = envelope.key_id;
    if (!Object.prototype.hasOwnProperty.call(trustedPublicKeys, keyId)) {
      throw new VismritApiError(`Signing key '${keyId}' is not trusted.`, 403, 'UNTRUSTED_KEY');
    }
    const pubRaw = b64urlDecode(trustedPublicKeys[keyId]);
    if (pubRaw.length !== 32) {
      throw new VismritApiError('Trusted Ed25519 public key must be 32 bytes.', 422, 'INVALID_PUBLIC_KEY');
    }
    const keyObj = crypto.createPublicKey({
      key: Buffer.concat([ED25519_SPKI_PREFIX, pubRaw]),
      format: 'der',
      type: 'spki',
    });
    const jsonBytes = b64urlDecode(envelope.payload);
    const sigBytes = b64urlDecode(envelope.signature);
    if (sigBytes.length !== 64 || !crypto.verify(null, jsonBytes, keyObj, sigBytes)) {
      throw new VismritApiError('License response signature is invalid.', 403, 'INVALID_SIGNATURE');
    }
    return JSON.parse(jsonBytes.toString('utf8'));
  }
}

module.exports = { LicenseClient, b64urlDecode };
