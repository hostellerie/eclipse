#!/usr/bin/env python3
"""Report shipped CSS sizes and literal !important occurrences; no new budget."""
import argparse
import json
from pathlib import Path

PUBLIC_BASELINE = (
    "variables.css", "base.css", "layout.css", "components.css", "forms.css",
    "plugins.css", "responsive.css", "modern.css", "ui-fixes.css", "v3.css",
)
COMMON = set(PUBLIC_BASELINE) | {"footer-links.css", "header-density.css"}
CONDITIONAL = {
    "comments.css", "configuration.css", "custom-css-studio.css", "menu.css",
    "menu-refinements.css", "staticpages-editor.css", "story-editor.css",
    "story-editor-base.css", "studio.css", "footer-studio.css",
}

def category(path):
    if path in {"css/" + name for name in COMMON} or path == "forum/blocks.css":
        return "common"
    if path.startswith("css/admin/") or path in {"css/" + name for name in CONDITIONAL} or path.startswith("forum/"):
        return "conditional"
    return "other"

def collect(root):
    files = []
    for file in sorted(root.rglob("*.css")):
        if not file.is_file():
            continue
        rel = file.relative_to(root).as_posix()
        data = file.read_bytes()
        files.append({"path": rel, "bytes": len(data),
                      "important": data.count(b"!important"),
                      "category": category(rel)})
    if not files:
        raise ValueError("No CSS files found")
    def summarize(rows):
        return {"files": len(rows), "bytes": sum(row["bytes"] for row in rows),
                "important": sum(row["important"] for row in rows)}
    return {
        "method": "Case-sensitive literal !important occurrences, including comments; raw CSS file bytes.",
        "recursive": summarize(files),
        "historical_direct_css": summarize([f for f in files if f["path"].startswith("css/") and f["path"].count("/") == 1]),
        "historical_public_css": summarize([f for f in files if f["path"] in {"css/" + name for name in PUBLIC_BASELINE}]),
        "categories": {name: summarize([f for f in files if f["category"] == name])
                       for name in ("common", "conditional", "other")},
        "files": files,
    }

def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("theme", nargs="?", type=Path, default=Path("eclipse"))
    parser.add_argument("--json", type=Path)
    args = parser.parse_args()
    report = collect(args.theme)
    print("CSS inventory (raw source; not network transfers)")
    for row in report["files"]:
        print(f'{row["important"]:4d} {row["bytes"]:7d} {row["category"]:11s} {row["path"]}')
    for key in ("recursive", "historical_direct_css", "historical_public_css"):
        print(f"{key}: {json.dumps(report[key], sort_keys=True)}")
    for key, totals in report["categories"].items():
        print(f"{key}: {json.dumps(totals, sort_keys=True)}")
    if args.json:
        args.json.write_text(json.dumps(report, indent=2) + "\n", encoding="utf-8")

if __name__ == "__main__":
    main()
