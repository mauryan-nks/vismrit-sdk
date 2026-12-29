"""Meta Suite Developer API v3 client (WhatsApp QR, Official WhatsApp, Instagram, Facebook)."""

from typing import Any, Dict, Mapping, Optional

_CHANNEL_MAP = {
    "wa_qr": "whatsapp-qr",
    "qr": "whatsapp-qr",
    "whatsapp_qr": "whatsapp-qr",
    "whatsapp-qr": "whatsapp-qr",
    "wa_official": "whatsapp-official",
    "official": "whatsapp-official",
    "whatsapp_official": "whatsapp-official",
    "whatsapp-official": "whatsapp-official",
    "instagram": "instagram",
    "ig": "instagram",
    "facebook": "facebook",
    "fb": "facebook",
}


def _channel_slug(channel: Optional[str]) -> str:
    if not channel:
        return ""
    raw = str(channel).strip().lower()
    return _CHANNEL_MAP.get(raw, raw)


class MetaClient:
    """Interact with api-v3.vismrit.tech/meta/* separated messaging APIs."""

    def __init__(self, transport: Any, base_url: str = "https://api-v3.vismrit.tech") -> None:
        self._http = transport
        self._base = base_url.rstrip("/")

    def discover(self) -> Dict[str, Any]:
        """Return Meta Suite v3 discovery metadata, counts, and separated channel routes."""
        return self._http.request("GET", self._base, "/meta")

    def connections(self, channel: Optional[str] = None) -> Dict[str, Any]:
        """List connected accounts (`vts_meta_id`, phone/handle, status)."""
        slug = _channel_slug(channel)
        if slug:
            return self._http.request("GET", self._base, f"/meta/{slug}/connections")
        return self._http.request("GET", self._base, "/meta/connections")

    def templates(self, channel: Optional[str] = None) -> Dict[str, Any]:
        """List available message templates with `template_id` and `meta_template_id`."""
        slug = _channel_slug(channel)
        if slug:
            return self._http.request("GET", self._base, f"/meta/{slug}/templates")
        return self._http.request("GET", self._base, "/meta/templates")

    def send(
        self,
        *,
        to: str,
        channel: Optional[str] = None,
        vts_meta_id: Optional[str] = None,
        connection_id: Optional[str] = None,
        message: Optional[str] = None,
        template_id: Optional[str] = None,
        template_name: Optional[str] = None,
        variables: Optional[Any] = None,
        media_url: Optional[str] = None,
        media_type: Optional[str] = None,
        extra: Optional[Mapping[str, Any]] = None,
    ) -> Dict[str, Any]:
        """Dispatch a template or free-form message across any Meta channel."""
        slug = _channel_slug(channel)
        path = f"/meta/{slug}" if slug else "/meta/send"
        payload: Dict[str, Any] = {"to": to}
        if vts_meta_id:
            payload["vts_meta_id"] = vts_meta_id
        if connection_id:
            payload["connection_id"] = connection_id
        if message is not None:
            payload["message"] = message
        if template_id:
            payload["template_id"] = template_id
        if template_name:
            payload["template_name"] = template_name
        if variables is not None:
            payload["variables"] = variables
        if media_url:
            payload["media_url"] = media_url
        if media_type:
            payload["media_type"] = media_type
        if extra:
            payload.update(extra)
        return self._http.request("POST", self._base, path, json_body=payload)

    def send_template(
        self,
        *,
        channel: Optional[str] = None,
        to: str,
        template_id: Optional[str] = None,
        template_name: Optional[str] = None,
        vts_meta_id: Optional[str] = None,
        variables: Optional[Any] = None,
        media_url: Optional[str] = None,
        extra: Optional[Mapping[str, Any]] = None,
    ) -> Dict[str, Any]:
        """Explicitly send an approved template message (`send-template`)."""
        slug = _channel_slug(channel)
        path = f"/meta/{slug}/send-template" if slug else "/meta/send-template"
        payload: Dict[str, Any] = {"to": to, "template_mode": "template"}
        if vts_meta_id:
            payload["vts_meta_id"] = vts_meta_id
        if template_id:
            payload["template_id"] = template_id
        if template_name:
            payload["template_name"] = template_name
        if variables is not None:
            payload["variables"] = variables
        if media_url:
            payload["media_url"] = media_url
        if extra:
            payload.update(extra)
        return self._http.request("POST", self._base, path, json_body=payload)

    def send_no_template(
        self,
        *,
        channel: str,
        to: str,
        message: str,
        vts_meta_id: Optional[str] = None,
        media_url: Optional[str] = None,
        extra: Optional[Mapping[str, Any]] = None,
    ) -> Dict[str, Any]:
        """Explicitly send a free-form non-template message (`no-template`)."""
        slug = _channel_slug(channel)
        path = f"/meta/{slug}/no-template" if slug else "/meta/send"
        payload: Dict[str, Any] = {"to": to, "message": message, "template_mode": "no_template"}
        if vts_meta_id:
            payload["vts_meta_id"] = vts_meta_id
        if media_url:
            payload["media_url"] = media_url
        if extra:
            payload.update(extra)
        return self._http.request("POST", self._base, path, json_body=payload)
