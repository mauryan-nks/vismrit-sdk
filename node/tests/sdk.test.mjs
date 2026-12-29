import assert from 'node:assert/strict';
import crypto from 'node:crypto';
import http from 'node:http';
import { createRequire } from 'node:module';
import test, { after, before } from 'node:test';

import VismritDefault, { LicenseClient, SsoClient, VismritApiError, VismritClient } from '../src/index.mjs';

const require = createRequire(import.meta.url);
const cjsSdk = require('../src/index.cjs');

const b64url = (buf) =>
  Buffer.from(buf).toString('base64').replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/g, '');

let server;
let baseUrl;

before(async () => {
  server = http.createServer((req, res) => {
    const chunks = [];
    req.on('data', (c) => chunks.push(c));
    req.on('end', () => {
      const body = Buffer.concat(chunks).toString('utf8');
      const u = new URL(req.url, 'http://127.0.0.1');
      res.setHeader('Content-Type', 'application/json');

      if (u.pathname === '/meta') {
        res.end(JSON.stringify({ status: 'success', apiKey: req.headers['x-api-key'] }));
      } else if (u.pathname === '/meta/facebook/no-template') {
        res.end(JSON.stringify({ status: 'success', parsed: JSON.parse(body || '{}') }));
      } else if (u.pathname === '/pincode') {
        res.end(JSON.stringify({ status: 'success', pincode: JSON.parse(body).pincode }));
      } else if (u.pathname === '/token') {
        const sp = new URLSearchParams(body);
        res.end(JSON.stringify({ access_token: 'node_tok_1', grant_type: sp.get('grant_type') }));
      } else if (u.pathname === '/userinfo') {
        res.end(JSON.stringify({ sub: 'node_usr', auth: req.headers.authorization }));
      } else if (u.pathname === '/v1/publisher/properties') {
        res.end(JSON.stringify({ ok: true, property: { property_uid: 'VTS-APP-NODE' } }));
      } else if (u.pathname === '/v1/advertiser/campaigns/fund') {
        res.end(JSON.stringify({ ok: true, campaign: JSON.parse(body) }));
      } else {
        res.statusCode = 404;
        res.end(JSON.stringify({ ok: false, error: 'NOT_FOUND', message: 'Route not found' }));
      }
    });
  });

  await new Promise((resolve) => server.listen(0, '127.0.0.1', resolve));
  const { port } = server.address();
  baseUrl = `http://127.0.0.1:${port}`;
});

after(async () => {
  await new Promise((resolve) => server.close(resolve));
});

test('ESM and CJS exports construct identically', () => {
  assert.equal(VismritDefault, VismritClient);
  assert.equal(cjsSdk.VismritClient, VismritClient);
});

test('Meta & Gateway requests dispatch exact headers and paths', async () => {
  const client = new VismritClient({
    apiKey: 'vts_node_key',
    apiBaseUrl: baseUrl,
    licenseBaseUrl: baseUrl,
    ssoBaseUrl: baseUrl,
    adsBaseUrl: baseUrl,
  });

  const disc = await client.meta.discover();
  assert.equal(disc.apiKey, 'vts_node_key');

  const fb = await client.meta.sendNoTemplate({ channel: 'facebook', to: 'psid_1', message: 'Hi!' });
  assert.equal(fb.parsed.template_mode, 'no_template');
  assert.equal(fb.parsed.message, 'Hi!');

  const pin = await client.gateway.pincode('110001');
  assert.equal(pin.pincode, '110001');
});

test('SSO PKCE pair, form-encoded token exchange & userinfo', async () => {
  const client = new VismritClient({ ssoBaseUrl: baseUrl });
  const { codeVerifier, codeChallenge } = SsoClient.generatePkcePair();
  const url = client.sso.authorizationUrl({
    clientId: 'node_cid',
    redirectUri: 'https://vismrit.tech/cb',
    state: 'st1',
    codeChallenge,
  });
  assert.ok(url.includes('code_challenge_method=S256'));

  const tok = await client.sso.exchangeCode({
    clientId: 'node_cid',
    code: 'code123',
    redirectUri: 'https://vismrit.tech/cb',
    codeVerifier,
  });
  assert.equal(tok.access_token, 'node_tok_1');
  assert.equal(tok.grant_type, 'authorization_code');

  const info = await client.sso.userinfo(tok.access_token);
  assert.equal(info.auth, 'Bearer node_tok_1');
});

test('Ads Publisher & Advertiser APIs + Ed25519 signature verification', async () => {
  const client = new VismritClient({ apiKey: 'vts_ads_node', adsBaseUrl: baseUrl });
  const prop = await client.ads.publisher.createProperty({
    property_type: 'android_app',
    name: 'Demo App',
    domain_or_bundle: 'com.demo.app',
  });
  assert.equal(prop.property.property_uid, 'VTS-APP-NODE');

  const funded = await client.ads.advertiser.fundCampaign('VTS-CMP-9', 150);
  assert.equal(funded.campaign.campaign_uid, 'VTS-CMP-9');
  assert.equal(funded.campaign.amount, 150);

  // Offline Ed25519 verification using SPKI DER prefix extraction
  const { publicKey, privateKey } = crypto.generateKeyPairSync('ed25519');
  const spkiDer = publicKey.export({ format: 'der', type: 'spki' });
  const rawPub = spkiDer.subarray(spkiDer.length - 32);
  const payloadJson = Buffer.from(JSON.stringify({ valid: true, result_code: 'LICENSE_VALID' }), 'utf8');
  const sig = crypto.sign(null, payloadJson, privateKey);

  const verified = LicenseClient.verifySignedEnvelope(
    {
      payload: b64url(payloadJson),
      signature: b64url(sig),
      signature_algorithm: 'Ed25519',
      key_id: 'kid_node',
    },
    { kid_node: b64url(rawPub) }
  );
  assert.equal(verified.valid, true);

  assert.throws(
    () =>
      LicenseClient.verifySignedEnvelope(
        {
          payload: b64url(Buffer.from('{"valid":false}')),
          signature: b64url(sig),
          signature_algorithm: 'Ed25519',
          key_id: 'kid_node',
        },
        { kid_node: b64url(rawPub) }
      ),
    (err) => err instanceof VismritApiError && err.code === 'INVALID_SIGNATURE'
  );
});
