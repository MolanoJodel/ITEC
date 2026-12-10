"""Run the 32 documented cases against a freshly seeded localhost API."""
import base64
import http.cookiejar
import json
import os
import tempfile
import time
from datetime import datetime, timedelta, timezone
from pathlib import Path
from urllib.error import HTTPError
from urllib.parse import urlsplit
from urllib.request import HTTPCookieProcessor, ProxyHandler, Request, build_opener


BASE = os.environ.get(
    "CAMPUS_API_BASE_URL", "http://127.0.0.1:8765/cvsu-animal-api/api/v1"
).rstrip("/")
if urlsplit(BASE).hostname not in {"localhost", "127.0.0.1", "::1"}:
    raise SystemExit("The test runner requires a localhost API.")

ADMIN = {"username": "Admin", "password": os.environ["CAMPUS_TEST_ADMIN_PASSWORD"]}
RESPONDER = {
    "username": "vet_responder", "password": os.environ["CAMPUS_TEST_RESPONDER_PASSWORD"]
}
PHOTO = base64.b64decode(Path(__file__).with_name("fixture.jpg.base64").read_bytes())
RESULTS = []
REDACTED = {"password", "csrf_token", "reporter_phone", "reporter_email"}


def redact(value):
    if isinstance(value, dict):
        return {key: "[redacted]" if key in REDACTED else redact(item)
                for key, item in value.items()}
    if isinstance(value, list):
        return [redact(item) for item in value]
    return value


class Client:
    def __init__(self):
        self.opener = build_opener(ProxyHandler({}), HTTPCookieProcessor(http.cookiejar.CookieJar()))
        self.csrf = None

    def request(self, method, path, body=None, upload=None):
        headers = {"Accept": "application/json"}
        request_evidence = redact(body)
        if self.csrf:
            headers["X-CSRF-Token"] = self.csrf
        if upload:
            name, mime, data = upload
            boundary = "CampusAnimalCareTestPhotoBoundary"
            prefix = (f'--{boundary}\r\nContent-Disposition: form-data; name="photo"; '
                      f'filename="{name}"\r\nContent-Type: {mime}\r\n\r\n').encode()
            payload = prefix + data + f"\r\n--{boundary}--\r\n".encode()
            headers["Content-Type"] = f"multipart/form-data; boundary={boundary}"
            request_evidence = {"photo": {"filename": name, "content_type": mime, "bytes": len(data)}}
        elif body is not None:
            headers["Content-Type"] = "application/json"
            payload = body if isinstance(body, bytes) else json.dumps(body).encode()
            if isinstance(body, bytes):
                request_evidence = body.decode()
        else:
            payload = None

        request = Request(BASE + path, data=payload, headers=headers, method=method)
        try:
            response = self.opener.open(request, timeout=15)
        except HTTPError as error:
            response = error

        with response:
            raw = response.read()
            try:
                result = json.loads(raw) if raw else None
            except ValueError:
                result = raw.decode(errors="replace")
            return response.code, result, request_evidence


def run(number, client, method, path, expected, body=None, upload=None, check=None):
    status, result, request = client.request(method, path, body, upload)
    if expected == 204:
        shape = result is None
    else:
        shape = (isinstance(result, dict) and result.get("success") is (expected < 400)
                 and isinstance(result.get("message"), str))
    passed = status == expected and shape and (check is None or check(result))
    case = f"TC-{number:03d}"
    print(f"{case} {method:6} {path:45} expected {expected}, got {status}  {'PASS' if passed else 'FAIL'}")
    RESULTS.append({"case": case, "method": method, "url": BASE + path, "expected": expected,
                    "actual": status, "passed": passed, "request": request, "response": redact(result)})
    if not passed:
        raise SystemExit(f"{case} failed. See the JSON report.")
    return result


def login(client, credentials, role):
    status, result, _ = client.request("POST", "/auth/login", credentials)
    if status != 200 or result["data"]["user"]["role"] != role:
        raise SystemExit(f"Could not start the {role} test session (HTTP {status}).")
    client.csrf = result["data"]["csrf_token"]


