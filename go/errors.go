package vismrit

import "fmt"

// APIError represents an HTTP 4xx/5xx error or offline Ed25519 signature failure.
type APIError struct {
	StatusCode int
	Code       string
	Message    string
	Payload    map[string]any
}

func (e *APIError) Error() string {
	if e.Code != "" {
		return fmt.Sprintf("vismrit (%d %s): %s", e.StatusCode, e.Code, e.Message)
	}
	return fmt.Sprintf("vismrit (%d): %s", e.StatusCode, e.Message)
}
