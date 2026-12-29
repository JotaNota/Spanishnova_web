#!/usr/bin/env python3
"""Apply one reviewed content revision to its existing published LocalWP post."""
import argparse
import base64
import json
import subprocess

from spanishnova_upload.config import ROOT
from spanishnova_upload.local import local_runtime, RESULT_PREFIX


def main():
    revisions = json.loads((ROOT / "scripts/spanishnova_upload/editorial_revisions.json").read_text(encoding="utf-8"))
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("slug", choices=sorted(revisions))
    args = parser.parse_args()
    revision = dict(revisions[args.slug])
    revision["base_slug"] = args.slug
    if "html" in revision:
        revision["content"] = (ROOT / revision.pop("html")).read_text(encoding="utf-8")
    if "image" in revision.get("create", {}):
        image = (ROOT / revision["create"]["image"]).read_bytes()
        revision["create"] = {**revision["create"], "image_data": base64.b64encode(image).decode("ascii")}
    command, site_root, domain, port = local_runtime()
    payload = {"domain": domain, "port": port, "editorial_revision": revision,
               "backup_dir": str(site_root / "spanishnova-upload-backups")}
    result = subprocess.run(command, input=json.dumps(payload, ensure_ascii=False).encode("utf-8"),
                            stdout=subprocess.PIPE, stderr=subprocess.PIPE, cwd=site_root)
    items = [json.loads(line.split(RESULT_PREFIX, 1)[1])
             for line in result.stdout.decode("utf-8", errors="replace").splitlines()
             if RESULT_PREFIX in line]
    if len(items) != 1 or result.returncode or items[0].get("error"):
        detail = items[0].get("error") if len(items) == 1 else None
        raise SystemExit(detail or result.stderr.decode("utf-8", errors="replace")[-2000:]
                         or "Unable to verify the revision.")
    item = items[0]
    print(f"{args.slug}: {item['action']} — ID {item['id']}")


if __name__ == "__main__":
    main()
