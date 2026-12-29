package vismrit

import (
	"context"
	"fmt"
	"net/url"
	"strings"
)

// GatewayService invokes api-v3.vismrit.tech KYC & utility verification endpoints.
type GatewayService struct {
	http    *httpTransport
	baseURL string
}

// Call invokes any gateway endpoint (`/{slug}` or `/{slug}/{action}`).
func (s *GatewayService) Call(ctx context.Context, method, slug, action string, payload map[string]any, query map[string]any) (map[string]any, error) {
	cleanSlug := strings.Trim(slug, "/")
	path := "/" + cleanSlug
	if strings.Trim(action, "/") != "" {
		path += "/" + strings.Trim(action, "/")
	}

	uv := url.Values{}
	for k, v := range query {
		if v != nil {
			uv.Set(k, fmt.Sprint(v))
		}
	}

	upper := strings.ToUpper(firstNonEmpty(method, "POST"))
	if upper == "GET" {
		for k, v := range payload {
			if v != nil {
				uv.Set(k, fmt.Sprint(v))
			}
		}
		return s.http.do(ctx, "GET", s.baseURL, path, requestOptions{Query: uv})
	}
	return s.http.do(ctx, upper, s.baseURL, path, requestOptions{Query: uv, JSONBody: payload})
}

func (s *GatewayService) PAN(ctx context.Context, pan string) (map[string]any, error) {
	return s.Call(ctx, "POST", "pan", "", map[string]any{"pan": pan}, nil)
}

func (s *GatewayService) GST(ctx context.Context, gstin string) (map[string]any, error) {
	return s.Call(ctx, "POST", "gst", "", map[string]any{"gstin": gstin}, nil)
}

func (s *GatewayService) Aadhaar(ctx context.Context, aadhaar string) (map[string]any, error) {
	return s.Call(ctx, "POST", "aadhaar", "", map[string]any{"aadhaar": aadhaar}, nil)
}

func (s *GatewayService) Pincode(ctx context.Context, pincode string) (map[string]any, error) {
	return s.Call(ctx, "POST", "pincode", "", map[string]any{"pincode": pincode}, nil)
}

func (s *GatewayService) IPLookup(ctx context.Context, ip string) (map[string]any, error) {
	return s.Call(ctx, "POST", "ip", "", map[string]any{"ip": ip}, nil)
}

func (s *GatewayService) EmailVerify(ctx context.Context, email string) (map[string]any, error) {
	return s.Call(ctx, "POST", "email", "", map[string]any{"email": email}, nil)
}

func (s *GatewayService) SEOAudit(ctx context.Context, targetURL string) (map[string]any, error) {
	return s.Call(ctx, "POST", "seo", "", map[string]any{"url": targetURL}, nil)
}

func (s *GatewayService) Udyam(ctx context.Context, udyamNumber string) (map[string]any, error) {
	return s.Call(ctx, "POST", "udyam", "", map[string]any{"udyam_number": udyamNumber}, nil)
}

func (s *GatewayService) MobileSearch(ctx context.Context, query string) (map[string]any, error) {
	return s.Call(ctx, "GET", "mobile", "search", nil, map[string]any{"q": query})
}
