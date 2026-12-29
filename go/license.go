package vismrit

import (
	"context"
	"crypto/ed25519"
	"encoding/base64"
	"encoding/json"
	"strings"
)

// LicenseService verifies software licenses and validates Ed25519 signed envelopes.
type LicenseService struct {
	http    *httpTransport
	baseURL string
}

// PublicKey fetches the active Ed25519 public key (`GET /license/v1/public-key`).
func (s *LicenseService) PublicKey(ctx context.Context) (map[string]any, error) {
	return s.http.do(ctx, "GET", s.baseURL, "/license/v1/public-key", requestOptions{AuthMode: "none"})
}

// Verify calls `POST /license/v1/verify` and optionally checks the Ed25519 envelope signature.
func (s *LicenseService) Verify(ctx context.Context, params map[string]any, trustedKeys map[string]string, verifySignature bool) (map[string]any, error) {
	env, err := s.http.do(ctx, "POST", s.baseURL, "/license/v1/verify", requestOptions{
		JSONBody: params,
		AuthMode: "none",
	})
	if err != nil || !verifySignature {
		return env, err
	}
	return s.resolveAndVerifyEnvelope(ctx, env, trustedKeys)
}

// VerifyEVSPanel calls `POST /license/v1/verify/evspanel`.
func (s *LicenseService) VerifyEVSPanel(ctx context.Context, params map[string]any, trustedKeys map[string]string, verifySignature bool) (map[string]any, error) {
	env, err := s.http.do(ctx, "POST", s.baseURL, "/license/v1/verify/evspanel", requestOptions{
		JSONBody: params,
		AuthMode: "none",
	})
	if err != nil || !verifySignature {
		return env, err
	}
	return s.resolveAndVerifyEnvelope(ctx, env, trustedKeys)
}

func (s *LicenseService) resolveAndVerifyEnvelope(ctx context.Context, env map[string]any, trustedKeys map[string]string) (map[string]any, error) {
	keys := make(map[string]string, len(trustedKeys))
	for k, v := range trustedKeys {
		keys[k] = v
	}
	if len(keys) == 0 {
		pk, err := s.PublicKey(ctx)
		if err != nil {
			return nil, err
		}
		kid, _ := pk["key_id"].(string)
		pub, _ := pk["public_key"].(string)
		if kid != "" && pub != "" {
			keys[kid] = pub
		}
	}
	payload, err := VerifySignedEnvelope(env, keys)
	if err != nil {
		return nil, err
	}
	out := copyMap(payload)
	out["envelope"] = env
	out["payload"] = payload
	return out, nil
}

// VerifySignedEnvelope validates a signed response envelope offline using Ed25519.
func VerifySignedEnvelope(envelope map[string]any, trustedPublicKeys map[string]string) (map[string]any, error) {
	for _, field := range []string{"payload", "signature", "signature_algorithm", "key_id"} {
		v, ok := envelope[field].(string)
		if !ok || strings.TrimSpace(v) == "" {
			return nil, &APIError{StatusCode: 422, Code: "INCOMPLETE_ENVELOPE", Message: "Signed envelope is missing '" + field + "'."}
		}
	}
	if alg, _ := envelope["signature_algorithm"].(string); alg != "Ed25519" {
		return nil, &APIError{StatusCode: 422, Code: "UNSUPPORTED_ALG", Message: "Unsupported signature algorithm."}
	}

	keyID, _ := envelope["key_id"].(string)
	pubB64, ok := trustedPublicKeys[keyID]
	if !ok {
		return nil, &APIError{StatusCode: 403, Code: "UNTRUSTED_KEY", Message: "Signing key '" + keyID + "' is not trusted."}
	}

	pubBytes, err := decodeBase64URL(pubB64)
	if err != nil || len(pubBytes) != ed25519.PublicKeySize {
		return nil, &APIError{StatusCode: 422, Code: "INVALID_PUBLIC_KEY", Message: "Trusted Ed25519 public key has invalid length."}
	}
	payloadStr, _ := envelope["payload"].(string)
	sigStr, _ := envelope["signature"].(string)
	jsonBytes, err := decodeBase64URL(payloadStr)
	if err != nil {
		return nil, &APIError{StatusCode: 422, Code: "MALFORMED_ENVELOPE", Message: "Invalid base64url payload."}
	}
	sigBytes, err := decodeBase64URL(sigStr)
	if err != nil || len(sigBytes) != ed25519.SignatureSize || !ed25519.Verify(ed25519.PublicKey(pubBytes), jsonBytes, sigBytes) {
		return nil, &APIError{StatusCode: 403, Code: "INVALID_SIGNATURE", Message: "License response signature is invalid."}
	}

	var decoded map[string]any
	if err := json.Unmarshal(jsonBytes, &decoded); err != nil {
		return nil, &APIError{StatusCode: 422, Code: "INVALID_PAYLOAD", Message: "Verified payload must be a JSON object."}
	}
	return decoded, nil
}

func decodeBase64URL(s string) ([]byte, error) {
	trimmed := strings.TrimSpace(s)
	return base64.RawURLEncoding.DecodeString(strings.TrimRight(trimmed, "="))
}
