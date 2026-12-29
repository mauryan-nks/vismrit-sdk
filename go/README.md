# Vismrit Go SDK (`github.com/mauryan-nks/vismrit-sdk/go`)

Zero external dependency Go 1.22+ client covering Meta, API Gateway, Licensing, OAuth SSO, and VTS Ads Network.

```bash
go get github.com/mauryan-nks/vismrit-sdk/go@v1.0.0
```

```go
package main

import (
	"context"
	vismrit "github.com/mauryan-nks/vismrit-sdk/go"
)

func main() {
	ctx := context.Background()
	c := vismrit.NewClient(vismrit.Config{APIKey: "YOUR_API_KEY"})

	_, _ = c.Meta.SendTemplate(ctx, map[string]any{
		"channel":     "whatsapp-official",
		"to":          "+919876543210",
		"template_id": "tpl_1",
	})
	_, _ = c.Gateway.PAN(ctx, "ABCDE1234F")
	_, _ = c.License.Verify(ctx, map[string]any{
		"product_code": "MYAPP",
		"license_key":  "EVS-KEY-123",
	}, nil, true)
	_, _ = c.Ads.Publisher.Serve(ctx, map[string]any{"property_id": "VTS-WEB-XXXX"})
	_, _ = c.Ads.Advertiser.TrackConversion(ctx, map[string]any{"campaign_uid": "VTS-CMP-XXXX", "event_name": "signup"})
}
```
