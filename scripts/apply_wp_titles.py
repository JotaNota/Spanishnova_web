"""Apply the reviewed WordPress title inventory to a registered LocalWP site."""
import argparse
import json
import subprocess
from pathlib import Path

from spanishnova_upload.config import ROOT
from spanishnova_upload.local import RESULT_PREFIX, local_runtime

MANIFEST = ROOT / "scripts/spanishnova_upload/title_normalization.json"
TYPES = {"grammar", "vocabulary", "practice", "readings", "conversations", "resource"}


def load_manifest(path):
    rows = json.loads(path.read_text(encoding="utf-8-sig"))
    if not isinstance(rows, list) or not rows:
        raise ValueError("Empty or invalid title manifest.")
    seen = set()
    for row in rows:
        post_id = row.get("post_id")
        if (type(post_id) is not int or post_id < 1 or post_id in seen
                or row.get("cpt") not in TYPES
                or not isinstance(row.get("slug"), str) or not row["slug"]
                or not isinstance(row.get("current_title"), str)
                or not isinstance(row.get("proposed_title"), str) or not row["proposed_title"].strip()):
            raise ValueError(f"Invalid or duplicate record: {post_id}")
        seen.add(post_id)
    return rows


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--apply", action="store_true", help="Write titles after preflight; default is read-only.")
    parser.add_argument("--manifest", type=Path, default=MANIFEST, help="Reviewed manifest or reverse backup.")
    args = parser.parse_args()
    try:
        rows = load_manifest(args.manifest)
    except (OSError, ValueError, AttributeError) as exc:
        raise SystemExit(str(exc))
    command, site_root, domain, port = local_runtime()
    request = {"domain": domain, "port": port, "title_normalization": rows,
               "apply_titles": args.apply, "backup_dir": str(site_root / "spanishnova-upload-backups")}
    proc = subprocess.run(command, input=json.dumps(request, ensure_ascii=False).encode("utf-8"),
                          stdout=subprocess.PIPE, stderr=subprocess.PIPE, cwd=site_root)
    result_lines = [line.split(RESULT_PREFIX, 1)[1]
                    for line in proc.stdout.decode("utf-8", errors="replace").splitlines()
                    if RESULT_PREFIX in line]
    if len(result_lines) != 1:
        raise SystemExit("No valid LocalWP result. " + proc.stderr.decode("utf-8", errors="replace"))
    result = json.loads(result_lines[0])
    print(f"Titles: {result['total']} reviewed; {result['planned']} planned; "
          f"{result['unchanged']} unchanged; {result['updated']} updated; {len(result['blocked'])} blocked.")
    for item in result["blocked"]:
        print(f"ID {item['id']}: {item['reason']}")
    if result["backup"]:
        print("Reverse manifest:", result["backup"])
    if result.get("error"):
        print(result["error"])
    if not args.apply and not result["blocked"]:
        print("Dry run only. Use --apply to write.")
    return 1 if proc.returncode or result["blocked"] or result.get("error") else 0


if __name__ == "__main__":
    raise SystemExit(main())
