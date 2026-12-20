"""Check a CreditLens HTTPS deployment using a disposable synthetic account."""
import argparse
import http.client
import json
import ssl
import time
from http.cookiejar import CookieJar
from urllib.parse import urlsplit
from urllib.request import HTTPCookieProcessor, HTTPSHandler, build_opener

import check_compose as app


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("origin")
    parser.add_argument("--ca", help="Path to a trusted local test CA, only for rehearsal")
    args = parser.parse_args()
    origin = urlsplit(args.origin)
    if origin.scheme != "https" or not origin.hostname or args.origin != "https://" + origin.hostname:
        parser.error("Supply https://hostname without a path")
    connection = http.client.HTTPConnection(origin.hostname, timeout=10)
    connection.request("GET", "/score")
    redirect = connection.getresponse()
    assert redirect.status in (301, 308) and redirect.getheader("Location") == args.origin + "/score"
    connection.close()

    jar = CookieJar()
    context = ssl.create_default_context(cafile=args.ca)
    app.client = build_opener(HTTPCookieProcessor(jar), HTTPSHandler(context=context))
    app.BASE = args.origin + "/api"
    with app.client.open(args.origin + "/score", timeout=30) as page:
        assert page.status == 200 and b"CreditLens" in page.read()
    assert app.request("/health")["status"] == "ok"
    app.expect_error(401, "/predictions")
    app.register_and_login()
    session = next(cookie for cookie in jar if cookie.name == "creditlens_session")
    assert session.secure and session.has_nonstandard_attr("HttpOnly")
    started = time.monotonic()
    result = app.request("/predict", {"variant": "standard", "applicant": app.SAMPLE})
    elapsed = time.monotonic() - started
    assert abs(result["default_probability"] - 0.04930243755607246) < 1e-6
    assert len(result["reasons"]) == 5
    assert app.request("/predictions")["total"] == 1
    app.request("/auth/logout", {})
    app.expect_error(401, "/predictions")
    print(json.dumps({"origin": args.origin, "https_redirect": True, "secure_session": True,
                      "synthetic_score": result["default_probability"], "request_seconds": round(elapsed, 3),
                      "history_and_logout": True}))


if __name__ == "__main__":
    main()
