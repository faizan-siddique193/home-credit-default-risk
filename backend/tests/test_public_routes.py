from fastapi.testclient import TestClient

from backend.app.main import app


def test_public_application_routes_do_not_require_sign_in() -> None:
    with TestClient(app) as client:
        assert client.get("/health").status_code == 200
        assert client.get("/docs").status_code == 200
        assert client.get("/score/schema?variant=standard").status_code == 200
