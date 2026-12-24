#!/usr/bin/env python3
"""Exercise installer against disposable mock WordPress trees and WP-CLI."""
import os
import stat
import subprocess
import sys
import tempfile
from pathlib import Path
from zipfile import ZipFile, ZipInfo

installer = Path(__file__).with_name("install.sh").resolve()
bundle = Path(sys.argv[1]).resolve()
with tempfile.TemporaryDirectory() as tmp:
    root = Path(tmp)
    wp = root / "wordpress"
    themes = wp / "wp-content/themes"
    themes.mkdir(parents=True)
    (wp / "wp-includes").mkdir()
    for name in ("wp-load.php", "wp-settings.php", "wp-includes/version.php", "wp-config.php"):
        (wp / name).touch()
    bin_dir = root / "bin"
    bin_dir.mkdir()
    mock = bin_dir / "wp"
    events = root / "events"
    mock.write_text("""#!/usr/bin/env bash
set -eu
if [[ "$*" == "--info" ]]; then exit 0; fi
case "$*" in
    *"core version") echo "${MOCK_VERSION:-6.7}"; exit "${MOCK_CORE_FAIL:-0}" ;;
    *"theme activate khat-farman") echo activate >> "$MOCK_EVENTS"; exit "${MOCK_ACTIVATE_FAIL:-0}" ;;
    *) exit 99 ;;
esac
""")
    mock.chmod(0o755)
    env = dict(os.environ, PATH=str(bin_dir) + os.pathsep + os.environ["PATH"], MOCK_EVENTS=str(events))
    count = 0

    def run(label, args, success, extra=None):
        global count
        result = subprocess.run(["bash", str(installer), *args], env={**env, **(extra or {})},
                                stdout=subprocess.PIPE, stderr=subprocess.PIPE, timeout=30)
        if (result.returncode == 0) != success:
            raise AssertionError(f"{label}: unexpected exit {result.returncode}")
        count += 1
        print(f"PASS {label}")

    def options(zip_file=bundle):
        return ["--path", str(wp), "--zip", str(zip_file)]

    run("help", ["--help"], True)
    run("missing arguments", [], False)
    run("unknown argument", ["--bogus"], False)
    run("valid dry run", options() + ["--dry-run"], True)
    run("activation dry run", options() + ["--dry-run", "--activate"], True)
    assert not list(themes.iterdir()) and not events.exists()
    run("core check failure", options() + ["--dry-run"], False, {"MOCK_CORE_FAIL": "1"})
    run("old core version", options() + ["--dry-run"], False, {"MOCK_VERSION": "6.4"})
    run("wrong WP path", ["--path", str(root), "--zip", str(bundle)], False)
    target = themes / "khat-farman"
    target.mkdir()
    sentinel = target / "keep"
    sentinel.write_text("keep")
    run("existing theme refusal", options(), False)
    assert sentinel.read_text() == "keep"
    sentinel.unlink()
    target.rmdir()
    target.symlink_to(root / "absent")
    run("dangling target symlink refusal", options(), False)
    target.unlink()
    for label, filename, payload, mode in [
        ("traversal", "khat-farman/../escape.php", b"<?php", None),
        ("absolute path", "/escape.php", b"<?php", None),
        ("wrong root", "other/file.php", b"<?php", None),
        ("backslash path", "khat-farman/..\\escape.php", b"<?php", None),
        ("symlink entry", "khat-farman/link.php", b"../outside", stat.S_IFLNK | 0o777),
        ("invalid PHP", "khat-farman/bad.php", b"<?php function {", None),
        ("invalid JS", "khat-farman/bad.js", b"const = ;", None),
    ]:
        bad = root / (label.replace(" ", "-") + ".zip")
        with ZipFile(bundle) as original, ZipFile(bad, "w") as archive:
            for entry in original.infolist():
                archive.writestr(entry, original.read(entry))
            entry = ZipInfo(filename)
            if mode:
                entry.create_system = 3
                entry.external_attr = mode << 16
            archive.writestr(entry, payload)
        run(label, options(bad) + ["--dry-run"], False)
        assert not list(themes.iterdir())
    run("mock filesystem install", options(), True)
    assert (target / "style.css").is_file() and not events.exists()
    run("reinstall refused", options(), False)
    import shutil
    shutil.rmtree(target)
    run("explicit mock activation failure", options() + ["--activate"], False, {"MOCK_ACTIVATE_FAIL": "1"})
    assert target.is_dir() and events.read_text() == "activate\n"
    shutil.rmtree(target)
    run("explicit mock activation", options() + ["--activate"], True)
    assert events.read_text() == "activate\nactivate\n"
    print(f"{count} installer scenarios passed")
