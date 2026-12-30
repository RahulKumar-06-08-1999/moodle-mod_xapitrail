"""Exercise the installed beta with a learner and a trainer on an ephemeral Moodle site."""
import csv
import hashlib
import json
import os
import shutil
import zipfile
from pathlib import Path
from urllib.request import urlopen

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
    upload_activity(trainer, learner, sample, "My first handover")
    expect(learner.get_by_role("button", name="Save checkpoint")).to_be_visible()


def upload_activity(trainer, learner, sample, title):
    trainer.goto(f"{root}/course/modedit.php?add=xapitrail&course={fixture['course']}&section=0")
    trainer.locator("#id_name").fill(title)
    trainer.locator(".fp-btn-choose").click()
    picker = trainer.locator(".moodle-dialogue:visible").filter(has=trainer.locator(".fp-repo-area"))
    picker.get_by_text("Upload a file", exact=True).first.click()
    picker.locator('input[type="file"]').set_input_files(sample)
    picker.get_by_role("button", name="Upload this file").click()
    expect(trainer.locator(".filepicker-filename")).to_contain_text(sample.name)
    trainer.locator("#id_submitbutton").click()
    expect(trainer.get_by_role("button", name="Start learning")).to_be_visible()
    learner.goto(f"{root}/course/view.php?id={fixture['course']}")
    learner.get_by_role("link", name=title, exact=False).first.click()
    expect(learner.get_by_role("button", name="Start learning")).to_be_visible()
    activity = learner.url
    learner.get_by_role("button", name="Start learning").click()
    return activity


def independent_course(trainer, learner):
    """Exercise the upstream TinCanJS client. Keep every lesson request on the test site."""
    source = "https://raw.githubusercontent.com/jerry42/xapi-package/0c18e1479136b0a5fbd5fb18de75b32310e7629e/"
    checks = {
        "index.html": "b658f8616f209dbe43ae34998906cd1553c8688241862eda14b7a047e43dc105",
        "tincan.xml": "435a9b783a41e62dd12a328a3be287e86f841e744b7fdb743525d4b04c22e149",
        "tincan-min.js": "222235aba32a8f2189d9dab770de667ced1d470b54f5f7bf93172d4d6b01f0ca",
    }
    path = Path(os.environ["RUNNER_TEMP"]) / "independent-course.zip"
    with zipfile.ZipFile(path, "w") as archive:
        for name, digest in checks.items():
            with urlopen(source + name, timeout=25) as response:
                data = response.read()
            assert hashlib.sha256(data).hexdigest() == digest, name
            if name == "tincan.xml":
                data = data.replace(b"[YOUR_HOST]", b"https://example.org")
            if name == "index.html":
                data = data.replace(b'src="https://www.jskl.fr/"', b'src="lesson.html"')
                data = data.replace(b"https://www.jskl.fr", root.encode())
            archive.writestr(name, data)
        archive.writestr("lesson.html", """<button onclick="parent.postMessage(
            {message: 'end_course'}, location.origin)">Finish lesson</button>""")
    activity = upload_activity(trainer, learner, path, "Independent course")
    finish = learner.frame_locator("iframe").get_by_role("button", name="Finish lesson")
    expect(finish).to_be_visible()
    assert learner.evaluate("""() => new Promise(resolve => lrs.saveState('place', {page: 3}, {
        activity: new TinCan.Activity({id: activity_id}), agent: new TinCan.Agent(actor),
        registration, contentType: 'application/json', callback: err => resolve(err === null)
    }))"""), "TinCanJS could not store the checkpoint"
    learner.goto(activity)
    learner.get_by_role("button", name="Open learning again").click()
    expect(finish).to_be_visible()
    assert learner.evaluate("""() => new Promise(resolve => lrs.retrieveState('place', {
        activity: new TinCan.Activity({id: activity_id}), agent: new TinCan.Agent(actor),
        registration, callback: (err, state) => resolve(!err && state ? state.contents.page : null)
    }))""") == 3, "TinCanJS could not restore the checkpoint"
    # Exercise a form-wrapped PUT and verify registration isolation before sending a timed outcome.
    assert learner.evaluate("""async () => {
        const put = async reg => (await fetch(endpoint + 'activities/state?method=PUT', {
            method: 'POST', body: new URLSearchParams({activityId: activity_id, agent: JSON.stringify(actor),
                registration: reg, stateId: 'place', 'Content-Type': 'application/json', content: '{"page":4}'})
        })).status;
        const read = await put(registration);
        const blocked = await put('wrong-registration');
        completionStatement.result.duration = 'PT2M5.4S';
        return [read, blocked];
    }""") == [204, 403]
    with learner.expect_response(lambda r: "/statements" in r.url and r.request.method in ("PUT", "POST")) as reply:
        finish.click()
    assert reply.value.status in (200, 204), reply.value.status
    learner.goto(activity)
    expect(learner.get_by_text("Your progress: Completed", exact=False)).to_be_visible()
    expect(learner.get_by_text("Latest package duration in seconds: 125")).to_be_visible()
    trainer.get_by_role("link", name="Learner progress").click()
    expect(trainer.locator(".xapitrail-overview")).to_contain_text("reported for 1 of 2")
    with trainer.expect_download() as event:
        trainer.get_by_role("button", name="Download CSV").click()
    with open(event.value.path(), encoding="utf-8-sig") as file:
        rows = list(csv.DictReader(file))
    assert sorted(row["Reported duration (seconds)"] for row in rows) == ["", "125"]


