import base64
import json
import threading
import unittest
from http.server import BaseHTTPRequestHandler, HTTPServer
import urllib.parse

from cryptography.hazmat.primitives.asymmetric.ed25519 import Ed25519PrivateKey
from cryptography.hazmat.primitives.serialization import Encoding, PublicFormat

from vismrit_sdk import LicenseClient, SsoClient, VismritApiError, VismritClient, VismritSignatureError
import vismrit_techsdk


def _b64url(data: bytes) -> str:
    return base64.urlsafe_b64encode(data).decode("ascii").rstrip("=")


class _RecorderHandler(BaseHTTPRequestHandler):
    recorded = []

    def log_message(self, format, *args):
        return

    def _read_body(self) -> str:
        length = int(self.headers.get("Content-Length", "0") or 0)
        return self.rfile.read(length).decode("utf-8") if length > 0 else ""

    def do_GET(self):
        self.recorded.append(("GET", self.path, dict(self.headers), ""))
        if self.path == "/meta":
            self._send_json(200, {"status": "success", "connections_count": 2})
        elif self.path == "/meta/whatsapp-qr/connections":
            self._send_json(200, {"status": "success", "connections": [{"vts_meta_id": "vts_meta_id-1"}]})
        elif self.path == "/userinfo":
            self._send_json(200, {"sub": "u_123", "email": "dev@vismrit.tech"})
        elif self.path.startswith("/v1/serve"):
            self._send_json(200, {"ok": True, "event_token": "vtse_123", "ad": {"headline": "Hello"}})
        elif self.path == "/v1/advertiser/summary":
            self._send_json(200, {"ok": True, "campaigns": [{"campaign_uid": "VTS-CMP-1"}]})
        else:
            self._send_json(404, {"ok": False, "error": "NOT_FOUND", "message": "Unknown route"})

    def do_POST(self):
        raw = self._read_body()
        self.recorded.append(("POST", self.path, dict(self.headers), raw))
        if self.path == "/meta/instagram/send-template":
            self._send_json(200, {"status": "success", "external_id": "ig_msg_1"})
        elif self.path == "/pan":
            self._send_json(200, {"status": "success", "pan": "ABCDE1234F"})
        elif self.path == "/token":
            self._send_json(200, {"access_token": "sso_tok_abc", "token_type": "Bearer"})
        elif self.path == "/v1/publisher/properties":
            self._send_json(200, {"ok": True, "property": {"property_uid": "VTS-WEB-1"}})
        elif self.path == "/v1/advertiser/conversion":
            self._send_json(200, {"ok": True, "conversion": {"conversion_uid": "VTS-CNV-1"}})
        else:
            self._send_json(400, {"ok": False, "message": "Bad mock request"})

    def _send_json(self, code: int, payload: dict):
        body = json.dumps(payload).encode("utf-8")
        self.send_response(code)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)


class VismritPythonSdkTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.server = HTTPServer(("127.0.0.1", 0), _RecorderHandler)
        cls.port = cls.server.server_port
        cls.thread = threading.Thread(target=cls.server.serve_forever, daemon=True)
        cls.thread.start()
        base = f"http://127.0.0.1:{cls.port}"
        cls.client = VismritClient(
            api_key="vts_test_api_key",
            api_base_url=base,
            license_base_url=base,
            sso_base_url=base,
            ads_base_url=base,
        )

    @classmethod
    def tearDownClass(cls):
        cls.server.shutdown()
        cls.server.server_close()

    def test_meta_and_gateway(self):
        _RecorderHandler.recorded.clear()
        meta = self.client.meta.discover()
        self.assertEqual(meta["connections_count"], 2)
        conns = self.client.meta.connections("wa_qr")
        self.assertEqual(conns["connections"][0]["vts_meta_id"], "vts_meta_id-1")
        tpl = self.client.meta.send_template(channel="instagram", to="ig_user_1", template_id="tpl_9")
        self.assertEqual(tpl["external_id"], "ig_msg_1")
        pan = self.client.gateway.pan("ABCDE1234F")
        self.assertEqual(pan["pan"], "ABCDE1234F")
        hdrs_lower = {k.lower(): v for k, v in _RecorderHandler.recorded[0][2].items()}
        self.assertEqual(hdrs_lower.get("x-api-key"), "vts_test_api_key")

    def test_sso_pkce_and_form_token(self):
        verifier, challenge = SsoClient.generate_pkce_pair()
        self.assertTrue(len(verifier) >= 43)
        self.assertTrue(len(challenge) >= 43)
        url = self.client.sso.authorization_url(
            client_id="app_1",
            redirect_uri="https://example.com/cb",
            state="xyz",
            code_challenge=challenge,
        )
        qs = urllib.parse.parse_qs(urllib.parse.urlparse(url).query)
        self.assertEqual(qs["code_challenge"][0], challenge)
        tok = self.client.sso.exchange_code(
            client_id="app_1",
            client_secret="sec_1",
            code="auth_code",
            redirect_uri="https://example.com/cb",
            code_verifier=verifier,
        )
        self.assertEqual(tok["access_token"], "sso_tok_abc")
        info = self.client.sso.userinfo(tok["access_token"])
        self.assertEqual(info["sub"], "u_123")

    def test_ads_publisher_and_advertiser(self):
        prop = self.client.ads.publisher.create_property(
            property_type="website",
            name="Docs",
            domain_or_bundle="docs.example.com",
        )
        self.assertEqual(prop["property"]["property_uid"], "VTS-WEB-1")
        served = self.client.ads.publisher.serve(property_id="VTS-WEB-1")
        self.assertEqual(served["event_token"], "vtse_123")
        conv = self.client.ads.advertiser.track_conversion(
            campaign_id="VTS-CMP-1",
            event_name="purchase",
            value=499.0,
            click_token=served["event_token"],
        )
        self.assertEqual(conv["conversion"]["conversion_uid"], "VTS-CNV-1")
        adv = self.client.ads.advertiser.summary()
        self.assertEqual(adv["campaigns"][0]["campaign_uid"], "VTS-CMP-1")

    def test_offline_ed25519_verification_and_error_handling(self):
        priv = Ed25519PrivateKey.generate()
        pub_raw = priv.public_key().public_bytes(Encoding.Raw, PublicFormat.Raw)
        key_id = "k_test_1"
        payload_dict = {"success": True, "valid": True, "result_code": "LICENSE_VALID"}
        payload_json = json.dumps(payload_dict, separators=(",", ":")).encode("utf-8")
        envelope = {
            "success": True,
            "payload": _b64url(payload_json),
            "signature": _b64url(priv.sign(payload_json)),
            "signature_algorithm": "Ed25519",
            "key_id": key_id,
        }
        verified = LicenseClient.verify_signed_envelope(envelope, {key_id: _b64url(pub_raw)})
        self.assertTrue(verified["valid"])

        bad_env = dict(envelope, payload=_b64url(b'{"valid":false}'))
        with self.assertRaises(VismritSignatureError):
            LicenseClient.verify_signed_envelope(bad_env, {key_id: _b64url(pub_raw)})

        with self.assertRaises(VismritApiError) as ctx:
            self.client.gateway.call("missing_endpoint", method="GET")
        self.assertEqual(ctx.exception.status_code, 404)


    def test_namespace_alias(self):
        self.assertIs(vismrit_techsdk.VismritClient, VismritClient)
        self.assertIs(vismrit_techsdk.SsoClient, SsoClient)


if __name__ == "__main__":
    unittest.main()
