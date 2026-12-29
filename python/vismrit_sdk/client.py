"""Shared HTTP transport and top-level Vismrit unified SDK client."""

import json
import urllib.error
import urllib.parse
import urllib.request
from typing import Any, Dict, Mapping, Optional

from .ads import AdsClient
from .exceptions import VismritApiError
from .gateway import GatewayClient
from .license import LicenseClient
from .meta import MetaClient
from .sso import SsoClient


class HttpTransport:
    """Lightweight stdlib HTTP/JSON/Form client for Vismrit services."""

    def __init__(
        self,
        api_key: str = "",
        property_api_key: str = "",
        access_token: str = "",
        timeout: float = 30.0,
        user_agent: str = "vismrit-sdk-python/1.0.0",
    ) -> None:
        self.api_key = api_key.strip()
        self.property_api_key = property_api_key.strip()
        self.access_token = access_token.strip()
        self.timeout = float(timeout)
        self.user_agent = user_agent

    def request(
        self,
        method: str,
        base_url: str,
        path: str,
        *,
        query: Optional[Mapping[str, Any]] = None,
        json_body: Optional[Mapping[str, Any]] = None,
        form_body: Optional[Mapping[str, Any]] = None,
        headers: Optional[Mapping[str, str]] = None,
        auth_mode: str = "api_key",
    ) -> Dict[str, Any]:
        """Execute an HTTP request and decode its JSON payload."""
        clean_base = base_url.rstrip("/")
        clean_path = "/" + path.lstrip("/") if path else ""
        url = f"{clean_base}{clean_path}"
        if query:
            filtered = {k: v for k, v in query.items() if v is not None and v != ""}
            if filtered:
                url = f"{url}?{urllib.parse.urlencode(filtered)}"

        req_headers: Dict[str, str] = {
            "Accept": "application/json",
            "User-Agent": self.user_agent,
        }
        if auth_mode == "api_key" and self.api_key:
            req_headers["X-API-Key"] = self.api_key
        elif auth_mode == "ads":
            key = self.api_key or self.property_api_key
            if key:
                req_headers["X-API-Key"] = key
                req_headers["X-VTS-Api-Key"] = key
        elif auth_mode == "bearer" and self.access_token:
            req_headers["Authorization"] = f"Bearer {self.access_token}"

        data: Optional[bytes] = None
        if json_body is not None:
            data = json.dumps(json_body, separators=(",", ":")).encode("utf-8")
            req_headers["Content-Type"] = "application/json"
        elif form_body is not None:
            clean_form = {k: str(v) for k, v in form_body.items() if v is not None}
            data = urllib.parse.urlencode(clean_form).encode("utf-8")
            req_headers["Content-Type"] = "application/x-www-form-urlencoded"

        if headers:
            req_headers.update({str(k): str(v) for k, v in headers.items()})

        req = urllib.request.Request(url, data=data, headers=req_headers, method=method.upper())
        try:
            with urllib.request.urlopen(req, timeout=self.timeout) as resp:
                raw = resp.read().decode("utf-8", errors="replace")
                return self._decode_response(raw, resp.status)
        except urllib.error.HTTPError as exc:
            raw = exc.read().decode("utf-8", errors="replace") if exc.fp else str(exc)
            decoded = self._safe_json(raw)
            msg = self._extract_error_message(decoded, f"HTTP {exc.code} calling {path}")
            code = decoded.get("error") or decoded.get("code") or decoded.get("result_code") if isinstance(decoded, dict) else None
            raise VismritApiError(msg, status_code=exc.code, code=str(code) if code else None, payload=decoded) from exc
        except urllib.error.URLError as exc:
            raise VismritApiError(f"Network error calling {url}: {exc.reason}", status_code=0) from exc

    @staticmethod
    def _safe_json(raw: str) -> Any:
        try:
            return json.loads(raw)
        except Exception:
            return {"raw": raw}

    def _decode_response(self, raw: str, status_code: int) -> Dict[str, Any]:
        if not raw.strip():
            return {"ok": True, "status_code": status_code}
        parsed = self._safe_json(raw)
        if isinstance(parsed, dict):
            return parsed
        return {"data": parsed, "status_code": status_code}

    @staticmethod
    def _extract_error_message(payload: Any, fallback: str) -> str:
        if isinstance(payload, dict):
            for key in ("message", "error_description", "error"):
                val = payload.get(key)
                if isinstance(val, str) and val.strip():
                    return val.strip()
        return fallback


class VismritClient:
    """Unified Vismrit Tech SDK across Meta, API Gateway, License, OAuth SSO, and Ads."""

    def __init__(
        self,
        *,
        api_key: str = "",
        property_api_key: str = "",
        access_token: str = "",
        api_base_url: str = "https://api-v3.vismrit.tech",
        license_base_url: str = "https://licenses.vismrit.tech",
        sso_base_url: str = "https://sso.vismrit.tech",
        ads_base_url: str = "https://ads.vismrit.tech",
        timeout: float = 30.0,
    ) -> None:
        self.transport = HttpTransport(
            api_key=api_key,
            property_api_key=property_api_key,
            access_token=access_token,
            timeout=timeout,
        )
        self.meta = MetaClient(self.transport, api_base_url)
        self.gateway = GatewayClient(self.transport, api_base_url)
        self.license = LicenseClient(self.transport, license_base_url)
        self.sso = SsoClient(self.transport, sso_base_url)
        self.ads = AdsClient(self.transport, ads_base_url)
