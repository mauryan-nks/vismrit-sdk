package vismrit

import (
	"bytes"
	"context"
	"encoding/json"
	"io"
	"net/http"
	"net/url"
	"strings"
	"time"
)

// Config configures endpoints and credentials for Vismrit Tech services.
type Config struct {
	APIKey         string
	PropertyAPIKey string
	AccessToken    string
	APIBaseURL     string
	LicenseBaseURL string
	SSOBaseURL     string
	AdsBaseURL     string
	Timeout        time.Duration
	HTTPClient     *http.Client
}

// Client is the unified all-in-one Go client across Meta, API Gateway, Licensing, SSO, and Ads.
type Client struct {
	transport *httpTransport
	Meta      *MetaService
	Gateway   *GatewayService
	License   *LicenseService
	SSO       *SSOService
	Ads       *AdsService
}

// NewClient initializes a Vismrit Client with sensible production defaults.
func NewClient(cfg Config) *Client {
	apiBase := strings.TrimRight(firstNonEmpty(cfg.APIBaseURL, "https://api-v3.vismrit.tech"), "/")
	licBase := strings.TrimRight(firstNonEmpty(cfg.LicenseBaseURL, "https://licenses.vismrit.tech"), "/")
	ssoBase := strings.TrimRight(firstNonEmpty(cfg.SSOBaseURL, "https://sso.vismrit.tech"), "/")
	adsBase := strings.TrimRight(firstNonEmpty(cfg.AdsBaseURL, "https://ads.vismrit.tech"), "/")

	timeout := cfg.Timeout
	if timeout <= 0 {
		timeout = 30 * time.Second
	}
	httpClient := cfg.HTTPClient
	if httpClient == nil {
		httpClient = &http.Client{Timeout: timeout}
	}

	t := &httpTransport{
		apiKey:         strings.TrimSpace(cfg.APIKey),
		propertyAPIKey: strings.TrimSpace(cfg.PropertyAPIKey),
		accessToken:    strings.TrimSpace(cfg.AccessToken),
		httpClient:     httpClient,
		userAgent:      "vismrit-sdk-go/1.0.0",
	}

	return &Client{
		transport: t,
		Meta:      &MetaService{http: t, baseURL: apiBase},
		Gateway:   &GatewayService{http: t, baseURL: apiBase},
		License:   &LicenseService{http: t, baseURL: licBase},
		SSO:       &SSOService{http: t, baseURL: ssoBase},
		Ads: &AdsService{
			Publisher:  &AdsPublisherService{http: t, baseURL: adsBase},
			Advertiser: &AdsAdvertiserService{http: t, baseURL: adsBase},
		},
	}
}

type httpTransport struct {
	apiKey         string
	propertyAPIKey string
	accessToken    string
	httpClient     *http.Client
	userAgent      string
}

type requestOptions struct {
	Query    url.Values
	JSONBody any
	FormBody url.Values
	Headers  map[string]string
	AuthMode string // "api_key", "ads", "bearer", "none"
}

func (t *httpTransport) do(ctx context.Context, method, baseURL, path string, opts requestOptions) (map[string]any, error) {
	fullURL := strings.TrimRight(baseURL, "/") + "/" + strings.TrimLeft(path, "/")
	if path == "" {
		fullURL = strings.TrimRight(baseURL, "/")
	}
	if len(opts.Query) > 0 {
		fullURL += "?" + opts.Query.Encode()
	}

	var bodyReader io.Reader
	var contentType string
	if opts.JSONBody != nil {
		b, err := json.Marshal(opts.JSONBody)
		if err != nil {
			return nil, &APIError{Message: "marshal JSON body: " + err.Error()}
		}
		bodyReader = bytes.NewReader(b)
		contentType = "application/json"
	} else if opts.FormBody != nil {
		bodyReader = strings.NewReader(opts.FormBody.Encode())
		contentType = "application/x-www-form-urlencoded"
	}

	req, err := http.NewRequestWithContext(ctx, strings.ToUpper(method), fullURL, bodyReader)
	if err != nil {
		return nil, &APIError{Message: "build request: " + err.Error()}
	}
	req.Header.Set("Accept", "application/json")
	req.Header.Set("User-Agent", t.userAgent)
	if contentType != "" {
		req.Header.Set("Content-Type", contentType)
	}

	authMode := firstNonEmpty(opts.AuthMode, "api_key")
	switch authMode {
	case "api_key":
		if t.apiKey != "" {
			req.Header.Set("X-API-Key", t.apiKey)
		}
	case "ads":
		key := firstNonEmpty(t.apiKey, t.propertyAPIKey)
		if key != "" {
			req.Header.Set("X-API-Key", key)
			req.Header.Set("X-VTS-Api-Key", key)
		}
	case "bearer":
		if t.accessToken != "" {
			req.Header.Set("Authorization", "Bearer "+t.accessToken)
		}
	}

	for k, v := range opts.Headers {
		req.Header.Set(k, v)
	}

	resp, err := t.httpClient.Do(req)
	if err != nil {
		return nil, &APIError{Message: "HTTP transport error: " + err.Error()}
	}
	defer resp.Body.Close()

	raw, err := io.ReadAll(resp.Body)
	if err != nil {
		return nil, &APIError{StatusCode: resp.StatusCode, Message: "read response: " + err.Error()}
	}

	trimmed := strings.TrimSpace(string(raw))
	var decoded map[string]any
	if trimmed != "" {
		if jsonErr := json.Unmarshal([]byte(trimmed), &decoded); jsonErr != nil {
			decoded = map[string]any{"raw": trimmed}
		}
	} else {
		decoded = map[string]any{"ok": resp.StatusCode < 400, "status_code": resp.StatusCode}
	}

	if resp.StatusCode >= 400 {
		msg := http.StatusText(resp.StatusCode)
		for _, k := range []string{"message", "error_description", "error"} {
			if s, ok := decoded[k].(string); ok && strings.TrimSpace(s) != "" {
				msg = strings.TrimSpace(s)
				break
			}
		}
		var errCode string
		for _, k := range []string{"error", "code", "result_code"} {
			if s, ok := decoded[k].(string); ok && strings.TrimSpace(s) != "" {
				errCode = strings.TrimSpace(s)
				break
			}
		}
		return nil, &APIError{StatusCode: resp.StatusCode, Code: errCode, Message: msg, Payload: decoded}
	}

	return decoded, nil
}

func firstNonEmpty(values ...string) string {
	for _, v := range values {
		if strings.TrimSpace(v) != "" {
			return strings.TrimSpace(v)
		}
	}
	return ""
}
