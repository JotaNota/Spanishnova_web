"""Read-only checks for the tracked editorial inventories, without WordPress."""
from __future__ import annotations

import argparse
import csv
from collections import Counter
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
CONTENT = Path("docs/content-system")
ROADMAPS = {
    # type: (filename prefix, key column, title column, slug column)
    "grammar": ("grammar", "pk_grammar", "public_title", "base_slug"),
    "vocabulary": ("vocabulary", "pk_vocabulary", "public_title", "base_slug"),
    "conversation": ("conversation", "pk_conversation", "public_title", "base_slug"),
    "reading": ("reading", "pk_reading", "public_title", "base_slug"),
    "practice": ("practice", "slug", "title", "slug"),
    "resource": ("resource", "slug", "title", "slug"),
}
CPT_TO_ROADMAP = {
    "grammar": "grammar",
    "vocabulary": "vocabulary",
    "conversation": "conversation",
    "conversations": "conversation",
    "podcast": "conversation",
    "reading": "reading",
    "readings": "reading",
    "practice": "practice",
    "resource": "resource",
    "resources": "resource",
}
LEVELS = {"A1", "A2", "B1", "B2", "C1", "C2"}
ROUTE_REQUIRED = {
    "pk_route_item", "source_pk", "Nivel", "Módulo", "Nombre del módulo",
    "Unidad", "Tipo", "Lección", "CPT", "Slug", "Estado",
}


def read_table(path, required, errors):
    """Return (physical line number, row) records; reject malformed or missing CSV."""
    rows = []
    try:
        with path.open(encoding="utf-8-sig", newline="") as handle:
            reader = csv.reader(handle, strict=True)
            header = next(reader, None)
            if not header:
                errors.append(f"{path}: missing header")
                return rows
            if any(not column for column in header) or len(set(header)) != len(header):
                errors.append(f"{path}: empty or duplicate header column")
                return rows
            missing = required - set(header)
            if missing:
                errors.append(f"{path}: missing required columns {', '.join(sorted(missing))}")
                return rows
            for values in reader:
                if not values:  # empty physical line
                    continue
                if len(values) != len(header):
                    errors.append(
                        f"{path}:{reader.line_num}: expected {len(header)} columns, got {len(values)}"
                    )
                    continue
                rows.append((reader.line_num, dict(zip(header, (v.strip() for v in values)))))
    except (OSError, UnicodeError, csv.Error) as exc:
        errors.append(f"{path}: cannot read CSV: {exc}")
    return rows


def check_roadmap(path, spec, errors, warnings):
    _, key, title, slug = spec
    required = {key, title, slug, "status"}
    if key != slug:
        required.add("cpt")
    records = read_table(path, required, errors)
    index = {}
    slug_counts = Counter()
    for line, row in records:
        empty = sorted(column for column in required if not row[column])
        if empty:
            errors.append(f"{path}:{line}: empty required fields {', '.join(empty)}")
            continue
        pk = row[key]
        if pk in index:
            errors.append(f"{path}:{line}: duplicate identity {key}={pk}")
        else:
            index[pk] = row
        slug_counts[row[slug]] += 1
        if "cpt" in row and CPT_TO_ROADMAP.get(row["cpt"].lower()) != spec[0]:
            errors.append(f"{path}:{line}: CPT {row['cpt']} does not belong in this roadmap")
    # Existing base_slug duplicates are reported; IDs must still be unique.
    # The importer rejects ambiguous selections when they lack a unique identity.
    if slug != key:
        for value, count in sorted(slug_counts.items()):
            if count > 1:
                warnings.append(f"{path}: duplicate {slug}={value!r} ({count} rows)")
    return index


def check_route(path, indexes, errors, warnings):
    rows = read_table(path, ROUTE_REQUIRED, errors)
    ids = set()
    current_unit = {}
    declared_modules = {}
    unlinked = 0
    lessons = 0
    for line, row in rows:
        prefix = f"{path}:{line}"
        identity = row["pk_route_item"]
        if not identity or identity in ids:
            errors.append(f"{prefix}: missing or duplicate pk_route_item={identity!r}")
        ids.add(identity)
        level = row["Nivel"].split(maxsplit=1)[0] if row["Nivel"] else ""
        module = row["Módulo"]
        label = row["Nombre del módulo"]
        if level not in LEVELS or not module.isascii() or not module.isdigit() or int(module) < 1 or not label:
            errors.append(f"{prefix}: invalid level/module")
            continue
        group = (level, int(module))
        if group in declared_modules and declared_modules[group] != label:
            errors.append(f"{prefix}: conflicting module names for {group}")
        declared_modules[group] = label
        kind = row["Tipo"]
        if kind == "Unidad":
            if not row["Unidad"]:
                errors.append(f"{prefix}: unit row has no name")
            else:
                current_unit[group] = row["Unidad"]
            continue
        if kind != "Lección":
            errors.append(f"{prefix}: unknown route row type {kind!r}")
            continue
        lessons += 1
        if not row["Lección"] or not (row["Unidad"] or current_unit.get(group)):
            errors.append(f"{prefix}: lesson without title or unit")
        roadmap_type = CPT_TO_ROADMAP.get(row["CPT"].lower())
        if roadmap_type is None:
            errors.append(f"{prefix}: unknown lesson CPT {row['CPT']!r}")
            continue
        pk = row["source_pk"]
        if not pk:
            unlinked += 1  # future lessons intentionally lack source links
            continue
        source = indexes[roadmap_type].get(pk)
        if source is None:
            errors.append(f"{prefix}: source_pk={pk!r} is absent from {roadmap_type} roadmap")
            continue
        aliases = {source.get("base_slug"), source.get("slug"), source.get("wp_slug")}
        if row["Slug"] and row["Slug"] not in aliases:
            errors.append(f"{prefix}: Slug={row['Slug']!r} does not match source_pk={pk!r}")
    if unlinked:
        warnings.append(f"{path}: {unlinked} of {lessons} lessons have no source_pk (pending links)")


def validate(root):
    errors, warnings = [], []
    content = Path(root) / CONTENT
    indexes = {}
    for kind, spec in ROADMAPS.items():
        path = content / "roadmaps" / f"{spec[0]}-roadmap.csv"
        indexes[kind] = check_roadmap(path, spec, errors, warnings)
    check_route(content / "route-plan" / "route-inventory.csv", indexes, errors, warnings)
    return errors, warnings


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--root", type=Path, default=ROOT)
    args = parser.parse_args()
    errors, warnings = validate(args.root)
    for warning in warnings:
        print(f"WARNING: {warning}")
    for error in errors:
        print(f"ERROR: {error}")
    print(f"CSV checks: {len(errors)} errors, {len(warnings)} warnings.")
    return bool(errors)


if __name__ == "__main__":
    raise SystemExit(main())
