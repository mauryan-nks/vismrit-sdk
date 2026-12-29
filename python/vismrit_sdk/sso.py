"""Vismrit OAuth 2.0 / OIDC SSO client with S256 PKCE helpers."""

import base64
import hashlib
import secrets
import urllib.parse
from typing import Any, Dict, Iterable, Optional, Tuple


class SsoClient:
    """Handle OAuth 2.0 authorization URLs, PKCE S256, token exchange, userinfo & revocation."""

    def __init__(self, transport: Any, base_url: str = "https://sso.vismrit.tech") -> None:
        self._http = transport
        self._base = base_url.rstrip("/")

    @staticmethod
    def generate_pkce_pair(length: int = 64) -> Tuple[str, str]:
        """Generate `(code_verifier, code_challenge)` for OAuth2 PKCE S256."""
        raw = secrets.token_urlsafe(max(32, min(96, length)))
        verifier = raw[:96]
        digest = hashlib.sha256(verifier.encode("ascii")).digest()
        challenge = base64.urlsafe_b64encode(digest).decode("ascii").rstrip("=")
        return verifier, challenge

    def openid_configuration(self) -> Dict[str, Any]:
        """Fetch OpenID Connect discovery metadata (`/.well-known/openid-configuration`)."""
        return self._http.request("GET", self._base, "/.well-known/openid-configuration", auth_mode="none")

    def authorization_url(
        self,
        *,
        client_id: str,
        redirect_uri: str,
        state: Optional[str] = None,
        scopes: Iterable[str] = ("openid", "profile", "email"),
        code_challenge: Optional[str] = None,
        code_challenge_method: str = "S256",
    ) -> str:
        """Build the browser authorization URL (`sso.vismrit.tech/authorize`)."""
        params: Dict[str, str] = {
            "response_type": "code",
            "client_id": client_id,
            "redirect_uri": redirect_uri,
            "scope": " ".join(scopes),
            "state": state or secrets.token_urlsafe(16),
        }
        if code_challenge:
            params["code_challenge"] = code_challenge
            params["code_challenge_method"] = code_challenge_method
        return f"{self._base}/authorize?{urllib.parse.urlencode(params)}"

    def exchange_code(
        self,
        *,
        client_id: str,
        code: str,
        redirect_uri: str,
        client_secret: Optional[str] = None,
        code_verifier: Optional[str] = None,
    ) -> Dict[str, Any]:
        """Exchange an authorization code for a Bearer access token (`POST /token`)."""
        form: Dict[str, Any] = {
            "grant_type": "authorization_code",
            "client_id": client_id,
            "code": code,
            "redirect_uri": redirect_uri,
        }
        if client_secret:
            form["client_secret"] = client_secret
        if code_verifier:
            form["code_verifier"] = code_verifier
        return self._http.request("POST", self._base, "/token", form_body=form, auth_mode="none")

    def userinfo(self, access_token: Optional[str] = None) -> Dict[str, Any]:
        """Fetch authenticated OIDC user claims (`GET /userinfo`)."""
        headers = {"Authorization": f"Bearer {access_token}"} if access_token else None
        return self._http.request("GET", self._base, "/userinfo", headers=headers, auth_mode="none" if access_token else "bearer")

    def revoke(self, token: str) -> Dict[str, Any]:
        """Revoke an active SSO Bearer token (`POST /revoke`)."""
        return self._http.request("POST", self._base, "/revoke", form_body={"token": token}, auth_mode="none")
