"""Vismrit Licensing API v1 client + offline Ed25519 envelope verification."""

import base64
import json
from typing import Any, Dict, Mapping, Optional

from cryptography.exceptions import InvalidSignature
from cryptography.hazmat.primitives.asymmetric.ed25519 import Ed25519PublicKey

from .exceptions import VismritSignatureError


def b64url_decode(data: str) -> bytes:
    """Decode unpadded or padded Base64Url strings into raw bytes."""
    padded = data.strip() + "=" * ((4 - len(data.strip()) % 4) % 4)
    return base64.urlsafe_b64decode(padded.encode("ascii"))


class LicenseClient:
    """Verify Vismrit / EVS software licenses and validate Ed25519 signed envelopes."""

    def __init__(self, transport: Any, base_url: str = "https://licenses.vismrit.tech") -> None:
        self._http = transport
        self._base = base_url.rstrip("/")

    def public_key(self) -> Dict[str, Any]:
        """Fetch the active Ed25519 signing public key & key_id (`GET /license/v1/public-key`)."""
        return self._http.request("GET", self._base, "/license/v1/public-key", auth_mode="none")

    def verify(
        self,
        *,
        product_code: str,
        license_key: str,
        domain: Optional[str] = None,
        hostname: Optional[str] = None,
        instance_id: Optional[str] = None,
        ip: Optional[str] = None,
        version: Optional[str] = None,
        trusted_public_keys: Optional[Mapping[str, str]] = None,
        verify_signature: bool = False,
    ) -> Dict[str, Any]:
        """Call `POST /license/v1/verify` and optionally verify/unwrap its Ed25519 envelope."""
        body: Dict[str, Any] = {
            "product_code": product_code,
            "license_key": license_key,
        }
        if domain:
            body["domain"] = domain
        if hostname:
            body["hostname"] = hostname
        if instance_id:
            body["instance_id"] = instance_id
        if ip:
            body["ip"] = ip
        if version:
            body["version"] = version

        envelope = self._http.request("POST", self._base, "/license/v1/verify", json_body=body, auth_mode="none")
        if verify_signature:
            keys = dict(trusted_public_keys or {})
            if not keys:
                pk = self.public_key()
                if pk.get("key_id") and pk.get("public_key"):
                    keys[str(pk["key_id"])] = str(pk["public_key"])
            payload = self.verify_signed_envelope(envelope, keys)
            return {"envelope": envelope, "payload": payload, **payload}
        return envelope

    def verify_evspanel(
        self,
        *,
        mode: str = "license_key",
        license_key: Optional[str] = None,
        ip: Optional[str] = None,
        hostname: Optional[str] = None,
        trusted_public_keys: Optional[Mapping[str, str]] = None,
        verify_signature: bool = False,
    ) -> Dict[str, Any]:
        """Call `POST /license/v1/verify/evspanel` (`mode` = `ip` or `license_key`)."""
        body: Dict[str, Any] = {"mode": mode}
        if license_key:
            body["license_key"] = license_key
        if ip:
            body["ip"] = ip
        if hostname:
            body["hostname"] = hostname

        envelope = self._http.request("POST", self._base, "/license/v1/verify/evspanel", json_body=body, auth_mode="none")
        if verify_signature:
            keys = dict(trusted_public_keys or {})
            if not keys:
                pk = self.public_key()
                if pk.get("key_id") and pk.get("public_key"):
                    keys[str(pk["key_id"])] = str(pk["public_key"])
            payload = self.verify_signed_envelope(envelope, keys)
            return {"envelope": envelope, "payload": payload, **payload}
        return envelope

    @staticmethod
    def verify_signed_envelope(envelope: Mapping[str, Any], trusted_public_keys: Mapping[str, str]) -> Dict[str, Any]:
        """Offline Ed25519 signature check matching SignedEnvelopeService::verify()."""
        for field in ("payload", "signature", "signature_algorithm", "key_id"):
            if not isinstance(envelope.get(field), str) or not str(envelope[field]):
                raise VismritSignatureError(f"Signed envelope is missing '{field}'.", status_code=422, code="INCOMPLETE_ENVELOPE")

        if envelope["signature_algorithm"] != "Ed25519":
            raise VismritSignatureError("Unsupported signature algorithm.", status_code=422, code="UNSUPPORTED_ALG")

        key_id = str(envelope["key_id"])
        if key_id not in trusted_public_keys:
            raise VismritSignatureError(f"Signing key '{key_id}' is not trusted.", status_code=403, code="UNTRUSTED_KEY")

        try:
            pub_raw = b64url_decode(trusted_public_keys[key_id])
            json_bytes = b64url_decode(str(envelope["payload"]))
            sig_raw = b64url_decode(str(envelope["signature"]))
            pub = Ed25519PublicKey.from_public_bytes(pub_raw)
            pub.verify(sig_raw, json_bytes)
        except InvalidSignature as exc:
            raise VismritSignatureError("License response signature is invalid.", status_code=403, code="INVALID_SIGNATURE") from exc
        except VismritSignatureError:
            raise
        except Exception as exc:
            raise VismritSignatureError(f"Unable to verify Ed25519 envelope: {exc}", status_code=422, code="MALFORMED_ENVELOPE") from exc

        decoded = json.loads(json_bytes.decode("utf-8"))
        if not isinstance(decoded, dict):
            raise VismritSignatureError("Verified payload must be a JSON object.", status_code=422, code="INVALID_PAYLOAD")
        return decoded
