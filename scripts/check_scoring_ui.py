"""Exercise the applicant UI with disposable accounts in a test deployment."""
import os
import secrets
from pathlib import Path

from playwright.sync_api import expect, sync_playwright


def main():
    base = os.getenv("DEMO_URL", "http://127.0.0.1:3000")
    output = Path(os.environ["EVIDENCE_DIR"])
    output.mkdir(parents=True, exist_ok=True)
    expect.set_options(timeout=60000)
    with sync_playwright() as playwright:
        browser = playwright.chromium.launch(executable_path=os.getenv("CHROME_BIN"))
        page = browser.new_page(viewport={"width": 1440, "height": 960})
        page.goto(base + "/score")
        email = secrets.token_hex(8) + "@example.invalid"
        password = secrets.token_urlsafe(24)
        page.get_by_role("button", name="Create account", exact=True).click()
        page.get_by_label("Email address").fill(email)
        page.get_by_label("Password", exact=True).fill(password)
        page.get_by_role("button", name="Register", exact=True).click()
        expect(page.get_by_text("Account created.", exact=False)).to_be_visible()
        page.get_by_label("Password", exact=True).fill(password)
        page.get_by_role("button", name="Sign in", exact=True).click()
        expect(page.get_by_role("button", name="Sign out")).to_be_visible()
        page.reload()
        submit = page.get_by_role("button", name="Score applicant", exact=True)
        expect(submit).to_be_visible()
        submit.click()
        expect(page.get_by_text("highlighted fields.", exact=False)).to_be_visible()
        page.get_by_role("button", name="Load sample applicant").click()
        submit.click()
        expect(page.locator(".probability-value")).to_have_count(1)
        expect(page.locator(".reason-item").first).to_be_visible()
        page.get_by_label("Scoring mode").select_option("thin_file")
        submit.click()
        expect(page.locator(".result-mode")).to_have_text("Thin-file form")
        page.get_by_label("Scoring mode").select_option("compare")
        submit.click()
        expect(page.locator(".probability-value")).to_have_count(2)
        print("Synthetic comparison:", page.locator(".probability-value").all_text_contents())
        page.screenshot(path=output / "applicant-comparison.png", full_page=True)
        page.route("**/predict/compare", lambda route: route.abort())
        submit.click()
        expect(page.get_by_text("The backend is unavailable.", exact=False)).to_be_visible()
        expect(page.locator(".probability-value")).to_have_count(0)
        page.get_by_role("link", name="Prediction history").click()
        first = page.locator('a[href*="/history/detail?id="]').first
        expect(first).to_be_visible()
        record_id = first.inner_text().strip()
        page.screenshot(path=output / "history.png", full_page=True)
        first.click()
        expect(page.locator(".history-id-heading")).to_have_text(record_id)
        expect(page.get_by_role("heading", name="Factors returned by the model")).to_be_visible()
        page.screenshot(path=output / "detail.png", full_page=True)
        page.get_by_role("button", name="Sign out").click()
        expect(page.get_by_role("button", name="Sign in", exact=True)).to_be_visible()
        assert page.request.get(base + "/api/predictions").status == 401
        page.screenshot(path=output / "signed-out.png", full_page=True)
        print("Registration, login, session reload, scoring, history, detail and logout passed.")
        browser.close()
        raise AssertionError("Intentional Module 3 E2E deployment-blocking check")


if __name__ == "__main__":
    main()
