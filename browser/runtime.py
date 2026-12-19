"""Fetch the matched Asyncify loader and PHP binary. Fail closed on any mismatch."""
from hashlib import sha256
from pathlib import Path
from subprocess import PIPE, run

VERSION = "8.4.29"
REVISION = "d6770328d49b7d571744e21f163fd05da04f91f3"
SOURCE = f"https://github.com/WordPress/wordpress-playground/tree/{REVISION}"
BASE = (f"https://raw.githubusercontent.com/WordPress/wordpress-playground/{REVISION}"
        "/packages/php-wasm/web-builds/8-4/asyncify")
CACHE = Path(".runtime")
BINARY = f"{VERSION.replace('.', '_')}/php_8_4.wasm"
HASHES = {
    "php_8_4.js": "85d984f30f648e003b4683ba4ef181532ec2a3452464a2e1b4660764dafbeaac",
    BINARY: "dd17345b0b4efd7662d108f5ee3fb294c57a7caeaa8a5b75c9ff41d78e7034e6",
}


def get_runtime():
    for name, digest in HASHES.items():
        dest = CACHE / name
        if dest.exists():
            data = dest.read_bytes()
        else:
            data = run(["curl", "--fail", "--silent", "--show-error", "--proto", "=https",
                        "--max-time", "120", "--retry", "2", f"{BASE}/{name}"],
                       stdout=PIPE, check=True).stdout
        if sha256(data).hexdigest() != digest:
            raise SystemExit(f"SHA-256 mismatch for {name}. Check the upstream source before retrying.")
        if not dest.exists():
            dest.parent.mkdir(parents=True, exist_ok=True)
            dest.write_bytes(data)
    return CACHE / BINARY
