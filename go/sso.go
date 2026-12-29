package vismrit

import (
	"context"
	"crypto/rand"
	"crypto/sha256"
	"encoding/base64"
	"net/url"
	"strings"
)

// SSOService handles OAuth 2.0 / OIDC login URLs, PKCE S256, token exchange, and revocation.
type SSOService struct {
	http    *httpTransport
	baseURL string
}

// GeneratePKCEPair creates a cryptographically random S256 code_verifier and code_challenge.
func GeneratePKCEPair() (codeVerifier, codeChallenge string, err error) {
	buf := make([]byte, 48)
	if _, err = rand.Read(buf); err != nil {
		return "", "", err
	}
	codeVerifier = base64.RawURLEncoding.EncodeToString(buf)
	sum := sha256.Sum256([]byte(codeVerifier))
	codeChallenge = base64.RawURLEncoding.EncodeToString(sum[:])
	return codeVerifier, codeChallenge, nil
}

// OpenIDConfiguration fetches `/.well-known/openid-configuration`.
func (s *SSOService) OpenIDConfiguration(ctx context.Context) (map[string]any, error) {
	return s.http.do(ctx, "GET", s.baseURL, "/.well-known/openid-configuration", requestOptions{AuthMode: "none"})
}

// AuthorizationURL constructs an OAuth 2.0 authorization redirect URL.
func (s *SSOService) AuthorizationURL(clientID, redirectURI, state string, scopes []string, codeChallenge string) string {
	if len(scopes) == 0 {
		scopes = []string{"openid", "profile", "email"}
	}
	if strings.TrimSpace(state) == "" {
		b := make([]byte, 16)
		_, _ = rand.Read(b)
		state = base64.RawURLEncoding.EncodeToString(b)
	}
	uv := url.Values{
		"response_type": {"code"},
		"client_id":     {clientID},
		"redirect_uri":  {redirectURI},
		"scope":         {strings.Join(scopes, " ")},
		"state":         {state},
	}
	if strings.TrimSpace(codeChallenge) != "" {
		uv.Set("code_challenge", codeChallenge)
		uv.Set("code_challenge_method", "S256")
	}
	return s.baseURL + "/authorize?" + uv.Encode()
}

// ExchangeCode swaps an authorization code for a Bearer token (`POST /token`).
func (s *SSOService) ExchangeCode(ctx context.Context, clientID, code, redirectURI, clientSecret, codeVerifier string) (map[string]any, error) {
	form := url.Values{
		"grant_type":   {"authorization_code"},
		"client_id":    {clientID},
		"code":         {code},
		"redirect_uri": {redirectURI},
	}
	if strings.TrimSpace(clientSecret) != "" {
		form.Set("client_secret", clientSecret)
	}
	if strings.TrimSpace(codeVerifier) != "" {
		form.Set("code_verifier", codeVerifier)
	}
	return s.http.do(ctx, "POST", s.baseURL, "/token", requestOptions{FormBody: form, AuthMode: "none"})
}

// UserInfo retrieves authenticated OIDC profile claims (`GET /userinfo`).
func (s *SSOService) UserInfo(ctx context.Context, accessToken string) (map[string]any, error) {
	opts := requestOptions{AuthMode: "bearer"}
	if strings.TrimSpace(accessToken) != "" {
		opts.AuthMode = "none"
		opts.Headers = map[string]string{"Authorization": "Bearer " + strings.TrimSpace(accessToken)}
	}
	return s.http.do(ctx, "GET", s.baseURL, "/userinfo", opts)
}

// Revoke revokes an active Bearer access token (`POST /revoke`).
func (s *SSOService) Revoke(ctx context.Context, token string) (map[string]any, error) {
	return s.http.do(ctx, "POST", s.baseURL, "/revoke", requestOptions{
		FormBody: url.Values{"token": {token}},
		AuthMode: "none",
	})
}
