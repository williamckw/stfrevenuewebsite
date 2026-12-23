"""Build the public GitHub Pages artifact from source and Pages CMS content."""

from pathlib import Path
import shutil
import subprocess
import sys

ROOT = Path(__file__).parent
DIST = ROOT / "dist"


def main():
    subprocess.run([sys.executable, str(ROOT / "build_pages.py")], check=True)
    subprocess.run([sys.executable, str(ROOT / "build_content.py")], check=True)
    if DIST.exists():
        shutil.rmtree(DIST)
    DIST.mkdir()
    for path in ROOT.glob("*.html"):
        shutil.copy2(path, DIST / path.name)
    for name in ("styles.css", "subpages.css", "site.js", "script.js", "subpages.js", "robots.txt", "sitemap.xml", ".nojekyll"):
        path = ROOT / name
        if path.exists():
            shutil.copy2(path, DIST / name)
    for name in ("assets", "news", "events"):
        path = ROOT / name
        if path.exists():
            shutil.copytree(path, DIST / name, ignore=shutil.ignore_patterns(".DS_Store", ".gitkeep"))
    print(f"Built {len(list(DIST.rglob('*.html')))} public pages in {DIST}")


if __name__ == "__main__":
    main()
