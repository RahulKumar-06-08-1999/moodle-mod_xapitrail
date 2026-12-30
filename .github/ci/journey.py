"""Exercise the installed beta with a learner and a trainer on an ephemeral Moodle site."""
import csv
import json
import os
import shutil
import zipfile
from pathlib import Path

from playwright.sync_api import sync_playwright, expect

root = "http://127.0.0.1:8000"
cmid = (Path(os.environ["RUNNER_TEMP"]) / "activity-id").read_text().strip().splitlines()[-1]
assert cmid.isdigit()
fixture = json.loads((Path(os.environ["RUNNER_TEMP"]) / "check-fixture").read_text())
view = f"{root}/mod/xapitrail/view.php?id={cmid}"
out = Path("screenshots")
out.mkdir(exist_ok=True)

def login(browser, name):
    page = browser.new_page(viewport={"width": 1280, "height": 900})
    page.set_default_timeout(12000)
    page.goto(root + "/login/index.php")
    expect(page.locator("#login .toggle-sensitive-btn")).to_be_attached()
    page.locator("#username").fill(name)
    page.locator("#password").fill(os.environ["TRAIL_PASSWORD"])
    page.locator('form:has(#password) button[type="submit"]').click()
    page.goto(view)
    if "/login/" in page.url:
        raise RuntimeError("Normal Moodle sign-in did not establish a session for " + name)
    return page


def upload_first_activity(trainer, learner):
    trainer.goto(f"{root}/mod/xapitrail/check.php?course={fixture['course']}")
    with trainer.expect_download() as download:
        trainer.get_by_role("link", name="Download the shift-handover practice ZIP").click()
    sample = Path(os.environ["RUNNER_TEMP"]) / download.value.suggested_filename
    download.value.save_as(sample)
    with zipfile.ZipFile(sample) as archive:
        assert set(archive.namelist()) == {"index.html", "lesson.js", "tincan.xml"}
    trainer.goto(f"{root}/course/modedit.php?add=xapitrail&course={fixture['course']}&section=0")
    trainer.locator("#id_name").fill("My first handover")
    trainer.locator(".fp-btn-choose").click()
    picker = trainer.locator(".moodle-dialogue:visible").filter(has=trainer.locator(".fp-repo-area"))
    picker.get_by_text("Upload a file", exact=True).first.click()
    picker.locator('input[type="file"]').set_input_files(sample)
    picker.get_by_role("button", name="Upload this file").click()
    expect(trainer.locator(".filepicker-filename")).to_contain_text(sample.name)
    trainer.locator("#id_submitbutton").click()
    expect(trainer.get_by_role("button", name="Start learning")).to_be_visible()
    learner.goto(f"{root}/course/view.php?id={fixture['course']}")
    learner.get_by_role("link", name="My first handover", exact=False).first.click()
    learner.get_by_role("button", name="Start learning").click()
    expect(learner.get_by_role("button", name="Save checkpoint")).to_be_visible()

with sync_playwright() as chromium:
    browser = chromium.chromium.launch(executable_path=shutil.which("google-chrome"), args=["--no-sandbox"])
    learner = login(browser, "learner")
    try:
        learner.get_by_role("link", name="xAPI Trail help").click()
        learner.get_by_text("I saved my work. Why is completion still pending?", exact=True).click()
        expect(learner.get_by_text("A checkpoint stores resume data.", exact=False)).to_be_visible()
        learner.goto(view)
        expect(learner.get_by_role("link", name="Learner progress")).to_have_count(0)
        learner.locator("summary").filter(has_text="What has Moodle recorded?").click()
        expect(learner.get_by_text("No launch has been recorded.", exact=False)).to_be_visible()
        learner.get_by_role("button", name="Start learning").click()
        learner.get_by_label("Delivery 42", exact=False).check()
        learner.get_by_role("button", name="Save checkpoint").click()
        expect(learner.get_by_role("status")).to_contain_text("Checkpoint saved")
        learner.get_by_role("link", name="Return to activity").click()
        learner.locator("summary").filter(has_text="What has Moodle recorded?").click()
        expect(learner.get_by_text("Resume data is stored.", exact=False)).to_be_visible()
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
        with trainer.expect_download() as diagnostic:
            trainer.get_by_role("button", name="Download my test summary (JSON)").click()
        summary = json.loads(Path(diagnostic.value.path()).read_text())
        assert set(summary) == {"pluginversion", "moodlebranch", "signals"}
        assert str(summary["moodlebranch"]).isdigit()
        assert summary["signals"] == {"reason": "unopened", "acceptedstatements": 0, "storedstates": 0,
                                     "completed": False, "passed": False, "scorepercent": None}
        trainer.goto(f"{root}/course/modedit.php?add=xapitrail&course={fixture['course']}&section=0")
        checker = trainer.get_by_role("link", name="Check a package in a new tab")
        expect(checker).to_be_visible()
        trainer.goto(checker.get_attribute("href"))
        form = trainer.locator("form").filter(has=trainer.locator('input[name="package"]'))
        fields = form.locator("input[type=hidden]").evaluate_all("(nodes) => Object.fromEntries(nodes.map(n => [n.name, n.value]))")
        reply = trainer.request.post(trainer.url, form={**fields, "package": str(fixture["draft"]), "submitbutton": "Check"})
        assert "The package passed the structural checks." in reply.text(), "Author checker did not accept the valid draft"
        assert "tincan.xml" in reply.text() and "index.html" in reply.text()
        trainer.goto(view)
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
        trainer.get_by_role("link", name="Passed (1)", exact=True).click()
        trainer.get_by_role("link", name="Alex Morgan").click()
        trainer.locator("summary").filter(has_text="What has Moodle recorded?").click()
        expect(trainer.get_by_text("The package reported success", exact=False)).to_be_visible()
        trainer.get_by_role("link", name="Not started (1)", exact=True).click()
        expect(trainer.get_by_role("link", name="Alex Morgan")).to_have_count(0)
        with trainer.expect_download() as filtered:
            trainer.get_by_role("button", name="Download CSV").click()
        with open(filtered.value.path(), encoding="utf-8-sig") as file:
            rows = list(csv.reader(file))
        assert len(rows) == 2 and "Casey Park" in rows[1]
        trainer.get_by_role("link", name="Completed (0)", exact=True).click()
        expect(trainer.get_by_text("No learners match the selected group and status.", exact=False)).to_be_visible()
        tutor = login(browser, "grouptutor")
        tutor.get_by_role("link", name="Learner progress").click()
        expect(tutor.get_by_role("link", name="Alex Morgan")).to_be_visible()
        expect(tutor.get_by_role("link", name="Casey Park")).to_have_count(0)
        with tutor.expect_download() as scoped:
            tutor.get_by_role("button", name="Download CSV").click()
        with open(scoped.value.path(), encoding="utf-8-sig") as file:
            team_rows = list(csv.reader(file))
        assert len(team_rows) == 2 and "Alex Morgan" in team_rows[1]
        tutor.goto(f"{root}/mod/xapitrail/report.php?id={cmid}&learnerid={fixture['other']}")
        expect(tutor.get_by_text("This participant is outside the selected report view.")).to_be_visible()
        expect(tutor.get_by_text("Casey Park")).to_have_count(0)
        upload_first_activity(trainer, learner)
    except Exception:
        print("Learner page:", learner.locator("body").inner_text()[:2500])
        learner.screenshot(path=out / "failure.png")
        raise
    finally:
        browser.close()
