"""Exercise PHP inference and saved history on a disposable Compose project."""

import json
import os
import subprocess
import secrets
from http.cookiejar import CookieJar
from urllib.error import HTTPError
from urllib.request import HTTPCookieProcessor, Request, build_opener, urlopen

BASE = os.getenv("DEMO_URL", "http://127.0.0.1:3000").rstrip("/") + "/api"
SAMPLE = {
    "AMT_CREDIT": 250000, "AMT_GOODS_PRICE": 225000, "AMT_INCOME_TOTAL": 135000,
    "DAYS_EMPLOYED": -1200, "NAME_EDUCATION_TYPE": "Higher education",
    "OCCUPATION_TYPE": "Core staff", "ORGANIZATION_TYPE": "Business Entity Type 3",
    "NAME_HOUSING_TYPE": "House / apartment", "EXT_SOURCE_1": 0.62,
    "DAYS_BIRTH": -12500, "CODE_GENDER": "F", "FLAG_OWN_CAR": "N",
    "NAME_FAMILY_STATUS": "Married", "DAYS_ID_PUBLISH": -1500,
}


client = build_opener(HTTPCookieProcessor(CookieJar()))


def expect_error(status, path, payload=None):
    try:
        request(path, payload)
    except HTTPError as exc:
        assert exc.code == status and json.load(exc)["detail"], (path, exc.code)
    else:
        raise AssertionError(f"{path} did not return {status}")


def register_and_login():
    account = {"email": secrets.token_hex(10) + "@example.invalid", "password": secrets.token_urlsafe(24)}
    request("/auth/register", account)
    request("/auth/login", account)
    assert request("/auth/session")["email"] == account["email"]
    return account


def request(path, payload=None):
    data = json.dumps(payload).encode() if payload is not None else None
    req = Request(BASE + path, data=data, headers={"Content-Type": "application/json"})
    with client.open(req, timeout=90) as response:
        if response.status == 204:
            return None
        return json.load(response)


def check_cors():
    api = "http://127.0.0.1:" + os.getenv("BACKEND_PORT", "8000")
    for origin in (BASE.removesuffix("/api"), "https://untrusted.invalid"):
        headers = {"Origin": origin, "Access-Control-Request-Method": "POST",
                   "Access-Control-Request-Headers": "content-type"}
        with urlopen(Request(api + "/predict", headers=headers, method="OPTIONS"), timeout=10) as res:
            assert res.status == 204
            allowed = res.headers.get("Access-Control-Allow-Origin")
            if origin == "https://untrusted.invalid":
                assert allowed is None
            else:
                assert allowed == origin
                assert "POST" in res.headers["Access-Control-Allow-Methods"]
    print("CORS preflight accepted the frontend and omitted the untrusted origin.")


def main():
    if not os.getenv("COMPOSE_PROJECT_NAME"):
        raise SystemExit("Set COMPOSE_PROJECT_NAME to a disposable local stack before testing.")
    assert request("/health")["status"] == "ok"
    check_cors()
    expect_error(401, "/predictions")
    expect_error(401, "/predict", {"variant": "standard", "applicant": SAMPLE})
    first = register_and_login()
    before = request("/predictions")["total"]
    try:
        request("/predict", {"variant": "invalid", "applicant": SAMPLE})
    except HTTPError as exc:
        assert exc.code == 422 and json.load(exc)["detail"]
    else:
        raise AssertionError("Invalid mode was accepted")
    assert request("/predictions")["total"] == before
    print("Invalid variant returned 422 without adding a record.")
    result = request("/predict", {"variant": "standard", "applicant": SAMPLE})
    probability = result["default_probability"]
    assert abs(probability - 0.04930243755607246) < 1e-6, probability
    assert len(result["reasons"]) == 5
    history = request("/predictions")
    assert history["total"] == before + 1
    record = history["items"][0]
    assert record["default_probability"] == probability
    print("Synthetic prediction:", probability, "reasons:", len(result["reasons"]))
    # Recreate only this disposable PHP container, retaining its named volume.
    subprocess.run(["docker", "compose", "up", "-d", "--no-build", "--force-recreate",
                    "--wait", "--wait-timeout", "120", "backend"], check=True)
    detail = request("/predictions/" + record["id"])
    assert detail["id"] == record["id"] and detail["default_probability"] == probability
    print("Prediction detail survived backend container recreation.")
    path = "/predictions/" + record["id"]
    request("/auth/logout", {})
    expect_error(401, path)
    register_and_login()
    assert request("/predictions")["total"] == 0
    expect_error(404, path)
    request("/auth/logout", {})
    request("/auth/login", first)
    assert request(path)["id"] == record["id"]
    request("/auth/logout", {})
    print("Only the original account could list and retrieve its prediction.")


if __name__ == "__main__":
    main()
