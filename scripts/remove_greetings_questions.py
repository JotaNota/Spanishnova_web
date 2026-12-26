#!/usr/bin/env python3
"""Remove the six final questions from the existing Greetings lesson in LocalWP."""
import json
import subprocess

from spanishnova_upload.local import local_runtime, RESULT_PREFIX


def main():
    command, site_root, domain, port = local_runtime()
    payload = {"domain": domain, "port": port, "remove_greetings_questions": True,
               "backup_dir": str(site_root / "spanishnova-upload-backups")}
    result = subprocess.run(command, input=json.dumps(payload).encode("utf-8"),
                            stdout=subprocess.PIPE, stderr=subprocess.PIPE, cwd=site_root)
    items = [json.loads(line.split(RESULT_PREFIX, 1)[1])
             for line in result.stdout.decode("utf-8", errors="replace").splitlines()
             if RESULT_PREFIX in line]
    if len(items) != 1 or result.returncode or items[0].get("error"):
        detail = items[0].get("error") if len(items) == 1 else None
        raise SystemExit(detail or result.stderr.decode("utf-8", errors="replace")[-2000:]
                         or "Unable to verify the correction.")
    item = items[0]
    print(f"Greetings and introductions: {item['action']} — ID {item['id']}")


if __name__ == "__main__":
    main()
