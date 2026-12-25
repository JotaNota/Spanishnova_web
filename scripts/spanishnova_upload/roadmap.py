import csv

from .config import ROADMAPS


DEFAULT_ROADMAP = ROADMAPS["grammar"]
BLOCKED_UPLOAD_STATUSES = {"draft", "published", "not-created"}


def _slug(row):
    return str(row.get("base_slug") or "").strip()


def row_pk(row):
    """Return the immutable, type-specific PK when present."""
    for name in ("pk_grammar", "pk_vocabulary", "pk_conversation", "pk_reading", "pk_practice", "pk_resource"):
        value = str(row.get(name) or "").strip()
        if value:
            return name, value
    return None


def assert_unique_slugs(rows):
    seen, duplicates = set(), set()
    for row in rows:
        slug = _slug(row)
        if slug and slug in seen:
            duplicates.add(slug)
        if slug:
            seen.add(slug)
    if duplicates:
        raise SystemExit("Ambiguous roadmap base_slug(s): " + ", ".join(sorted(duplicates)))


def select_roadmap_row(rows, slug, *, expected_row=None, missing_ok=False):
    slug = str(slug or "").strip()
    matches = [row for row in rows if slug and _slug(row) == slug]
    if len(matches) > 1:
        raise SystemExit(f"Ambiguous roadmap base_slug: {slug}; resolve duplicate rows before uploading.")
    if not matches:
        if missing_ok:
            return None
        raise SystemExit(f"Slug not found in roadmap: {slug}")
    row = matches[0]
    pk = row_pk(row)
    if expected_row is not None:
        expected_pk = row_pk(expected_row)
        if expected_pk != pk or _slug(expected_row) != slug:
            raise SystemExit(f"Roadmap row identity changed: {slug}")
    if pk:
        name, value = pk
        if sum(str(candidate.get(name) or "").strip() == value for candidate in rows) != 1:
            raise SystemExit(f"Ambiguous roadmap primary key: {name}={value}")
    return row


def load_roadmap(roadmap_path=None):
    _, rows = read_roadmap_rows(roadmap_path)
    assert_unique_slugs(rows)
    return {_slug(row): row for row in rows if _slug(row)}


def read_roadmap_rows(roadmap_path=None):
    roadmap = roadmap_path or DEFAULT_ROADMAP
    with roadmap.open(encoding="utf-8-sig", newline="") as f:
        reader = csv.DictReader(f)
        return reader.fieldnames, list(reader)


def write_roadmap_rows(fieldnames, rows, roadmap_path=None):
    roadmap = roadmap_path or DEFAULT_ROADMAP
    with roadmap.open("w", encoding="utf-8", newline="") as f:
        writer = csv.DictWriter(f, fieldnames=fieldnames)
        writer.writeheader()
        writer.writerows(rows)


def find_row_by_slug(slug, roadmap_path=None, *, expected_row=None, missing_ok=False):
    _, rows = read_roadmap_rows(roadmap_path)
    return select_roadmap_row(rows, slug, expected_row=expected_row, missing_ok=missing_ok)


def ensure_can_upload(row):
    status = row.get("status", "").strip()
    slug = _slug(row)
    if status != "planned":
        raise SystemExit(f"Cannot upload {slug}: status is {status}. Only planned posts can be uploaded.")


def update_roadmap_status(slug, new_status, roadmap_path=None, *, expected_row=None):
    fieldnames, rows = read_roadmap_rows(roadmap_path)
    if not fieldnames or "status" not in fieldnames:
        raise SystemExit("Missing status column in roadmap")
    row = select_roadmap_row(rows, slug, expected_row=expected_row)
    row["status"] = new_status
    write_roadmap_rows(fieldnames, rows, roadmap_path)
