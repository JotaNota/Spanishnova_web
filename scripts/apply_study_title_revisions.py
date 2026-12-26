#!/usr/bin/env python3
"""Normalize only the reviewed legacy titles in the registered LocalWP site."""
import json
import subprocess

from spanishnova_upload.config import ROOT
from spanishnova_upload.local import local_runtime, RESULT_PREFIX


def main():
    rows = json.loads((ROOT / "scripts/spanishnova_upload/study_title_revisions.json").read_text(encoding="utf-8"))
    command, site_root, domain, port = local_runtime()
    payload = {"domain": domain, "port": port, "study_title_revisions": rows,
               "backup_dir": str(site_root / "spanishnova-upload-backups")}
    result = subprocess.run(command, input=json.dumps(payload, ensure_ascii=False).encode("utf-8"),
                            stdout=subprocess.PIPE, stderr=subprocess.PIPE, cwd=site_root)
    expected = {row["wp_slug"] for row in rows}
    seen = set()
    failed = False
    for line in result.stdout.decode("utf-8", errors="replace").splitlines():
        if RESULT_PREFIX not in line:
            continue
        item = json.loads(line.split(RESULT_PREFIX, 1)[1])
        slug = item.get("base_slug")
        if slug not in expected or slug in seen:
            raise SystemExit("Unexpected LocalWP result.")
        seen.add(slug)
        if item.get("error"):
            failed = True
            print(f"{slug}: BLOCKED — {item['error']}")
        else:
            print(f"{slug}: {item['action']} — ID {item['id']}")
    if result.returncode or failed or seen != expected:
        raise SystemExit(result.stderr.decode("utf-8", errors="replace")[-2000:]
                         or "Some title changes could not be verified; see results above.")


if __name__ == "__main__":
    main()
