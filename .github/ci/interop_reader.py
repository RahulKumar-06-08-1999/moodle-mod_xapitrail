"""Inspect actual GNOME Orca speech events in an isolated desktop with test accounts."""
import os
import pty
import threading
from pathlib import Path
import re
import subprocess
import time

from playwright.sync_api import sync_playwright
from journey import fixture, root, view

temp = Path(os.environ["RUNNER_TEMP"])
log = temp / "orca.log"
os.environ.update(ACCESSIBILITY_ENABLED="1", GTK_MODULES="gail:atk-bridge", MOZ_ACCESSIBILITY_ATSPI="1",
                  MOZ_ENABLE_WAYLAND="0", XDG_SESSION_TYPE="x11", LANG="en_US.UTF-8")
os.environ.pop("NO_AT_BRIDGE", None)
subprocess.run(["gsettings", "set", "org.gnome.desktop.interface", "toolkit-accessibility", "true"], check=True)
subprocess.Popen(["openbox"], stderr=subprocess.DEVNULL)
subprocess.run(["pulseaudio", "--start", "--exit-idle-time=-1"], check=True)
subprocess.run(["pactl", "load-module", "module-null-sink", "sink_name=reader"], check=True)
subprocess.run(["pactl", "set-default-sink", "reader"], check=True)
subprocess.run(["speech-dispatcher", "-d"], check=False)
subprocess.run(["orca", "--version"], check=True)
master, slave = pty.openpty()


def record_speech():
    # Orca uses line buffering on a terminal. Avoid losing the last block of a short test.
    with log.open("wb", buffering=0) as output:
        while True:
            output.write(os.read(master, 8192))


threading.Thread(target=record_speech, daemon=True).start()


def read_log():
    return log.read_text(errors="replace") if log.exists() else ""


def listen(control, phrase, key=None):
    subprocess.run(["xdotool", "key", "Control_L"], check=True)
    page.wait_for_timeout(400)
    offset = len(read_log())
    if key:
        subprocess.run(["xdotool", "key", key], check=True)
    else:
        control.focus()
    for tick in range(32):
        if tick == 9:
            # Orca's desktop Where Am I command repeats the name of the focused control.
            subprocess.run(["xdotool", "key", "KP_Enter"], check=True)
        if tick == 19:
            control.blur()
            page.wait_for_timeout(300)
            control.focus()
        page.wait_for_timeout(250)
        events = [s.split("SPEECH OUTPUT:", 1)[1] for s in read_log()[offset:].splitlines() if "SPEECH OUTPUT:" in s]
        if (control.evaluate("el => el === document.activeElement") and
                any(phrase.casefold() in event.casefold() for event in events)):
            print("Orca speech confirmed:", phrase, "via", (key or "focus") if tick < 9 else "repeat or refocus")
            return True
    print("Orca words:", [e[:80] for e in events[-5:] if not re.search("http|token|sesskey|password|secret|[a-z0-9]{25,}", e, re.I)])
    print("No speech match:", phrase, "events", len(events), "log bytes", log.stat().st_size if log.exists() else 0,
          "process", reader.poll(), "control focused", control.evaluate("el => el === document.activeElement"))
    return False


with sync_playwright() as pw:
    with open(temp / "reader.log", "wb") as output:
        reader = subprocess.Popen(["orca", "--replace", "--enable=speech", "--debug-file=" + os.ttyname(slave)],
                                  stdout=output, stderr=output)
    time.sleep(6)
    browser = pw.firefox.launch(headless=False, firefox_user_prefs={"accessibility.force_disabled": -1})
    try:
        page = browser.new_page()
        page.goto(root + "/login/index.php")
        token = page.locator('form:has(#password) input[name="logintoken"]').input_value()
        page.request.post(root + "/login/index.php", form={
            "username": "trainer", "password": os.environ["TRAIL_PASSWORD"], "logintoken": token,
        })
        page.goto(view)
        page.get_by_role("link", name="Learner progress").click()
        page.bring_to_front()
        page.wait_for_load_state("networkidle")
        subprocess.run(["xdotool", "search", "--onlyvisible", "--class", "firefox", "windowactivate", "--sync"],
                       timeout=8, check=False)
        page.wait_for_timeout(5500)
        subprocess.run(["xdotool", "key", "Control_L"], check=True)
        page.locator("#xapitrail-search").focus()
        page.wait_for_timeout(1400)
        checks = []
        menu = page.locator(".ms-mode summary")
        checks.append(listen(menu, "Appearance"))
        menu.press("Enter")
        page.locator("#ms-choice").wait_for(state="visible")
        checks.append(listen(page.locator("#ms-choice"), "Appearance", "Tab"))
        if page.locator(".ms-mode[open]").count():
            menu.press("Enter")
        checks.append(listen(page.locator("#xapitrail-search"), "Find a learner"))
        checks.append(listen(page.locator("form:has(#xapitrail-search) button"), "Search", "Tab"))
        checks.append(listen(page.get_by_role("button", name="Download CSV"), "Download CSV"))
        page.goto(f"{root}/course/view.php?id={fixture['course']}")
        page.wait_for_load_state("networkidle")
        page.wait_for_timeout(4500)
        reading = page.locator(".tf-reading summary")
        checks.append(listen(reading, "Reading preferences"))
        reading.press("Enter")
        page.locator("#tf-textsize").wait_for(state="visible")
        checks.append(listen(page.locator("#tf-textsize"), "Text size", "Tab"))
        print("Orca matched", sum(checks), "of", len(checks))
        if not all(checks):
            raw = read_log()
            print("AT focus changes:", raw.count("object:state-changed:focused"))
            for line in raw.splitlines()[-15:]:
                if not re.search(r"http|token|sesskey|password|secret|[a-z0-9]{25,}", line, re.I):
                    print("Event:", line[:140])
            print("Orca diagnostics", {p: raw.lower().count(p) for p in [
                "firefox", "speech output", "focused", "exception", "fail", "speech-dispatcher", "active window"]})
            for line in raw.splitlines():
                if "http" not in line and re.search("Error:|[Ff]ailed to initialize|[Uu]nable to start", line):
                    print(line[:110])
                    break
            # Keep full output, including URLs and browser state, off the public log.
            for line in (temp / "reader.log").read_text(errors="replace").splitlines()[:20]:
                if re.search("Error|warning|failed|usage", line, re.I) and "http" not in line:
                    print(line[:120])
            raise AssertionError("Check unannounced controls")
    finally:
        reader.terminate()
        browser.close()
