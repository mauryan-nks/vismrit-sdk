package vismrit

import (
	"context"
	"strings"
)

// MetaService provides access to Meta Suite v3 (WhatsApp QR, Official WhatsApp, Instagram, Facebook).
type MetaService struct {
	http    *httpTransport
	baseURL string
}

var channelSlugMap = map[string]string{
	"wa_qr":             "whatsapp-qr",
	"qr":                "whatsapp-qr",
	"whatsapp_qr":       "whatsapp-qr",
	"whatsapp-qr":       "whatsapp-qr",
	"wa_official":       "whatsapp-official",
	"official":          "whatsapp-official",
	"whatsapp_official": "whatsapp-official",
	"whatsapp-official": "whatsapp-official",
	"instagram":         "instagram",
	"ig":                "instagram",
	"facebook":          "facebook",
	"fb":                "facebook",
}

func normalizeMetaChannel(channel string) string {
	c := strings.ToLower(strings.TrimSpace(channel))
	if c == "" {
		return ""
	}
	if mapped, ok := channelSlugMap[c]; ok {
		return mapped
	}
	return c
}

// Discover fetches Meta Suite v3 endpoints and connection counts.
func (s *MetaService) Discover(ctx context.Context) (map[string]any, error) {
	return s.http.do(ctx, "GET", s.baseURL, "/meta", requestOptions{})
}

// Connections lists active channel connections (`vts_meta_id`, status, identity).
func (s *MetaService) Connections(ctx context.Context, channel string) (map[string]any, error) {
	slug := normalizeMetaChannel(channel)
	path := "/meta/connections"
	if slug != "" {
		path = "/meta/" + slug + "/connections"
	}
	return s.http.do(ctx, "GET", s.baseURL, path, requestOptions{})
}

// Templates lists available message templates across all or one specific channel.
func (s *MetaService) Templates(ctx context.Context, channel string) (map[string]any, error) {
	slug := normalizeMetaChannel(channel)
	path := "/meta/templates"
	if slug != "" {
		path = "/meta/" + slug + "/templates"
	}
	return s.http.do(ctx, "GET", s.baseURL, path, requestOptions{})
}

// Send dispatches a message (`channel`, `to`, `vts_meta_id`, `message` / `template_id`).
func (s *MetaService) Send(ctx context.Context, params map[string]any) (map[string]any, error) {
	body := copyMap(params)
	chStr, _ := body["channel"].(string)
	slug := normalizeMetaChannel(chStr)
	delete(body, "channel")
	path := "/meta/send"
	if slug != "" {
		path = "/meta/" + slug
	}
	return s.http.do(ctx, "POST", s.baseURL, path, requestOptions{JSONBody: body})
}

// SendTemplate explicitly sends an approved template message (`send-template`).
func (s *MetaService) SendTemplate(ctx context.Context, params map[string]any) (map[string]any, error) {
	body := copyMap(params)
	chStr, _ := body["channel"].(string)
	slug := normalizeMetaChannel(chStr)
	delete(body, "channel")
	body["template_mode"] = "template"
	path := "/meta/send-template"
	if slug != "" {
		path = "/meta/" + slug + "/send-template"
	}
	return s.http.do(ctx, "POST", s.baseURL, path, requestOptions{JSONBody: body})
}

// SendNoTemplate sends a free-form message outside template mode (`no-template`).
func (s *MetaService) SendNoTemplate(ctx context.Context, params map[string]any) (map[string]any, error) {
	body := copyMap(params)
	chStr, _ := body["channel"].(string)
	slug := normalizeMetaChannel(chStr)
	delete(body, "channel")
	body["template_mode"] = "no_template"
	path := "/meta/send"
	if slug != "" {
		path = "/meta/" + slug + "/no-template"
	}
	return s.http.do(ctx, "POST", s.baseURL, path, requestOptions{JSONBody: body})
}

func copyMap(in map[string]any) map[string]any {
	out := make(map[string]any, len(in))
	for k, v := range in {
		out[k] = v
	}
	return out
}
