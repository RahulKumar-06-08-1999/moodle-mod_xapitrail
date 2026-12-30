"""Install the exact public beta downloads through the disposable site's web interface."""
import hashlib
import json
import os
from pathlib import Path
import re
import shutil
import subprocess
from urllib.request import Request, urlopen

from playwright.sync_api import expect, sync_playwright

root = "http://127.0.0.1:8000"
owner = "RahulKumar-06-08-1999"


def package(repo, name):
    api = f"https://api.github.com/repos/{owner}/{repo}/releases/tags/v0.0.1-beta"
    request = Request(api, headers={"Authorization": "Bearer " + os.environ["RELEASE_METADATA_TOKEN"]})
    with urlopen(request, timeout=30) as response:
        assets = json.load(response)["assets"]
    asset, = (item for item in assets if item["name"] == name)
    with urlopen(asset["browser_download_url"], timeout=60) as response:
        content = response.read()
    assert "sha256:" + hashlib.sha256(content).hexdigest() == asset["digest"]
    target = Path(os.environ["RUNNER_TEMP"]) / name
    target.write_bytes(content)
    return target


def install(page, archive, component):
    page.goto(root + "/admin/tool/installaddon/index.php")
    page.locator(".fp-btn-choose").click()
    picker = page.locator(".moodle-dialogue:visible").filter(has=page.locator(".fp-repo-area"))
    picker.get_by_text("Upload a file", exact=True).first.click()
    picker.locator('input[type="file"]').set_input_files(archive)
    picker.get_by_role("button", name="Upload this file").click()
    expect(page.locator(".filepicker-filename")).to_contain_text(archive.name)
    page.get_by_role("button", name="Install plugin from the ZIP file").click()
    expect(page.locator(".plugin-install-console")).to_contain_text(component)
    page.get_by_role("button", name="Continue", exact=True).click()
    if page.get_by_text("Server checks", exact=True).first.is_visible():
        page.get_by_role("button", name="Continue", exact=True).click()
    page.get_by_role("button", name=re.compile("Upgrade Moodle database")).click()
    page.get_by_role("button", name="Continue", exact=True).click()
    if "/upgradesettings.php" in page.url:
        save = page.get_by_role("button", name="Save changes", exact=True)
        if save.count():
            save.click()
    version = subprocess.check_output(["php", "moodle/admin/cli/cfg.php", "--component=" + component,
                                      "--name=version"], text=True).strip()
    assert re.fullmatch(r"\d{10}", version), (component, version)
    print(f"Installed {archive.name} via Moodle web installer: {component} {version}", flush=True)


with sync_playwright() as pw:
    browser = pw.chromium.launch(executable_path=shutil.which("google-chrome"), args=["--no-sandbox"])
    page = browser.new_page()
    page.goto(root + "/login/index.php")
    expect(page.locator("#login .toggle-sensitive-btn")).to_be_attached()
    page.locator("#username").fill("admin")
    page.locator("#password").fill(os.environ["TRAIL_PASSWORD"])
    page.locator('form:has(#password) button[type="submit"]').click()
    for repo, name, component in [
        ("moodle-theme_taalfolio", "taalfolio-0.0.1-beta.zip", "theme_marginstudy"),
        ("moodle-mod_xapitrail", "xapitrail-0.0.1-beta.zip", "mod_xapitrail"),
    ]:
        try:
            install(page, package(repo, name), component)
        except Exception:
            print("Installer screen:", page.locator("body").inner_text()[:2400])
            raise
    browser.close()
