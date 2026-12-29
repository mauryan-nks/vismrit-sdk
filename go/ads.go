package vismrit

import (
	"context"
	"fmt"
	"net/url"
	"strings"
)

// AdsService exposes VTS Ads Network services for both Publishers and Advertisers.
type AdsService struct {
	Publisher  *AdsPublisherService
	Advertiser *AdsAdvertiserService
}

type AdsPublisherService struct {
	http    *httpTransport
	baseURL string
}

type AdsAdvertiserService struct {
	http    *httpTransport
	baseURL string
}

// ---- Publisher Methods ----

func (p *AdsPublisherService) VerifyProperty(ctx context.Context, params map[string]any) (map[string]any, error) {
	return p.http.do(ctx, "POST", p.baseURL, "/v1/verify", requestOptions{JSONBody: params, AuthMode: "ads"})
}

func (p *AdsPublisherService) Serve(ctx context.Context, params map[string]any) (map[string]any, error) {
	uv := url.Values{}
	for k, v := range params {
		if v != nil && fmt.Sprint(v) != "" {
			uv.Set(k, fmt.Sprint(v))
		}
	}
	return p.http.do(ctx, "GET", p.baseURL, "/v1/serve", requestOptions{Query: uv, AuthMode: "ads"})
}

func (p *AdsPublisherService) TrackImpression(ctx context.Context, token string) (map[string]any, error) {
	return p.http.do(ctx, "POST", p.baseURL, "/v1/impression", requestOptions{JSONBody: map[string]any{"token": token}, AuthMode: "none"})
}

func (p *AdsPublisherService) TrackClick(ctx context.Context, token string) (map[string]any, error) {
	return p.http.do(ctx, "POST", p.baseURL, "/v1/click", requestOptions{JSONBody: map[string]any{"token": token}, AuthMode: "none"})
}

func (p *AdsPublisherService) Summary(ctx context.Context) (map[string]any, error) {
	return p.http.do(ctx, "GET", p.baseURL, "/v1/publisher/summary", requestOptions{AuthMode: "ads"})
}

func (p *AdsPublisherService) ListProperties(ctx context.Context) (map[string]any, error) {
	return p.http.do(ctx, "GET", p.baseURL, "/v1/publisher/properties", requestOptions{AuthMode: "ads"})
}

func (p *AdsPublisherService) CreateProperty(ctx context.Context, params map[string]any) (map[string]any, error) {
	return p.http.do(ctx, "POST", p.baseURL, "/v1/publisher/properties", requestOptions{JSONBody: params, AuthMode: "ads"})
}

func (p *AdsPublisherService) CreateUnit(ctx context.Context, params map[string]any) (map[string]any, error) {
	return p.http.do(ctx, "POST", p.baseURL, "/v1/publisher/units", requestOptions{JSONBody: params, AuthMode: "ads"})
}

func (p *AdsPublisherService) DepositEarnings(ctx context.Context) (map[string]any, error) {
	return p.http.do(ctx, "POST", p.baseURL, "/v1/publisher/deposit", requestOptions{JSONBody: map[string]any{}, AuthMode: "ads"})
}

func (p *AdsPublisherService) Payouts(ctx context.Context) (map[string]any, error) {
	return p.http.do(ctx, "GET", p.baseURL, "/v1/publisher/payouts", requestOptions{AuthMode: "api_key"})
}

func (p *AdsPublisherService) RequestPayout(ctx context.Context, params map[string]any) (map[string]any, error) {
	return p.http.do(ctx, "POST", p.baseURL, "/v1/publisher/payouts", requestOptions{JSONBody: params, AuthMode: "api_key"})
}

// ---- Advertiser Methods ----

func (a *AdsAdvertiserService) Summary(ctx context.Context) (map[string]any, error) {
	return a.http.do(ctx, "GET", a.baseURL, "/v1/advertiser/summary", requestOptions{AuthMode: "api_key"})
}

func (a *AdsAdvertiserService) ListCampaigns(ctx context.Context) (map[string]any, error) {
	return a.http.do(ctx, "GET", a.baseURL, "/v1/advertiser/campaigns", requestOptions{AuthMode: "api_key"})
}

func (a *AdsAdvertiserService) CreateCampaign(ctx context.Context, params map[string]any) (map[string]any, error) {
	return a.http.do(ctx, "POST", a.baseURL, "/v1/advertiser/campaigns", requestOptions{JSONBody: params, AuthMode: "api_key"})
}

func (a *AdsAdvertiserService) ToggleCampaign(ctx context.Context, campaignID string) (map[string]any, error) {
	key := "campaign_uid"
	if isAllDigits(campaignID) {
		key = "campaign_id"
	}
	return a.http.do(ctx, "POST", a.baseURL, "/v1/advertiser/campaigns/toggle", requestOptions{
		JSONBody: map[string]any{key: campaignID},
		AuthMode: "api_key",
	})
}

func (a *AdsAdvertiserService) FundCampaign(ctx context.Context, campaignID string, amount float64) (map[string]any, error) {
	key := "campaign_uid"
	if isAllDigits(campaignID) {
		key = "campaign_id"
	}
	return a.http.do(ctx, "POST", a.baseURL, "/v1/advertiser/campaigns/fund", requestOptions{
		JSONBody: map[string]any{key: campaignID, "amount": amount},
		AuthMode: "api_key",
	})
}

func (a *AdsAdvertiserService) TrackConversion(ctx context.Context, params map[string]any) (map[string]any, error) {
	return a.http.do(ctx, "POST", a.baseURL, "/v1/advertiser/conversion", requestOptions{JSONBody: params, AuthMode: "api_key"})
}

func isAllDigits(s string) bool {
	s = strings.TrimSpace(s)
	if s == "" {
		return false
	}
	for i := 0; i < len(s); i++ {
		if s[i] < '0' || s[i] > '9' {
			return false
		}
	}
	return true
}
