"""Exercise the installed beta with a learner and a trainer on an ephemeral Moodle site."""
import csv
import os
import shutil
from pathlib import Path

from playwright.sync_api import sync_playwright, expect

root = "http://127.0.0.1:8000"
cmid = (Path(os.environ["RUNNER_TEMP"]) / "activity-id").read_text().strip().splitlines()[-1]
assert cmid.isdigit()
view = f"{root}/mod/xapitrail/view.php?id={cmid}"
out = Path("screenshots")
out.mkdir(exist_ok=True)

def login(browser, name):
    page = browser.new_page(viewport={"width": 1280, "height": 900})
    page.set_default_timeout(12000)
    page.goto(root + "/login/index.php")
    token = page.locator('form:has(#password) input[name="logintoken"]').input_value()
    reply = page.request.post(root + "/login/index.php", form={
        "username": name, "password": os.environ["TRAIL_PASSWORD"], "logintoken": token,
    })
    assert reply.ok, f"Moodle login returned HTTP {reply.status}"
    page.goto(view)
    if "/login/" in page.url:
        raise RuntimeError("Normal Moodle sign-in did not establish a session for " + name)
    return page

with sync_playwright() as chromium:
    browser = chromium.chromium.launch(executable_path=shutil.which("google-chrome"), args=["--no-sandbox"])
    learner = login(browser, "learner")
    try:
        expect(learner.get_by_role("link", name="Learner progress")).to_have_count(0)
        learner.get_by_role("button", name="Start learning").click()
        learner.get_by_label("Delivery 42", exact=False).check()
        learner.get_by_role("button", name="Save checkpoint").click()
        expect(learner.get_by_role("status")).to_contain_text("Checkpoint saved")
        learner.get_by_role("link", name="Return to activity").click()
        learner.get_by_role("button", name="Open learning again").click()
        expect(learner.get_by_role("status")).to_contain_text("restored")
        expect(learner.get_by_label("Delivery 42", exact=False)).to_be_checked()
        learner.get_by_role("button", name="Submit handover").click()
        expect(learner.get_by_role("status")).to_contain_text("Passed.")
        learner.screenshot(path=out / "shift-handover.png")
        learner.get_by_role("link", name="Return to activity").click()
        expect(learner.get_by_text("Your progress: Passed")).to_be_visible()
        learner.screenshot(path=out / "learner-progress.png")
        trainer = login(browser, "trainer")
        trainer.get_by_role("link", name="Learner progress").click()
        expect(trainer.get_by_role("row").filter(has_text="Alex Morgan")).to_contain_text("Passed")
        expect(trainer.get_by_role("row").filter(has_text="Casey Park")).to_contain_text("Not started")
        expect(trainer.get_by_role("row").filter(has_text="Taylor Fox")).to_have_count(0)
        trainer.screenshot(path=out / "trainer-report.png")
        with trainer.expect_download() as event:
            trainer.get_by_role("button", name="Download CSV").click()
        with open(event.value.path(), encoding="utf-8-sig") as file:
            rows = list(csv.reader(file))
        assert any("Alex Morgan" in row and "Passed" in row for row in rows)
        assert any("Casey Park" in row and "Not started" in row for row in rows)
    except Exception:
        print("Learner page:", learner.locator("body").inner_text()[:2500])
        learner.screenshot(path=out / "failure.png")
        raise
    finally:
        browser.close()
