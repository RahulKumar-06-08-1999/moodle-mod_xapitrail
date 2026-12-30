"""Run pinned, public publisher examples only on the temporary Moodle site."""
from collections import Counter
import hashlib
from io import BytesIO
import json
import os
from pathlib import Path, PurePosixPath
import re
import shutil
from urllib.parse import urlsplit, parse_qs
from urllib.request import urlopen
from zipfile import ZipFile, ZIP_DEFLATED

from playwright.sync_api import sync_playwright
from journey import login, root, upload_activity

samples = {
    "Storyline": ("Aagam995/gitXAPI1.1", "4741257104b0e6fffcc2f7069a6c111318215031",
                  "121ff3624f97b2e0bb54053d8dadb85456b10ecf9f7c1ecf8b742463a966584f"),
    "Rise": ("whooooodas/xample", "2fe7cf4e9cdd53e657f7ef259a2677df176826d0",
             "849ed24d145da5583853f92da6c5a859550680a94b2fce861778e8fda5c99e08"),
    "Captivate": ("ActiveTrainingTeam/learning", "a491918d248ded5b8ac63dd591f24874ffa6e0d1",
                  "5ff72b69ac5328f22befa0d710827c756b9840f0b2e50223eb8b22f6a3383926"),
}


def package(name):
    repo, ref, expected = samples[name]
    with urlopen(f"https://codeload.github.com/{repo}/zip/{ref}", timeout=40) as response:
        data = response.read(16 * 1024 * 1024)
    if hashlib.sha256(data).hexdigest() != expected:
        raise ValueError("Publisher example checksum changed")
    path = Path(os.environ["RUNNER_TEMP"]) / (name + ".zip")
    with ZipFile(BytesIO(data)) as source, ZipFile(path, "w", ZIP_DEFLATED) as dest:
        for entry in source.infolist():
            parts = PurePosixPath(entry.filename).parts[1:]
            if not parts or entry.is_dir() or parts[0] in (".gitattributes", "README.md"):
                continue
            dest.writestr("/".join(parts), source.read(entry))
    return path


def local_only(route):
    if urlsplit(route.request.url).netloc == "127.0.0.1:8000":
        route.continue_()
    else:
        route.abort()


def try_player(page):
    for frame in page.frames:
        cover = frame.locator(".one-page-cover__start-link").first
        if cover.is_visible():
            cover.click(timeout=3000)
            print("Activated Rise lesson")
            return True
        play = frame.locator('[aria-label*="Play" i]:not([aria-label*="replay" i])').first
        if play.is_visible() and play.is_enabled():
            play.click(timeout=3000)
            print("Activated player")
            return True
        start = frame.get_by_text(re.compile(r"^(start course|start lesson|begin course|resume course|play|start)$", re.I)).first
        if start.is_visible():
            start.click(timeout=3500)
            print("Activated start control")
            return True
        for label in ["play", "play button", "resume", "start course", "start", "continue", "next", "next slide",
                      "next lesson", "finish", "submit", "exit course", "start learning"]:
            for role in ["button", "link"]:
                item = frame.get_by_role(role, name=label, exact=True).first
                if item.is_visible() and item.is_enabled():
                    item.click(timeout=3000)
                    print("Activated", label)
                    return True
    return False


def run(browser, name):
    responses = Counter()
    errors = Counter()

    def record(r):
        parts = urlsplit(r.url)
        if "/mod/xapitrail/xapi.php/" in parts.path:
            kind = parts.path.rstrip("/").rsplit("/", 1)[-1]
            request = r.request
            data = request.post_data or ""
            method = request.method
            if "method=" in parts.query:
                method = parse_qs(parts.query)["method"][0]
                data = parse_qs(data).get("content", [""])[0]
                responses[("alternate", method, r.status)] += 1
            if kind == "statements" and data:
                try:
                    batch = json.loads(data)
                except ValueError:
                    errors[("statement encoding", request.headers.get("content-type"))] += 1
                    return
                for s in batch if isinstance(batch, list) else [batch]:
                    verb = s.get("verb", {}).get("id", "").split("/")[-1]
                    if re.fullmatch("[A-Za-z-]{1,40}", verb):
                        responses[("verb", verb, r.status)] += 1
            responses[(kind, method, r.status)] += 1
        elif r.status >= 400:
            errors[(r.request.resource_type, r.status)] += 1

    trainer = login(browser, "trainer")
    learner = login(browser, "learner")
    learner.context.route("**/*", local_only)
    learner.on("response", record)
    learner.on("pageerror", lambda e: errors.update(["javascript"]))
    learner.on("dialog", lambda d: d.accept())
    try:
        activity = upload_activity(trainer, learner, package(name), name + " interoperability")
        learner.wait_for_timeout(3500)
        print(name, "launched", "/pluginfile.php/" in learner.url, "frames", len(learner.frames))
        for _ in range(3):
            if not try_player(learner):
                print(name, "controls", learner.evaluate("""() => Array.from(document.querySelectorAll(
                    'button,a,[role="button"]')).filter(el=>el.offsetWidth).map(el=>el.className?.toString().slice(0,55)).slice(0,15)"""))
                break
            learner.wait_for_timeout(1200)
        if name == "Rise":
            slides = learner.locator(".blocks-slide-indicator__button")
            for i in range(min(slides.count(), 50)):
                slide = slides.nth(i)
                if slide.is_visible() and slide.is_enabled():
                    slide.click(timeout=4000)
                    learner.wait_for_timeout(900)
                learner.mouse.wheel(0, 800)
                learner.wait_for_timeout(350)
            print("Rise slide indicators", slides.count())
            for label in ("Continue", "Next lesson", "Complete course", "Finish course"):
                control = learner.get_by_role("button", name=label, exact=True).first
                if control.is_visible() and control.is_enabled():
                    control.click(timeout=3500)
                    learner.wait_for_timeout(1200)
                    print("Activated Rise", label)
        if name == "Captivate":
            learner.wait_for_timeout(9500)
            for _ in range(3):
                nxt = learner.locator('[aria-label*="next" i]').first
                if not nxt.is_visible() or not nxt.is_enabled():
                    break
                nxt.click(timeout=2500)
                learner.wait_for_timeout(1500)
        learner.wait_for_timeout(1300)
        learner.goto(activity)
        reads = responses[("state", "GET", 200)]
        learner.get_by_role("button", name="Open learning again").click()
        learner.wait_for_timeout(3200)
        learner.goto(activity)
        status = learner.get_by_text(re.compile("^Your progress:")).first.inner_text()
        print(name, status)
        if name in ("Rise", "Captivate"):
            print(name, "successful state reads after reopen", responses[("state", "GET", 200)] - reads)
            assert responses[("state", "PUT", 204)] and responses[("state", "GET", 200)]
        if name == "Storyline":
            assert "Completed" in status and responses[("verb", "completed", 204)]
        assert responses[("statements", "PUT", 204)] + responses[("statements", "POST", 200)] > 0
        assert not any(code >= 400 and not (kind == "state" and method == "GET" and code == 404)
                       for (kind, method, code) in responses)
        assert not errors
    finally:
        print(name, "tracking", dict(responses), "resources", dict(errors))
        learner.context.close()
        trainer.context.close()


with sync_playwright() as pw:
    browser = pw.chromium.launch(executable_path=shutil.which("google-chrome"), args=["--no-sandbox"])
    failed = []
    for sample in samples:
        try:
            run(browser, sample)
        except Exception as error:
            print(sample, type(error).__name__, str(error).splitlines()[0][:140] if str(error) and "http" not in str(error) else "")
            failed.append(sample)
    browser.close()
    assert not failed, failed
