"""Exceptions raised by the Vismrit SDK."""

from typing import Any, Optional


class VismritApiError(Exception):
    """Raised when a Vismrit HTTP endpoint returns a 4xx/5xx error response."""

    def __init__(
        self,
        message: str,
        status_code: int = 0,
        code: Optional[str] = None,
        payload: Any = None,
    ) -> None:
        super().__init__(message)
        self.message = message
        self.status_code = status_code
        self.code = code
        self.payload = payload


class VismritSignatureError(VismritApiError):
    """Raised when offline Ed25519 signature verification fails on a license envelope."""
