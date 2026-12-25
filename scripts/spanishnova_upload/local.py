"""Native, credential-free uploader for the registered LocalWP site."""
import json
import os
import re
import subprocess
import tempfile
from pathlib import Path

from .config import ROOT
from .roadmap import read_roadmap_rows, select_roadmap_row
from .uploader import find_html, split_terms

RESULT_PREFIX = "SN_UPLOAD_RESULT "
STARTER_VOCABULARY = ["greetings-and-introductions","feelings","places","everyday-activities","numbers","personal-belongings","family","furniture-and-household-objects","work-and-workplaces","food-and-drinks","sports","household-activities","directions-and-locations","transportation","personal-information","meses-y-dias-de-la-semana","weather"]
STARTER_DUPLICATE_DRAFTS = {"food-and-drinks": 8807, "meses-y-dias-de-la-semana": 8809}


def local_runtime():
    wp_root = next((p for p in ROOT.parents if (p / "wp-config.php").is_file()), None)
    if wp_root is None or wp_root.name != "public" or wp_root.parent.name != "app":
        raise SystemExit("Upload blocked: theme is not inside a LocalWP app/public directory.")
    site_root = wp_root.parent.parent
    appdata = os.environ.get("APPDATA")
    if not appdata:
        raise SystemExit("This LocalWP upload mode requires Windows.")
    local = Path(appdata) / "Local"
    try:
        sites = json.loads((local / "sites.json").read_text(encoding="utf-8-sig"))
    except (OSError, ValueError):
        raise SystemExit("Cannot read LocalWP site registry.")
    matches = [(key, site) for key, site in sites.items()
               if site.get("path") and Path(os.path.expandvars(site["path"])).expanduser().resolve() == site_root.resolve()]
    if len(matches) != 1:
        raise SystemExit("Upload blocked: current WordPress directory is not uniquely registered in LocalWP.")
    key, site = matches[0]
    site_id = site.get("id") or key
    if not re.fullmatch(r"[A-Za-z0-9_-]+", site_id):
        raise SystemExit("Invalid LocalWP site identifier.")
    services = site.get("services", {})
    version = services.get("php", {}).get("version") or site.get("phpVersion")
    if not version:
        raise SystemExit("Cannot determine the site's PHP version.")
    ini = local / "run" / site_id / "conf" / "php" / "php.ini"
    if not ini.is_file():
        raise SystemExit("LocalWP runtime is unavailable. Start the registered site.")
    roots = [local / "lightning-services"]
    for env_key in ("LOCALAPPDATA", "ProgramFiles", "ProgramFiles(x86)"):
        if os.environ.get(env_key):
            base = Path(os.environ[env_key])
            for folder in (base / "Local", base / "Programs" / "Local"):
                roots.append(folder / "resources" / "extraResources" / "lightning-services")
    candidates = []
    for directory in roots:
        for service in directory.glob("php-" + version + "*"):
            if service.name.split("+")[0] != "php-" + version:
                continue
            candidates.extend(service.rglob("php.exe"))
    if not candidates:
        raise SystemExit("Cannot locate the PHP executable for LocalWP PHP " + version)
    # The generated php.ini usually points to the actual service build.
    ini_text = ini.read_text(encoding="utf-8", errors="replace").replace("\\", "/").lower()
    candidates.sort(key=lambda p: (str(p.parent).replace("\\", "/").lower() in ini_text,
                                   str(p).lower()), reverse=True)
    php = candidates[0]
    db = next((v for v in services.values() if v.get("role") == "db"), services.get("mysql", {}))
    ports = db.get("ports", {}).get("MYSQL", [])
    port = int(ports[0]) if ports else None
    if not port or not 1 <= port <= 65535:
        raise SystemExit("Cannot verify the registered LocalWP database port.")
    command = [str(php), "-c", str(ini), "-d", "mysqli.default_port=" + str(port),
               "-d", "display_errors=stderr", "-d", "log_errors=0",
               str(ROOT / "scripts" / "spanishnova_upload" / "local_upload.php"), str(wp_root)]
    return command, site_root, site.get("domain", ""), port


