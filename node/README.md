# Vismrit Tech Node.js & TypeScript SDK (`vismrit-techsdk`)

Zero-dependency ESM + CommonJS + TypeScript SDK for Node 18+.

```bash
npm install vismrit-techsdk
```

```js
import { VismritClient, SsoClient } from 'vismrit-techsdk';

const vismrit = new VismritClient({ apiKey: process.env.VISMRIT_API_KEY });

// Meta Suite
await vismrit.meta.sendTemplate({
  channel: 'instagram',
  to: 'ig_scoped_user',
  template_id: 'tpl_1',
});

// API Gateway
const pan = await vismrit.gateway.pan('ABCDE1234F');

// License Verify with Ed25519 Signature Verification
const lic = await vismrit.license.verify(
  { product_code: 'MYAPP', license_key: 'EVS-KEY-123', domain: 'example.com' },
  { verifySignature: true }
);

// OAuth2 SSO
const { codeVerifier, codeChallenge } = SsoClient.generatePkcePair();
const authUrl = vismrit.sso.authorizationUrl({
  clientId: 'app_1',
  redirectUri: 'https://example.com/callback',
  codeChallenge,
});

// VTS Ads Network
const ad = await vismrit.ads.publisher.serve({ property_id: 'VTS-WEB-XXXX' });
await vismrit.ads.advertiser.trackConversion({
  campaign_uid: 'VTS-CMP-XXXX',
  event_name: 'signup',
  click_token: ad.event_token,
});
```