def run_journey(chromium):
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
        overview = trainer.locator(".xapitrail-overview")
        expect(overview).to_contain_text("1 of 2 (50.0%)")
        expect(overview).to_contain_text("100.0% (reported for 1 of 2)")
        expect(overview).to_contain_text("No data reported")
        expect(trainer.get_by_role("row").filter(has_text="Taylor Fox")).to_have_count(0)
        trainer.set_viewport_size({"width": 1280, "height": 1380})
        trainer.wait_for_load_state("networkidle")
        trainer.screenshot(path=out / "trainer-report.png")
        trainer.set_viewport_size({"width": 1280, "height": 900})
        with trainer.expect_download() as event:
            trainer.get_by_role("button", name="Download CSV").click()
        with open(event.value.path(), encoding="utf-8-sig") as file:
            rows = list(csv.reader(file))
        assert any("Alex Morgan" in row and "Passed" in row for row in rows)
        assert any("Casey Park" in row and "Not started" in row for row in rows)
        search = trainer.locator("#xapitrail-search")
        search.fill("mOrGaN")
        search.press("Enter")
        expect(trainer.get_by_role("link", name="All (1)", exact=True)).to_be_visible()
        expect(overview).to_contain_text("1 of 1 (100.0%)")
        expect(trainer.get_by_role("link", name="Casey Park")).to_have_count(0)
        with trainer.expect_download() as matches:
            trainer.get_by_role("button", name="Download CSV").click()
        with open(matches.value.path(), encoding="utf-8-sig") as file:
            rows = list(csv.reader(file))
        assert len(rows) == 2 and "Alex Morgan" in rows[1]
        trainer.get_by_role("link", name="Clear learner search").click()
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
        tutor.locator("#xapitrail-search").fill("Casey")
        tutor.locator("#xapitrail-search").press("Enter")
        expect(tutor.get_by_text("No matching learners in this view.", exact=False)).to_be_visible()
        expect(tutor.locator(".xapitrail-overview")).to_have_count(0)
        expect(tutor.get_by_text("Casey Park")).to_have_count(0)
        tutor.goto(f"{root}/mod/xapitrail/report.php?id={cmid}&learnerid={fixture['other']}")
        expect(tutor.get_by_text("This participant is outside the selected report view.")).to_be_visible()
        expect(tutor.get_by_text("Casey Park")).to_have_count(0)
        upload_first_activity(trainer, learner)
        independent_course(trainer, learner)
        trainer.goto(f"{root}/course/reset.php?id={fixture['course']}")
        expect(trainer.locator('input[type="checkbox"][name="reset_xapitrail"]')).not_to_be_checked()
    except Exception:
        print("Learner page:", learner.locator("body").inner_text()[:2500])
        learner.screenshot(path=out / "failure.png")
        raise
    finally:
        browser.close()


if __name__ == "__main__":
    with sync_playwright() as chromium:
        run_journey(chromium)
