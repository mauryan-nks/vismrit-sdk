"""VTS Ads Network client for both Publishers and Advertisers (ads.vismrit.tech)."""

from typing import Any, Dict, Iterable, Mapping, Optional


class AdsPublisherClient:
    """Publisher verification, ad serving, impression/click tracking & payout management."""

    def __init__(self, transport: Any, base_url: str = "https://ads.vismrit.tech") -> None:
        self._http = transport
        self._base = base_url.rstrip("/")

    def verify_property(
        self,
        *,
        property_id: str,
        api_key: Optional[str] = None,
        verification_token: Optional[str] = None,
        domain_or_bundle: Optional[str] = None,
    ) -> Dict[str, Any]:
        """Verify a website or mobile app property (`POST /v1/verify`)."""
        body: Dict[str, Any] = {"property_id": property_id}
        if api_key:
            body["api_key"] = api_key
        if verification_token:
            body["verification_token"] = verification_token
        if domain_or_bundle:
            body["domain_or_bundle"] = domain_or_bundle
        return self._http.request("POST", self._base, "/v1/verify", json_body=body, auth_mode="ads")

    def serve(
        self,
        *,
        property_id: str,
        unit_id: Optional[str] = None,
        format: str = "banner",
        preview: bool = False,
        api_key: Optional[str] = None,
    ) -> Dict[str, Any]:
        """Request an active ad creative and event token (`GET /v1/serve`)."""
        query: Dict[str, Any] = {"property_id": property_id, "format": format}
        if unit_id:
            query["unit_id"] = unit_id
        if preview:
            query["preview"] = "1"
        if api_key:
            query["api_key"] = api_key
        return self._http.request("GET", self._base, "/v1/serve", query=query, auth_mode="ads")

    def track_impression(self, token: str) -> Dict[str, Any]:
        """Record an ad impression (`POST /v1/impression`)."""
        return self._http.request("POST", self._base, "/v1/impression", json_body={"token": token}, auth_mode="none")

    def track_click(self, token: str) -> Dict[str, Any]:
        """Record an ad click (`POST /v1/click`)."""
        return self._http.request("POST", self._base, "/v1/click", json_body={"token": token}, auth_mode="none")

    def summary(self) -> Dict[str, Any]:
        """Fetch Publisher properties, payout requests & withdrawable wallet summary."""
        return self._http.request("GET", self._base, "/v1/publisher/summary", auth_mode="ads")

    def list_properties(self) -> Dict[str, Any]:
        """List all registered websites/apps (`GET /v1/publisher/properties`)."""
        return self._http.request("GET", self._base, "/v1/publisher/properties", auth_mode="ads")

    def create_property(
        self,
        *,
        property_type: str,
        name: str,
        domain_or_bundle: str,
        site_or_store_url: str = "",
        category: str = "technology",
        allowed_formats: Iterable[str] = ("banner", "native"),
        property_id: Optional[int] = None,
    ) -> Dict[str, Any]:
        """Create or update a website/mobile app property (`POST /v1/publisher/properties`)."""
        body: Dict[str, Any] = {
            "property_type": property_type,
            "name": name,
            "domain_or_bundle": domain_or_bundle,
            "category": category,
            "allowed_formats": list(allowed_formats),
        }
        if site_or_store_url:
            body["site_or_store_url"] = site_or_store_url
        if property_id:
            body["id"] = property_id
        return self._http.request("POST", self._base, "/v1/publisher/properties", json_body=body, auth_mode="ads")

    def create_unit(
        self,
        *,
        property_id: Any,
        name: str,
        format: str = "banner",
        size_code: str = "responsive",
    ) -> Dict[str, Any]:
        """Create an ad placement unit on a property (`POST /v1/publisher/units`)."""
        key = "property_uid" if isinstance(property_id, str) and not property_id.isdigit() else "property_id"
        return self._http.request(
            "POST",
            self._base,
            "/v1/publisher/units",
            json_body={key: property_id, "name": name, "format": format, "size_code": size_code},
            auth_mode="ads",
        )

    def deposit_earnings(self) -> Dict[str, Any]:
        """Settle pending publisher micro-earnings >= 0.01 into Wallet."""
        return self._http.request("POST", self._base, "/v1/publisher/deposit", json_body={}, auth_mode="ads")

    def payouts(self) -> Dict[str, Any]:
        """List publisher withdrawal requests & wallet balance (`GET /v1/publisher/payouts`)."""
        return self._http.request("GET", self._base, "/v1/publisher/payouts", auth_mode="api_key")

    def request_payout(
        self,
        *,
        amount: float,
        currency: str = "INR",
        payout_method: str = "upi",
        upi_id: str = "",
        account_name: str = "",
        account_number: str = "",
        ifsc: str = "",
        note: str = "",
    ) -> Dict[str, Any]:
        """Submit a withdrawal request of VTS Ads Network earnings (`POST /v1/publisher/payouts`)."""
        return self._http.request(
            "POST",
            self._base,
            "/v1/publisher/payouts",
            json_body={
                "amount": amount,
                "currency": currency,
                "payout_method": payout_method,
                "upi_id": upi_id,
                "account_name": account_name,
                "account_number": account_number,
                "ifsc": ifsc,
                "note": note,
            },
            auth_mode="api_key",
        )


