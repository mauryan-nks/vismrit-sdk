# Vismrit Tech Official All-in-One SDK

Unified multi-language SDK covering the complete Vismrit Tech developer ecosystem:

- **Meta Suite API v3** (`api-v3.vismrit.tech/meta/*`): WhatsApp QR (`whatsapp-qr`), Official WhatsApp Cloud (`whatsapp-official`), Instagram DM (`instagram`), Facebook Messenger (`facebook`) — template & free-form messaging, `vts_meta_id` connection discovery, template lookup.
- **API Gateway** (`api-v3.vismrit.tech`): Dynamic & convenience helpers for PAN, GST, Aadhaar, Pincode, IP, Email, SEO, Udyam, and workspace search.
- **Licensing & Offline Verification** (`licenses.vismrit.tech`): Online license & EVS Panel verification plus zero-server offline **Ed25519** signed envelope verification (`verifySignedEnvelope` / `verify_signed_envelope` / `VerifySignedEnvelope`).
- **OAuth 2.0 / OIDC SSO** (`sso.vismrit.tech`): Discovery, PKCE `S256` challenge pair generator, authorization URL builder, form-encoded token exchange, userinfo, and revocation.
- **VTS Ads Network** (`ads.vismrit.tech`):
  - **Publisher**: Property creation & API/DNS verification (`VTS-WEB-*` / `VTS-APP-*`), ad unit creation (`VTS-UNIT-*`), live ad serving (`/v1/serve`), impression & click tracking, wallet earnings settlement, and payout requests.
  - **Advertiser**: Wallet-funded campaign creation (`VTS-CMP-*`), campaign budget top-ups, pause/resume toggle, conversion attribution (`VTS-CNV-*`), and performance summaries.

## Supported Targets

| Target | Package / Module | Directory | Quick Install / Setup |
| --- | --- | --- | --- |
| **Python 3.9+** | `vismrit-sdk` | [`python/`](./python/) | `pip install vismrit-sdk` (or `pip install git+https://github.com/mauryan-nks/vismrit-sdk.git#subdirectory=python`) |
| **PHP 8.1+** | `vismrit/sdk` | [`php/`](./php/) | `composer require vismrit/sdk` |
| **CodeIgniter 4** | `vismrit/sdk-codeigniter4` | [`codeigniter4/`](./codeigniter4/) | `composer require vismrit/sdk-codeigniter4` -> `service('vismrit')` or `vismrit_sdk()` |
| **Node.js 18+ / TS** | `@vismrit/sdk` | [`node/`](./node/) | `npm install @vismrit/sdk` (or GitHub subdir / release tarball) |
| **Go 1.22+** | `github.com/mauryan-nks/vismrit-sdk/go` | [`go/`](./go/) | `go get github.com/mauryan-nks/vismrit-sdk/go@v1.0.0` |

## Documentation & Credentials

Obtain your Workspace API Key, Meta `vts_meta_id` connections, Licensing keys, OAuth SSO Client ID, and VTS Ads Network Publisher/Advertiser credentials from [dashboard.vismrit.tech](https://dashboard.vismrit.tech) and [ads.vismrit.tech](https://ads.vismrit.tech).
