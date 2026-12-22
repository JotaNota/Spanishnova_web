#!/usr/bin/env python3
"""Create the selected A1 lessons as local drafts, or explicitly publish them."""
import argparse
import csv
import json
import subprocess
from spanishnova_upload.local import local_runtime, RESULT_PREFIX
from spanishnova_upload.config import ROOT

LESSONS = [
    ["talk-about-family","conversations","relationships","",[]],
    ["describe-your-home","conversations","home","",[]],
    ["ordering-food","conversations","food","",[]],
    ["where-are-you-going","conversations","travel","",[]],
    ["family-belongings","conversations","relationships","",["podcast"]],
    ["meal-with-friends","conversations","food","",["podcast"]],
    ["abilities","conversations","hobbies","",["podcast"]],
    ["phone-conversation","conversations","daily-life","",["podcast"]],
    ["demonstratives-possessives","practice","home","",[]],
    ["daily-obligations","practice","work","",[]],
    ["time-and-dates","grammar","","ser",[]]
]
ROUTE = ROOT / "docs/content-system/route-plan/route-inventory.csv"
HTML = ROOT / "docs/content-system/generated/html"
TYPE_MAP = {"Grammar": "grammar", "Practice": "practice", "Conversation": "conversations", "Podcast": "conversations"}


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--publish', action='store_true', help='Publish only the existing selected Starter lessons on LocalWP; never create posts in this mode.')
    args = parser.parse_args()
    with ROUTE.open(encoding="utf-8-sig", newline="") as handle:
        route = list(csv.DictReader(handle))
    payload = []
    for slug, cpt, topic, grammar, tags in LESSONS:
        matches = [r for r in route if r["Nivel"] == "A1 · Starter" and r["Tipo"] == "Lección" and r["Slug"] == slug]
        if len(matches) != 1 or TYPE_MAP.get(matches[0]["CPT"]) != cpt:
            raise SystemExit("Missing or ambiguous route entry: " + slug)
        row = matches[0]
        path = HTML / cpt / (slug + ".html")
        content = path.read_text(encoding="utf-8").strip()
        if not content:
            raise SystemExit("Empty HTML: " + slug)
        payload.append({"base_slug": slug, "wp_slug": slug, "wp_post_id": "",
                        "cpt": cpt, "title": row["Lección"], "content": content,
                        "status": "planned", "tax": {"level_tax": ["starter"],
                        "grammar_tax": [grammar] if grammar else [],
                        "topic_tax": [topic] if topic else [], "route_tax": ["starter"],
                        "post_tags": tags}, "last_seen": "", "last_upload": "",
                        "route_block": row["Módulo"], "route_step": ""})
    command, site_root, domain, port = local_runtime()
    request = {"domain": domain, "port": port, "create_missing_only": not args.publish, "publish_selected": args.publish,
               "posts": payload, "backup_dir": str(site_root / "spanishnova-upload-backups")}
    result = subprocess.run(command, input=json.dumps(request, ensure_ascii=False).encode("utf-8"),
                            stdout=subprocess.PIPE, stderr=subprocess.PIPE, cwd=site_root)
    completed, failures = set(), 0
    for line in result.stdout.decode("utf-8", errors="replace").splitlines():
        if RESULT_PREFIX not in line:
            continue
        item = json.loads(line.split(RESULT_PREFIX, 1)[1])
        slug = item["base_slug"]
        if slug not in {r["base_slug"] for r in payload} or slug in completed:
            raise SystemExit("Unexpected import result.")
        completed.add(slug)
        if item.get("error"):
            failures += 1
            print(f"{slug}: BLOCKED — {item['error']}")
        else:
            print(f"{slug}: {item['action']} — ID {item['id']}")
    missing = len(payload) - len(completed)
    print(f"Starter lessons: {len(completed) - failures} successful; {failures} blocked; {missing} not processed.")
    if result.returncode or missing or failures:
        if result.stderr:
            print(result.stderr.decode("utf-8", errors="replace")[-2000:])
        raise SystemExit(1)


if __name__ == "__main__":
    main()
