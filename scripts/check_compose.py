"""Exercise PHP inference and saved history on a disposable Compose project."""

import json
import os
import subprocess
from urllib.request import Request, urlopen

BASE = os.getenv("DEMO_URL", "http://127.0.0.1:3000").rstrip("/") + "/api"
SAMPLE = {
    "AMT_CREDIT": 250000, "AMT_GOODS_PRICE": 225000, "AMT_INCOME_TOTAL": 135000,
    "DAYS_EMPLOYED": -1200, "NAME_EDUCATION_TYPE": "Higher education",
    "OCCUPATION_TYPE": "Core staff", "ORGANIZATION_TYPE": "Business Entity Type 3",
    "NAME_HOUSING_TYPE": "House / apartment", "EXT_SOURCE_1": 0.62,
    "DAYS_BIRTH": -12500, "CODE_GENDER": "F", "FLAG_OWN_CAR": "N",
    "NAME_FAMILY_STATUS": "Married", "DAYS_ID_PUBLISH": -1500,
}


def request(path, payload=None):
    data = json.dumps(payload).encode() if payload is not None else None
    req = Request(BASE + path, data=data, headers={"Content-Type": "application/json"})
    with urlopen(req, timeout=90) as response:
        return json.load(response)


def main():
    if not os.getenv("COMPOSE_PROJECT_NAME"):
        raise SystemExit("Set COMPOSE_PROJECT_NAME to a disposable local stack before testing.")
    assert request("/health")["status"] == "ok"
    before = request("/predictions")["total"]
    result = request("/predict", {"variant": "standard", "applicant": SAMPLE})
    probability = result["default_probability"]
    assert 0 <= probability <= 1 and len(result["reasons"]) == 5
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


if __name__ == "__main__":
    main()
