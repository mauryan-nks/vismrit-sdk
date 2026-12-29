export interface VismritConfig {
  apiKey?: string;
  propertyApiKey?: string;
  accessToken?: string;
  apiBaseUrl?: string;
  licenseBaseUrl?: string;
  ssoBaseUrl?: string;
  adsBaseUrl?: string;
  timeoutMs?: number;
}

export class VismritApiError extends Error {
  statusCode: number;
  code: string | null;
  payload: unknown;
  constructor(message: string, statusCode?: number, code?: string | null, payload?: unknown);
}

export class MetaClient {
  discover(): Promise<Record<string, any>>;
  connections(channel?: string): Promise<Record<string, any>>;
  templates(channel?: string): Promise<Record<string, any>>;
  send(params: {
    to: string;
    channel?: string;
    vts_meta_id?: string;
    connection_id?: string;
    message?: string;
    template_id?: string;
    template_name?: string;
    variables?: unknown;
    media_url?: string;
    media_type?: string;
    [key: string]: unknown;
  }): Promise<Record<string, any>>;
  sendTemplate(params: {
    to: string;
    channel?: string;
    vts_meta_id?: string;
    template_id?: string;
    template_name?: string;
    variables?: unknown;
    media_url?: string;
    [key: string]: unknown;
  }): Promise<Record<string, any>>;
  sendNoTemplate(params: {
    channel: string;
    to: string;
    message: string;
    vts_meta_id?: string;
    media_url?: string;
    [key: string]: unknown;
  }): Promise<Record<string, any>>;
}

export class GatewayClient {
  call(
    slug: string,
    payload?: Record<string, unknown>,
    options?: { action?: string; method?: string; query?: Record<string, unknown> }
  ): Promise<Record<string, any>>;
  pan(pan: string, extra?: Record<string, unknown>): Promise<Record<string, any>>;
  gst(gstin: string, extra?: Record<string, unknown>): Promise<Record<string, any>>;
  aadhaar(aadhaar: string, extra?: Record<string, unknown>): Promise<Record<string, any>>;
  pincode(pincode: string): Promise<Record<string, any>>;
  ipLookup(ip: string): Promise<Record<string, any>>;
  emailVerify(email: string): Promise<Record<string, any>>;
  seoAudit(url: string, extra?: Record<string, unknown>): Promise<Record<string, any>>;
  udyam(udyamNumber: string, extra?: Record<string, unknown>): Promise<Record<string, any>>;
  mobileSearch(query: string): Promise<Record<string, any>>;
}

export class LicenseClient {
  publicKey(): Promise<Record<string, any>>;
  verify(
    params: {
      product_code: string;
      license_key: string;
      domain?: string;
      hostname?: string;
      instance_id?: string;
      ip?: string;
      version?: string;
    },
    options?: { trustedPublicKeys?: Record<string, string>; verifySignature?: boolean }
  ): Promise<Record<string, any>>;
  verifyEvspanel(
    params: { mode?: 'ip' | 'license_key'; license_key?: string; ip?: string; hostname?: string },
    options?: { trustedPublicKeys?: Record<string, string>; verifySignature?: boolean }
  ): Promise<Record<string, any>>;
  static verifySignedEnvelope(
    envelope: Record<string, unknown>,
    trustedPublicKeys: Record<string, string>
  ): Record<string, any>;
}

export class SsoClient {
  static generatePkcePair(bytes?: number): { codeVerifier: string; codeChallenge: string };
  openidConfiguration(): Promise<Record<string, any>>;
  authorizationUrl(params: {
    clientId: string;
    redirectUri: string;
    state?: string;
    scopes?: string[];
    codeChallenge?: string;
    codeChallengeMethod?: string;
  }): string;
  exchangeCode(params: {
    clientId: string;
    code: string;
    redirectUri: string;
    clientSecret?: string;
    codeVerifier?: string;
  }): Promise<Record<string, any>>;
  userinfo(accessToken?: string): Promise<Record<string, any>>;
  revoke(token: string): Promise<Record<string, any>>;
}

export class AdsPublisherClient {
  verifyProperty(params: {
    property_id: string;
    api_key?: string;
    verification_token?: string;
    domain_or_bundle?: string;
  }): Promise<Record<string, any>>;
  serve(params: {
    property_id: string;
    unit_id?: string;
    format?: string;
    preview?: boolean;
    api_key?: string;
  }): Promise<Record<string, any>>;
  trackImpression(token: string): Promise<Record<string, any>>;
  trackClick(token: string): Promise<Record<string, any>>;
  summary(): Promise<Record<string, any>>;
  listProperties(): Promise<Record<string, any>>;
  createProperty(params: {
    property_type: 'website' | 'web_app' | 'android_app' | 'ios_app';
    name: string;
    domain_or_bundle: string;
    site_or_store_url?: string;
    category?: string;
    allowed_formats?: string[];
    id?: number;
  }): Promise<Record<string, any>>;
  createUnit(params: {
    property_id?: number;
    property_uid?: string;
    name: string;
    format?: 'banner' | 'native' | 'interstitial' | 'rewarded';
    size_code?: string;
  }): Promise<Record<string, any>>;
  depositEarnings(): Promise<Record<string, any>>;
  payouts(): Promise<Record<string, any>>;
  requestPayout(params: {
    amount: number;
    currency?: string;
    payout_method?: string;
    upi_id?: string;
    account_name?: string;
    account_number?: string;
    ifsc?: string;
    note?: string;
  }): Promise<Record<string, any>>;
}

export class AdsAdvertiserClient {
  summary(): Promise<Record<string, any>>;
  listCampaigns(): Promise<Record<string, any>>;
  createCampaign(params: {
    title: string;
    destination_url: string;
    total_budget: number;
    headline?: string;
    description?: string;
    cta_text?: string;
    media_url?: string;
    format?: 'banner' | 'native' | 'interstitial' | 'rewarded';
    target_platform?: 'all' | 'web' | 'mobile';
    pricing_model?: 'cpc' | 'cpm';
    bid_amount?: number;
  }): Promise<Record<string, any>>;
  toggleCampaign(campaignId: number | string): Promise<Record<string, any>>;
  fundCampaign(campaignId: number | string, amount: number): Promise<Record<string, any>>;
  trackConversion(params: {
    campaign_id?: number;
    campaign_uid?: string;
    event_name?: string;
    value?: number;
    currency?: string;
    click_token?: string;
    metadata?: Record<string, unknown>;
  }): Promise<Record<string, any>>;
}

export class AdsClient {
  publisher: AdsPublisherClient;
  advertiser: AdsAdvertiserClient;
}

export class VismritClient {
  meta: MetaClient;
  gateway: GatewayClient;
  license: LicenseClient;
  sso: SsoClient;
  ads: AdsClient;
  constructor(config?: VismritConfig);
}

export default VismritClient;