def local_batch(content_type, roadmap_path, slugs, replace_drafts=False, reconcile_starter=False):
    if reconcile_starter:
        if content_type != "vocabulary" or set(slugs) != set(STARTER_VOCABULARY):
            raise SystemExit("Starter reconciliation requires the complete vocabulary batch.")
    if len(set(slugs)) != len(slugs):
        raise SystemExit("Duplicate requested slugs.")
    fields, rows = read_roadmap_rows(roadmap_path)
    if not fields:
        raise SystemExit("Missing roadmap header.")
    selected = {}
    payload = []
    for slug in slugs:
        row = select_roadmap_row(rows, slug)
        if row.get("cpt") != content_type:
            raise SystemExit("Roadmap content type mismatch: " + slug)
        if row.get("status") not in ({"not-created", "planned", "draft", "published"} if reconcile_starter else {"not-created", "planned", "draft"}):
            raise SystemExit("Protected roadmap status: " + slug)
        html = find_html(row, known_slugs={item.get("base_slug", "").strip() for item in rows})
        if not html.is_file() or not html.read_text(encoding="utf-8").strip():
            raise SystemExit("Missing or empty HTML: " + str(html))
        selected[slug] = row
        tax = {key: split_terms(row.get(key, "")) for key in ("level_tax", "grammar_tax", "topic_tax", "route_tax", "post_tags")}
        payload.append({"base_slug": slug, "wp_slug": row.get("wp_slug", "").strip() or slug,
                        "wp_post_id": row.get("wp_post_id", "").strip(),
                        "cpt": content_type, "title": row.get("public_title", ""),
                        "content": html.read_text(encoding="utf-8").strip(),
                        "status": row.get("status"), "tax": tax,
                        "last_seen": row.get("last_wp_seen_modified_gmt", ""),
                        "last_upload": row.get("last_wp_upload_modified_gmt", ""),
                        "route_block": row.get("route_block", ""), "route_step": row.get("route_step", "")})
    command, site_root, domain, port = local_runtime()
    request = {"domain": domain, "port": port, "replace_drafts": replace_drafts,
               "posts": payload, "backup_dir": str(site_root / "spanishnova-upload-backups"),
               "reconcile_starter": reconcile_starter,
               "duplicate_drafts": STARTER_DUPLICATE_DRAFTS if reconcile_starter else {}}
    result = subprocess.run(command, input=json.dumps(request, ensure_ascii=False).encode("utf-8"),
                            stdout=subprocess.PIPE, stderr=subprocess.PIPE, cwd=site_root)
    completed = set()
    failures = 0
    for line in result.stdout.decode("utf-8", errors="replace").splitlines():
        if RESULT_PREFIX not in line:
            continue
        item = json.loads(line.split(RESULT_PREFIX, 1)[1])
        slug = item.get("base_slug")
        if slug not in selected or slug in completed:
            raise SystemExit("Unexpected result from LocalWP.")
        completed.add(slug)
        if item.get("error"):
            failures += 1
            print(f"{slug}: BLOCKED — {item['error']}")
            continue
        row = selected[slug]
        wp_status = item.get("wp_status", "draft")
        row.update(status="published" if wp_status == "publish" else "draft",
                   wp_post_id=str(item["id"]), wp_slug=item["slug"],
                   wp_status=wp_status, last_wp_seen_modified_gmt=item["modified_gmt"])
        if item["action"] in {"created", "updated", "unchanged-identical"}:
            row["last_wp_upload_modified_gmt"] = item["modified_gmt"]
        if item.get("cleanup"):
            print(f"{slug}: {item['cleanup']}")
        print(f"{slug}: {item['action']} — ID {item['id']}")
    success = len(completed) - failures
    if success:
        import csv
        for key in ("wp_post_id", "wp_slug", "wp_status", "last_wp_upload_modified_gmt", "last_wp_seen_modified_gmt"):
            if key not in fields:
                fields.append(key)
        with tempfile.NamedTemporaryFile(mode="w", encoding="utf-8", newline="", dir=roadmap_path.parent,
                                         delete=False) as tmp:
            writer = csv.DictWriter(tmp, fieldnames=fields)
            writer.writeheader()
            writer.writerows(rows)
        os.replace(tmp.name, roadmap_path)
    missing = len(slugs) - len(completed)
    print(f"Local upload: {success} successful; {failures} blocked; {missing} not processed.")
    if result.returncode or missing or failures:
        if result.stderr:
            print(result.stderr.decode("utf-8", errors="replace")[-2000:])
        raise SystemExit(1)
