package vismrit

import (
	"context"
	"crypto/ed25519"
	"crypto/rand"
	"encoding/base64"
	"encoding/json"
	"errors"
	"io"
	"net/http"
	"net/http/httptest"
	"strings"
	"testing"
)

func TestVismritGoSDK(t *testing.T) {
	srv := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		w.Header().Set("Content-Type", "application/json")
		raw, _ := io.ReadAll(r.Body)

		switch r.URL.Path {
		case "/meta":
			_ = json.NewEncoder(w).Encode(map[string]any{"status": "success", "key": r.Header.Get("X-API-Key")})
		case "/meta/whatsapp-qr/send-template":
			_ = json.NewEncoder(w).Encode(map[string]any{"status": "success", "body": string(raw)})
		case "/aadhaar":
			_ = json.NewEncoder(w).Encode(map[string]any{"status": "success", "verified": true})
		case "/token":
			_ = r.ParseForm()
			_ = json.NewEncoder(w).Encode(map[string]any{"access_token": "go_tok_1", "code_verifier": r.Form.Get("code_verifier")})
		case "/userinfo":
			_ = json.NewEncoder(w).Encode(map[string]any{"sub": "go_u1", "auth": r.Header.Get("Authorization")})
		case "/v1/publisher/properties":
			_ = json.NewEncoder(w).Encode(map[string]any{"ok": true, "property": map[string]any{"property_uid": "VTS-WEB-GO"}})
		case "/v1/advertiser/conversion":
			_ = json.NewEncoder(w).Encode(map[string]any{"ok": true, "conversion": map[string]any{"conversion_uid": "VTS-CNV-GO"}})
		default:
			w.WriteHeader(http.StatusNotFound)
			_ = json.NewEncoder(w).Encode(map[string]any{"ok": false, "error": "NOT_FOUND", "message": "Missing"})
		}
	}))
	defer srv.Close()

	ctx := context.Background()
	c := NewClient(Config{
		APIKey:         "vts_go_key",
		APIBaseURL:     srv.URL,
		LicenseBaseURL: srv.URL,
		SSOBaseURL:     srv.URL,
		AdsBaseURL:     srv.URL,
	})

	disc, err := c.Meta.Discover(ctx)
	if err != nil || disc["key"] != "vts_go_key" {
		t.Fatalf("Meta.Discover failed: %v %#v", err, disc)
	}

	sent, err := c.Meta.SendTemplate(ctx, map[string]any{
		"channel":     "wa_qr",
		"to":          "+919876543210",
		"template_id": "tpl_go",
	})
	if err != nil || !strings.Contains(sent["body"].(string), "tpl_go") {
		t.Fatalf("Meta.SendTemplate failed: %v %#v", err, sent)
	}

	aad, err := c.Gateway.Aadhaar(ctx, "123412341234")
	if err != nil || aad["verified"] != true {
		t.Fatalf("Gateway.Aadhaar failed: %v %#v", err, aad)
	}

	verifier, challenge, err := GeneratePKCEPair()
	if err != nil || len(verifier) < 43 || len(challenge) < 43 {
		t.Fatalf("GeneratePKCEPair failed: %v", err)
	}
	authURL := c.SSO.AuthorizationURL("go_cid", "https://vismrit.tech/cb", "st_go", nil, challenge)
	if !strings.Contains(authURL, "code_challenge_method=S256") {
		t.Fatalf("Unexpected authURL: %s", authURL)
	}
	tok, err := c.SSO.ExchangeCode(ctx, "go_cid", "auth_c", "https://vismrit.tech/cb", "sec", verifier)
	if err != nil || tok["access_token"] != "go_tok_1" {
		t.Fatalf("SSO.ExchangeCode failed: %v %#v", err, tok)
	}
	ui, err := c.SSO.UserInfo(ctx, "go_tok_1")
	if err != nil || ui["auth"] != "Bearer go_tok_1" {
		t.Fatalf("SSO.UserInfo failed: %v %#v", err, ui)
	}

	prop, err := c.Ads.Publisher.CreateProperty(ctx, map[string]any{
		"property_type":    "website",
		"name":             "Go Publisher",
		"domain_or_bundle": "go.example.com",
	})
	if err != nil || prop["property"].(map[string]any)["property_uid"] != "VTS-WEB-GO" {
		t.Fatalf("Ads.Publisher.CreateProperty failed: %v %#v", err, prop)
	}
	cnv, err := c.Ads.Advertiser.TrackConversion(ctx, map[string]any{
		"campaign_uid": "VTS-CMP-1",
		"event_name":   "signup",
		"value":        25,
	})
	if err != nil || cnv["conversion"].(map[string]any)["conversion_uid"] != "VTS-CNV-GO" {
		t.Fatalf("Ads.Advertiser.TrackConversion failed: %v %#v", err, cnv)
	}

	// Offline Ed25519 signature check
	pub, priv, err := ed25519.GenerateKey(rand.Reader)
	if err != nil {
		t.Fatal(err)
	}
	payloadBytes := []byte(`{"valid":true,"result_code":"LICENSE_VALID"}`)
	sig := ed25519.Sign(priv, payloadBytes)
	env := map[string]any{
		"payload":             base64.RawURLEncoding.EncodeToString(payloadBytes),
		"signature":           base64.RawURLEncoding.EncodeToString(sig),
		"signature_algorithm": "Ed25519",
		"key_id":              "go_k1",
	}
	verified, err := VerifySignedEnvelope(env, map[string]string{
		"go_k1": base64.RawURLEncoding.EncodeToString(pub),
	})
	if err != nil || verified["valid"] != true {
		t.Fatalf("VerifySignedEnvelope failed: %v %#v", err, verified)
	}

	env["payload"] = base64.RawURLEncoding.EncodeToString([]byte(`{"valid":false}`))
	_, err = VerifySignedEnvelope(env, map[string]string{
		"go_k1": base64.RawURLEncoding.EncodeToString(pub),
	})
	var apiErr *APIError
	if !errors.As(err, &apiErr) || apiErr.Code != "INVALID_SIGNATURE" {
		t.Fatalf("Expected INVALID_SIGNATURE error, got: %v", err)
	}
}