class AdsAdvertiserClient:
    """Advertiser campaign management, wallet funding & conversion tracking."""

    def __init__(self, transport: Any, base_url: str = "https://ads.vismrit.tech") -> None:
        self._http = transport
        self._base = base_url.rstrip("/")

    def summary(self) -> Dict[str, Any]:
        """Fetch Advertiser campaigns, conversions & spend totals (`GET /v1/advertiser/summary`)."""
        return self._http.request("GET", self._base, "/v1/advertiser/summary", auth_mode="api_key")

    def list_campaigns(self) -> Dict[str, Any]:
        """List advertiser campaigns (`GET /v1/advertiser/campaigns`)."""
        return self._http.request("GET", self._base, "/v1/advertiser/campaigns", auth_mode="api_key")

    def create_campaign(
        self,
        *,
        title: str,
        destination_url: str,
        total_budget: float,
        headline: Optional[str] = None,
        description: str = "",
        cta_text: str = "Learn More",
        media_url: str = "",
        format: str = "banner",
        target_platform: str = "all",
        pricing_model: str = "cpc",
        bid_amount: Optional[float] = None,
    ) -> Dict[str, Any]:
        """Create and fund an advertiser campaign from Wallet (`POST /v1/advertiser/campaigns`)."""
        body: Dict[str, Any] = {
            "title": title,
            "headline": headline or title,
            "description": description,
            "cta_text": cta_text,
            "destination_url": destination_url,
            "media_url": media_url,
            "format": format,
            "target_platform": target_platform,
            "pricing_model": pricing_model,
            "total_budget": total_budget,
        }
        if bid_amount is not None:
            body["bid_amount"] = bid_amount
        return self._http.request("POST", self._base, "/v1/advertiser/campaigns", json_body=body, auth_mode="api_key")

    def toggle_campaign(self, campaign_id: Any) -> Dict[str, Any]:
        """Pause or resume a campaign (`POST /v1/advertiser/campaigns/toggle`)."""
        key = "campaign_uid" if isinstance(campaign_id, str) and not campaign_id.isdigit() else "campaign_id"
        return self._http.request("POST", self._base, "/v1/advertiser/campaigns/toggle", json_body={key: campaign_id}, auth_mode="api_key")

    def fund_campaign(self, campaign_id: Any, amount: float) -> Dict[str, Any]:
        """Top up an advertiser campaign budget from Wallet (`POST /v1/advertiser/campaigns/fund`)."""
        key = "campaign_uid" if isinstance(campaign_id, str) and not campaign_id.isdigit() else "campaign_id"
        return self._http.request(
            "POST",
            self._base,
            "/v1/advertiser/campaigns/fund",
            json_body={key: campaign_id, "amount": amount},
            auth_mode="api_key",
        )

    def track_conversion(
        self,
        *,
        campaign_id: Any,
        event_name: str = "conversion",
        value: float = 0.0,
        currency: str = "INR",
        click_token: str = "",
        metadata: Optional[Mapping[str, Any]] = None,
    ) -> Dict[str, Any]:
        """Record an advertiser conversion event (`POST /v1/advertiser/conversion`)."""
        key = "campaign_uid" if isinstance(campaign_id, str) and not campaign_id.isdigit() else "campaign_id"
        body: Dict[str, Any] = {
            key: campaign_id,
            "event_name": event_name,
            "value": value,
            "currency": currency,
        }
        if click_token:
            body["click_token"] = click_token
        if metadata:
            body["metadata"] = dict(metadata)
        return self._http.request("POST", self._base, "/v1/advertiser/conversion", json_body=body, auth_mode="api_key")


class AdsClient:
    """Combined entry point exposing `.publisher` and `.advertiser` clients."""

    def __init__(self, transport: Any, base_url: str = "https://ads.vismrit.tech") -> None:
        self.publisher = AdsPublisherClient(transport, base_url)
        self.advertiser = AdsAdvertiserClient(transport, base_url)
