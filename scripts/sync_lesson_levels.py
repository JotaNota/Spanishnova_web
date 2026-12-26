#!/usr/bin/env python3
"""Set the LocalWP level of the named published lessons to their level in route-inventory.csv."""
import argparse
import csv
import json
import subprocess

from spanishnova_upload.config import ROOT
from spanishnova_upload.local import local_runtime, RESULT_PREFIX

ROUTE = ROOT / "docs/content-system/route-plan/route-inventory.csv"
LEVELS = {"A1": "starter", "A2": "beginner", "B1": "intermediate",
          "B2": "upper-intermediate", "C1": "advanced", "C2": "proficiency"}
TYPES = {"Grammar": "grammar", "Vocabulary": "vocabulary", "Practice": "practice", "Reading": "readings",
         "Conversation": "conversations", "Podcast": "conversations", "Resource": "resource"}


def assignments(slugs):
    with ROUTE.open(encoding="utf-8-sig", newline="") as handle:
        route = [row for row in csv.DictReader(handle) if row["Tipo"] == "Lección"]
    selected = []
    for slug in dict.fromkeys(slugs):
        matches = [row for row in route if row["Slug"] == slug]
        if len(matches) != 1:
            raise SystemExit("Missing or ambiguous route entry: " + slug)
        row = matches[0]
        selected.append({"slug": slug, "cpt": TYPES[row["CPT"]], "level": LEVELS[row["Nivel"][:2]]})
    return selected


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("slugs", nargs="+", help="Lesson slugs as listed in route-inventory.csv.")
    rows = assignments(parser.parse_args().slugs)
    command, site_root, domain, port = local_runtime()
    payload = {"domain": domain, "port": port, "level_assignments": rows,
               "backup_dir": str(site_root / "spanishnova-upload-backups")}
    result = subprocess.run(command, input=json.dumps(payload, ensure_ascii=False).encode("utf-8"),
                            stdout=subprocess.PIPE, stderr=subprocess.PIPE, cwd=site_root)
    expected = {row["slug"] for row in rows}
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
            print(f"{slug}: BLOCKED - {item['error']}")
        else:
            print(f"{slug}: {item['action']} - ID {item['id']}")
    if result.returncode or failed or seen != expected:
        raise SystemExit(result.stderr.decode("utf-8", errors="replace")[-2000:]
                         or "Some levels could not be verified; see results above.")


if __name__ == "__main__":
    main()