def main():
    public, admin, responder = Client(), Client(), Client()
    report = {
        "animal_type": "Dog", "animal_condition": "Injured", "description": "Test dog with a limp.",
        "building_area": "Main Gate", "specific_location": "Near the guard post",
        "coordinates": "Lat: 14.196, Lng: 120.877", "reporter_name": "Test Reporter",
        "reporter_email": "reporter@example.com", "reporter_phone": "09123456789",
    }
    created = run(1, public, "POST", "/reports", 201, report)["data"]
    code, report_id = created["report_id"], created["id"]
    edit_path, track_path = f"/reports/{report_id}", f"/track/{code}"
    missing_track = "/track/RPT-0000000000000000"
    image_path = track_path + "/images"
    run(2, public, "POST", "/reports", 422, {k: v for k, v in report.items() if k != "reporter_name"})
    run(3, public, "POST", "/reports", 422, dict(report, reporter_phone="12345"))
    run(4, public, "POST", "/reports", 422, dict(report, animal_type="Bird"))
    run(5, public, "POST", "/reports", 400, b"{")
    run(6, public, "POST", image_path, 201, upload=("test.jpg", "image/jpeg", PHOTO),
        check=lambda r: r["data"]["report_id"] == code)
    run(7, public, "POST", image_path, 422, upload=("test.pdf", "application/pdf", b"%PDF-1.4"))
    run(8, public, "POST", image_path, 422,
        upload=("large.jpg", "image/jpeg", PHOTO.ljust(10 * 1024 * 1024 + 1, b"\0")))
    run(9, public, "POST", missing_track + "/images", 404, upload=("test.jpg", "image/jpeg", PHOTO))
    run(10, public, "GET", track_path, 200, check=lambda r: r["data"]["report_id"] == code)
    run(11, public, "GET", missing_track, 404)
    logged_in = run(12, admin, "POST", "/auth/login", 200, ADMIN,
                    check=lambda r: r["data"]["user"]["role"] == "admin")
    admin.csrf = logged_in["data"]["csrf_token"]
    run(13, public, "POST", "/auth/login", 401, dict(ADMIN, password=ADMIN["password"] + "-incorrect"))
    run(14, public, "POST", "/auth/login", 422, {"username": ADMIN["username"]})
    run(15, admin, "GET", "/reports", 200, check=lambda r: isinstance(r["data"], list))
    run(16, public, "GET", "/reports", 401)
    run(17, admin, "GET", "/reports?status=Pending&animal_type=Dog", 200,
        check=lambda r: [item["report_id"] for item in r["data"]] == [code])
    run(18, admin, "GET", "/reports?status=Done", 422)
    run(19, admin, "GET", edit_path, 200,
        check=lambda r: r["data"]["id"] == report_id and len(r["data"]["images"]) == 1)
    run(20, admin, "GET", "/reports/999999", 404)
    # Check the invalid Pending transition before moving the report to Verified.
    run(22, admin, "PATCH", edit_path + "/status", 422, {"status": "Resolved"})
    run(21, admin, "PATCH", edit_path + "/status", 200, {"status": "Verified"},
        check=lambda r: r["data"]["previous_status"] == "Pending" and r["data"]["status"] == "Verified")
    response = {"responder_name": "Test Responder", "action_taken": "Checked the animal.",
                "response_at": datetime.now(timezone(timedelta(hours=8))).strftime("%Y-%m-%d %H:%M:%S")}
    run(23, admin, "POST", edit_path + "/responses", 201, response,
        check=lambda r: r["data"]["action_taken"] == response["action_taken"])
    run(24, admin, "POST", edit_path + "/responses", 422,
        {k: v for k, v in response.items() if k != "action_taken"})
    edited = {k: v for k, v in report.items() if not k.startswith("reporter_")}
    edited["description"] = "The animal was checked near the guard post."
    run(25, admin, "PUT", edit_path, 200, edited, check=lambda r: r["data"]["report_id"] == code)
    run(26, admin, "PUT", edit_path, 422, {k: v for k, v in edited.items() if k != "animal_condition"})
    login(responder, RESPONDER, "responder")
    listed_status, listed, _ = admin.request("GET", "/reports?animal_type=Cat")
    if listed_status != 200:
        raise SystemExit("Could not locate the deletion fixture.")
    delete_id = next(item["id"] for item in listed["data"] if item["report_id"] == "RPT-0000000000000001")
    delete_path = f"/reports/{delete_id}"
    run(28, responder, "DELETE", delete_path, 403)
    run(27, admin, "DELETE", delete_path, 204)
    run(29, admin, "DELETE", "/reports/999999", 404)
    run(30, public, "PUT", "/auth/login", 405)
    time.sleep(int(os.environ["CAMPUS_API_SESSION_TIMEOUT"]) + 1)
    run(31, responder, "GET", "/reports", 401)
    login(admin, ADMIN, "admin")
    run(32, admin, "POST", "/auth/logout", 200)
    assert admin.request("GET", "/reports")[0] == 401, "Logout left an active session"
    print(f"{len(RESULTS)}/32 test cases passed.")


if __name__ == "__main__":
    try:
        main()
    finally:
        output = Path(os.environ.get("CAMPUS_TEST_RESULTS", str(Path(tempfile.gettempdir()) / "campus-api-results.json")))
        output.write_text(json.dumps(sorted(RESULTS, key=lambda item: item["case"]), indent=2) + "\n")
