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
        if os.getenv("CHECK_RESPONSIVE_UI") == "1":
            expect(page.get_by_label("Email address")).to_be_visible()
            page.screenshot(path=output / "sign-in-desktop.png")
            page.set_viewport_size({"width": 375, "height": 812})
            password_box = page.get_by_label("Password", exact=True)
            page.get_by_role("button", name="Show", exact=True).click()
            expect(password_box).to_have_attribute("type", "text")
            page.get_by_role("button", name="Hide", exact=True).click()
            expect(password_box).to_have_attribute("type", "password")
            assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
            page.screenshot(path=output / "sign-in-mobile.png", full_page=True)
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
        if os.getenv("CHECK_RESPONSIVE_UI") == "1":
            expect(page.get_by_role("button", name="Load sample applicant")).to_be_visible()
            assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
            page.screenshot(path=output / "form-mobile.png")
            page.set_viewport_size({"width": 1440, "height": 960})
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
        if os.getenv("CHECK_RESPONSIVE_UI") == "1":
            expect(page.get_by_role("region", name="Scoring results")).to_be_focused()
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


if __name__ == "__main__":
    main()
