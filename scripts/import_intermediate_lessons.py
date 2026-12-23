#!/usr/bin/env python3
"""Create missing B1 LocalWP drafts, or publish the selected posts after review."""
import argparse
import csv
import json
import os
import subprocess
import tempfile
from spanishnova_upload.local import local_runtime, RESULT_PREFIX
from spanishnova_upload.config import ROOT

SYSTEM = ROOT / "docs/content-system"
HTML = SYSTEM / "generated/html"
ROADMAPS = SYSTEM / "roadmaps"
SELECTED = {
    "vocabulary": ["childhood-and-school-life", "road-accidents-and-emergencies",
                   "gifts-and-personal-belongings", "luggage-and-travel-accessories",
                   "moving-house-and-rental-agreements", "banking-and-financial-services",
                   "weather-and-natural-phenomena"],
    "grammar": ["pronombres-objeto-combinados", "preterito-perfecto-reflexivos", "ya-no-todavia",
                "condicional-real-presente-futuro", "conectores-causa-consecuencia-contraste",
                "b1-grammar-connectors-for-examples-and-reformulation"],
    "practice": ["b1-practice-describe-past-habits", "b1-practice-describe-plans-that-changed",
                 "past-story-practice", "b1-practice-describe-giving-and-receiving",
                 "giving-lending-sending", "b1-practice-describe-changes-over-time",
                 "before-after-past", "b1-practice-give-recommendations",
                 "predictions-future-events", "aunque-sin-embargo-por-eso"],
    "conversations": ["childhood-memory", "b1-conversation-describe-an-unexpected-event",
                      "b1-podcast-experiences-abroad", "b1-conversation-have-you-ever",
                      "what-would-you-do", "b1-conversation-talk-about-your-future-plans",
                      "b1-podcast-two-sides-of-a-discussion", "defend-an-opinion"],
    "readings": ["unexpected-experience-reading"],
}
ROADMAP_NAMES = {"vocabulary": "vocabulary", "grammar": "grammar", "practice": "practice",
                 "conversations": "conversation", "readings": "reading"}
TYPE_MAP = {"Vocabulary": "vocabulary", "Grammar": "grammar", "Practice": "practice",
            "Conversation": "conversations", "Podcast": "conversations", "Readings": "readings"}


def read_csv(path):
    with path.open(encoding="utf-8-sig", newline="") as handle:
        reader = csv.DictReader(handle)
        return list(reader.fieldnames), list(reader)


def save_csv(path, fields, rows):
    with tempfile.NamedTemporaryFile(mode="w", encoding="utf-8", newline="", dir=path.parent,
                                     delete=False) as handle:
        writer = csv.DictWriter(handle, fieldnames=fields, lineterminator="\n")
        writer.writeheader()
        writer.writerows(rows)
    os.replace(handle.name, path)


def prepare():
    _, route = read_csv(SYSTEM / "route-plan/route-inventory.csv")
    payload, metadata, tables = [], {}, {}
    for cpt, slugs in SELECTED.items():
        path = ROADMAPS / (ROADMAP_NAMES[cpt] + "-roadmap.csv")
        fields, rows = read_csv(path)
        tables[cpt] = (path, fields, rows)
        for slug in slugs:
            match = [r for r in rows if r.get("base_slug", r.get("slug")) == slug]
            if len(match) != 1:
                raise SystemExit("Missing or ambiguous roadmap: " + slug)
            row = match[0]
            wp_slug = row.get("wp_slug") or slug
            rr = [r for r in route if r["Nivel"] == "B1 · Intermediate" and r["Tipo"] == "Lección"
                  and TYPE_MAP.get(r["CPT"]) == cpt and
                  (r["Slug"] in {slug, wp_slug} or
                   (cpt == "vocabulary" and r["source_pk"] == row["pk_vocabulary"]))]
            if len(rr) != 1:
                raise SystemExit("Missing or ambiguous B1 route: " + slug)
            candidates = [HTML / cpt / (slug + ".html")]
            if cpt == "grammar":
                candidates += [HTML / cpt / folder / (slug + ".html") for folder in ("verbs", "tenses", "particles")]
            matches = [p for p in candidates if p.is_file()]
            if len(matches) != 1:
                raise SystemExit("Missing or ambiguous HTML: " + slug)
            html = matches[0].read_text(encoding="utf-8").strip()
            if not html:
                raise SystemExit("Empty HTML: " + slug)
            metadata[slug] = (cpt, row)
            payload.append(dict(base_slug=slug, wp_slug=wp_slug, wp_post_id=row.get("wp_post_id", ""),
                                cpt=cpt, title=rr[0]["Lección"], content=html, status=row["status"],
                                tax={"level_tax": ["intermediate"], "route_tax": ["intermediate"],
                                     "post_tags": ["podcast"] if rr[0]["CPT"] == "Podcast" else []},
                                last_seen=row.get("last_wp_seen_modified_gmt", ""),
                                last_upload=row.get("last_wp_upload_modified_gmt", ""),
                                route_block=rr[0]["Módulo"], route_step=""))
    return payload, metadata, tables


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--publish", action="store_true", help="Publish existing selected LocalWP drafts; never create in this mode.")
    parser.add_argument("--check", action="store_true", help="Validate sources without accessing WordPress.")
    args = parser.parse_args()
    payload, metadata, tables = prepare()
    if args.check:
        print(f"{len(payload)} B1 lesson sources and route entries verified.")
        return
    command, site_root, domain, port = local_runtime()
    request = dict(domain=domain, port=port, create_missing_only=not args.publish,
                   publish_selected=args.publish, posts=payload,
                   backup_dir=str(site_root / "spanishnova-upload-backups"))
    result = subprocess.run(command, input=json.dumps(request, ensure_ascii=False).encode("utf-8"),
                            stdout=subprocess.PIPE, stderr=subprocess.PIPE, cwd=site_root)
    completed, changed, failed = set(), set(), 0
    for line in result.stdout.decode("utf-8", errors="replace").splitlines():
        if RESULT_PREFIX not in line:
            continue
        item = json.loads(line.split(RESULT_PREFIX, 1)[1])
        slug = item["base_slug"]
        if slug not in metadata or slug in completed:
            raise SystemExit("Unexpected import result.")
        completed.add(slug)
        if item.get("error"):
            failed += 1
            print(f"{slug}: BLOCKED — {item['error']}")
            continue
        cpt, row = metadata[slug]
        status = item.get("wp_status", "draft")
        row.update(status="published" if status == "publish" else "draft",
                   wp_post_id=str(item["id"]), wp_slug=item["slug"], wp_status=status,
                   last_wp_seen_modified_gmt=item["modified_gmt"])
        if item["action"] == "created":
            row["last_wp_upload_modified_gmt"] = item["modified_gmt"]
        changed.add(cpt)
        print(f"{slug}: {item['action']} — ID {item['id']}")
    for cpt in changed:
        path, fields, rows = tables[cpt]
        for key in ("wp_post_id", "wp_slug", "wp_status", "last_wp_seen_modified_gmt", "last_wp_upload_modified_gmt"):
            if key not in fields:
                fields.append(key)
        save_csv(path, fields, rows)
    missing = len(payload) - len(completed)
    print(f"B1 lessons: {len(completed)-failed} successful; {failed} blocked; {missing} not processed.")
    if result.returncode or failed or missing:
        if result.stderr:
            print(result.stderr.decode("utf-8", errors="replace")[-2000:])
        raise SystemExit(1)


if __name__ == "__main__":
    main()
