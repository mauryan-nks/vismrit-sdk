# Vismrit Python SDK (`vismrit-sdk`)

```bash
pip install git+https://github.com/mauryan-nks/vismrit-sdk.git#subdirectory=python
```

```python
from vismrit_sdk import VismritClient, SsoClient, LicenseClient

client = VismritClient(api_key="YOUR_API_KEY")

# 1. Meta Suite
client.meta.send_template(channel="whatsapp_official", to="+919876543210", template_id="tpl_12", variables=["Ravi"])

# 2. API Gateway
pan = client.gateway.pan("ABCDE1234F")

# 3. License Verification + Offline Ed25519
lic = client.license.verify(product_code="EVSPANEL", license_key="EVS-XXXX", domain="example.com", verify_signature=True)

# 4. OAuth2 SSO with PKCE
verifier, challenge = SsoClient.generate_pkce_pair()
auth_url = client.sso.authorization_url(client_id="app_123", redirect_uri="https://example.com/cb", code_challenge=challenge)

# 5. VTS Ads Network (Publisher & Advertiser)
prop = client.ads.publisher.create_property(property_type="website", name="My Blog", domain_or_bundle="blog.example.com")
camp = client.ads.advertiser.create_campaign(title="Launch Promo", destination_url="https://example.com", total_budget=500.0)
client.ads.advertiser.track_conversion(campaign_id=camp["campaign"]["campaign_uid"], event_name="signup", value=199.0)
```
