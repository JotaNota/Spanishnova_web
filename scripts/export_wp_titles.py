#!/usr/bin/env python3
"""Export the actual published titles of the registered LocalWP site to CSV."""
import argparse
import csv
from datetime import datetime
import json
from pathlib import Path
import subprocess

from spanishnova_upload.local import local_runtime, RESULT_PREFIX

TYPES = ("grammar", "vocabulary", "practice", "readings", "conversations", "resource")
FIELDS = ("post_id", "cpt", "slug", "current_title", "proposed_title")


def validate_rows(rows):
    if not isinstance(rows, list):
        raise ValueError("Missing title inventory.")
    if not rows:
        raise ValueError("No published lessons found.")
    seen = set()
    for row in rows:
        if not isinstance(row, dict):
            raise ValueError("Invalid title record.")
        post_id = str(row.get("post_id", ""))
        if not post_id.isdigit() or int(post_id) < 1 or post_id in seen:
            raise ValueError("Invalid or duplicate WordPress ID.")
        if row.get("cpt") not in TYPES or not isinstance(row.get("slug"), str) or not row["slug"]:
            raise ValueError("Invalid content type or slug.")
        if not isinstance(row.get("current_title"), str):
            raise ValueError("Invalid title.")
        seen.add(post_id)
    return sorted(rows, key=lambda row: (TYPES.index(row["cpt"]), row["slug"], int(row["post_id"])))


def export_csv(path, rows):
    rows = validate_rows(rows)
    with path.open("x", encoding="utf-8-sig", newline="") as stream:
        writer = csv.DictWriter(stream, fieldnames=FIELDS)
        writer.writeheader()
        for row in rows:
            writer.writerow({**{key: row[key] for key in FIELDS[:-1]}, "proposed_title": ""})
    return len(rows)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--output", type=Path, help="Output CSV file (must not already exist).")
    args = parser.parse_args()
    command, site_root, domain, port = local_runtime()
    result = subprocess.run(command, input=json.dumps({
        "domain": domain, "port": port, "export_titles": True
    }).encode("utf-8"), stdout=subprocess.PIPE, stderr=subprocess.PIPE, cwd=site_root)
    messages = [json.loads(line.split(RESULT_PREFIX, 1)[1])
                for line in result.stdout.decode("utf-8", errors="replace").splitlines()
                if RESULT_PREFIX in line]
    if result.returncode or len(messages) != 1 or messages[0].get("error"):
        raise SystemExit((messages[0].get("error") if len(messages) == 1 else None)
                         or result.stderr.decode("utf-8", errors="replace")[-2000:]
                         or "Unable to export titles.")
    output = args.output or site_root / ("spanishnova-titles-" + datetime.now().strftime("%Y%m%d-%H%M%S") + ".csv")
    try:
        count = export_csv(output, messages[0].get("titles"))
    except (OSError, ValueError) as error:
        raise SystemExit(str(error))
    print(f"{count} published titles exported.")
    print(output.resolve())


if __name__ == "__main__":
    main()
