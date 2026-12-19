"""Create a Finder-friendly offline download containing a single HTML page."""
from pathlib import Path
from zipfile import ZipFile, ZipInfo, ZIP_DEFLATED
import hashlib

page = Path("Dosemark.html").read_bytes()
if not page.startswith(b"<!DOCTYPE html>") or b"@runtime.bin@" in page or b"@english.bin@" in page:
    raise SystemExit("Build the offline file before packaging.")
dest = Path("../Dosemark.zip")
member = ZipInfo("Dosemark.html", date_time=(2026, 12, 19, 0, 0, 0))
member.external_attr = 0o100644 << 16
with ZipFile(dest, "w") as archive:
    archive.writestr(member, page, compress_type=ZIP_DEFLATED, compresslevel=6)
with ZipFile(dest) as archive:
    assert archive.namelist() == ["Dosemark.html"]
    assert archive.testzip() is None and archive.read("Dosemark.html") == page
print(dest.name, dest.stat().st_size, hashlib.sha256(dest.read_bytes()).hexdigest())
