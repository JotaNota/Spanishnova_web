#!/usr/bin/env python3
import argparse
import re

from spanishnova_render.markdown import TYPES, convert_file
from spanishnova_render.paths import GENERATED_MARKDOWN


def main():
    parser = argparse.ArgumentParser(description="Convert Markdown lessons to WordPress HTML fragments.")
    parser.add_argument("--type", choices=[*TYPES, "all"], default="all")
    scope = parser.add_mutually_exclusive_group(required=True)
    scope.add_argument("--slug", help="Convert a single Markdown lesson.")
    scope.add_argument("--all", action="store_true", help="Convert all Markdown lessons in the selected types.")
    parser.add_argument("--overwrite", action="store_true", help="Allow replacing existing HTML.")
    parser.add_argument("--dry-run", action="store_true", help="Validate and report without writing.")
    parser.add_argument("--from-json", action="store_true", help="Use the legacy JSON renderer.")
    args = parser.parse_args()

    if args.slug and not re.fullmatch(r"[a-z0-9]+(?:-[a-z0-9]+)*", args.slug):
        parser.error("Invalid slug.")
    if args.from_json:
        if args.type not in {"grammar", "vocabulary"} or not args.slug or args.dry_run or args.overwrite:
            parser.error("--from-json requires --type grammar or vocabulary and --slug, without --dry-run or --overwrite.")
        from spanishnova_render.renderer import render_content
        markdown_path, html_path = render_content(args.type, args.slug)
        print(f"Rendered Markdown: {markdown_path}")
        print(f"Rendered HTML: {html_path}")
        return

    types = TYPES if args.type == "all" else (args.type,)
    files = []
    for kind in types:
        directory = GENERATED_MARKDOWN / kind
        pattern = f"{args.slug}.md" if args.slug else "*.md"
        matches = sorted(p for p in directory.rglob(pattern) if p.name.lower() != "readme.md")
        if len({p.stem for p in matches}) != len(matches):
            parser.error(f"Duplicate Markdown slugs in {kind}.")
        files.extend((kind, path) for path in matches)
    if not files:
        parser.error("No matching Markdown files.")
    if args.slug and len(files) != 1:
        parser.error("Slug exists in multiple types; specify --type.")
    failures = 0
    for kind, path in files:
        try:
            target, status = convert_file(path, kind, args.overwrite, args.dry_run)
            print(f"{kind}/{path.stem}: {status} -> {target}")
        except (ValueError, OSError, SystemExit) as error:
            failures += 1
            print(f"{kind}/{path.stem}: ERROR: {error}")
    print(f"Processed: {len(files)}; errors: {failures}")
    if failures:
        raise SystemExit(1)


if __name__ == "__main__":
    main()
