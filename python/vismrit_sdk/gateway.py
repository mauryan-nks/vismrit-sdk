"""Utility & Verification API Gateway client (api-v3.vismrit.tech)."""

from typing import Any, Dict, Mapping, Optional


class GatewayClient:
    """Invoke subscription APIs (PAN, GST, Aadhaar, Pincode, IP, SEO, Udyam, Image, etc.)."""

    def __init__(self, transport: Any, base_url: str = "https://api-v3.vismrit.tech") -> None:
        self._http = transport
        self._base = base_url.rstrip("/")

    def call(
        self,
        slug: str,
        payload: Optional[Mapping[str, Any]] = None,
        *,
        action: Optional[str] = None,
        method: str = "POST",
        query: Optional[Mapping[str, Any]] = None,
    ) -> Dict[str, Any]:
        """Call any dynamic gateway endpoint `/{slug}` or `/{slug}/{action}`."""
        clean_slug = slug.strip("/")
        path = f"/{clean_slug}/{action.strip('/')}" if action else f"/{clean_slug}"
        upper_method = method.upper()
        if upper_method == "GET":
            merged_query = dict(query or {})
            if payload:
                merged_query.update(payload)
            return self._http.request("GET", self._base, path, query=merged_query)
        return self._http.request(upper_method, self._base, path, query=query, json_body=dict(payload or {}))

    def pan(self, pan_number: str, **extra: Any) -> Dict[str, Any]:
        """Verify PAN card details."""
        return self.call("pan", {"pan": pan_number, **extra})

    def gst(self, gstin: str, **extra: Any) -> Dict[str, Any]:
        """Look up GSTIN taxpayer details."""
        return self.call("gst", {"gstin": gstin, **extra})

    def aadhaar(self, aadhaar_number: str, **extra: Any) -> Dict[str, Any]:
        """Validate or initiate Aadhaar verification."""
        return self.call("aadhaar", {"aadhaar": aadhaar_number, **extra})

    def pincode(self, pincode: str) -> Dict[str, Any]:
        """Look up postal/pincode locations."""
        return self.call("pincode", {"pincode": pincode})

    def ip_lookup(self, ip: str) -> Dict[str, Any]:
        """Look up IP geolocation and ASN metadata."""
        return self.call("ip", {"ip": ip})

    def email_verify(self, email: str) -> Dict[str, Any]:
        """Verify deliverability and MX records for an email address."""
        return self.call("email", {"email": email})

    def seo_audit(self, url: str, **extra: Any) -> Dict[str, Any]:
        """Run an on-page SEO audit for a URL."""
        return self.call("seo", {"url": url, **extra})

    def udyam(self, udyam_number: str, **extra: Any) -> Dict[str, Any]:
        """Look up MSME Udyam registration details."""
        return self.call("udyam", {"udyam_number": udyam_number, **extra})

    def mobile_search(self, query: str) -> Dict[str, Any]:
        """Search workspace mobile/API catalog."""
        return self._http.request("GET", self._base, "/mobile/search", query={"q": query})
