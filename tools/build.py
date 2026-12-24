#!/usr/bin/env python3
"""Build the WordPress upload ZIP from the sibling theme directory."""
import argparse
import stat
from pathlib import Path
from zipfile import ZipFile, ZipInfo, ZIP_DEFLATED

parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument("output", type=Path)
args = parser.parse_args()
theme = Path(__file__).resolve().parents[1] / "khat-farman"
output = args.output.resolve()
if output.is_relative_to(theme):
    parser.error("output must be outside the theme directory")
with ZipFile(output, "x") as archive:
    for path in sorted(theme.rglob("*")):
        if path.is_symlink():
            raise ValueError("symlink in theme")
        if path.is_dir():
            continue
        if not path.is_file():
            raise ValueError("non-regular theme entry")
        info = ZipInfo(path.relative_to(theme.parent).as_posix(), (1980, 1, 1, 0, 0, 0))
        info.create_system = 3
        info.external_attr = (stat.S_IFREG | 0o644) << 16
        archive.writestr(info, path.read_bytes(), compress_type=ZIP_DEFLATED, compresslevel=9)
