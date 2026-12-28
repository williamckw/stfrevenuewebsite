"""Build the public GitHub Pages preview from source editorial content."""

from pathlib import Path
import shutil
import subprocess
import sys

ROOT = Path(__file__).parent
DIST = ROOT / "dist"
PUBLIC_PAGES = {
    "index.html", "about.html", "mm2h.html", "pvip.html",
    "updates.html", "news.html", "events.html", "why-malaysia.html",
    "faq.html", "contact.html",
    "services.html", "compare-mm2h-pvip.html", "investment.html",
    "business-expansion.html", "relocation.html", "ecosystem.html",
    "buying-a-car.html",
}


def main():
    subprocess.run([sys.executable, str(ROOT / "build_pages.py")], check=True)
    subprocess.run([sys.executable, str(ROOT / "build_service_pages.py")], check=True)
    subprocess.run([sys.executable, str(ROOT / "build_content.py")], check=True)
    subprocess.run([sys.executable, str(ROOT / "social_previews.py")], check=True)
    # Editorial pages are generated last, so reserve image space after that build.
    from seo_site import add_image_dimensions, add_external_link_targets
    add_image_dimensions()
    add_external_link_targets()
    if DIST.exists():
        shutil.rmtree(DIST)
    DIST.mkdir()
    for name in PUBLIC_PAGES:
        shutil.copy2(ROOT / name, DIST / name)
    for name in ("styles.css", "subpages.css", "language.css", "site.js", "script.js", "subpages.js", "faq-search.js", "robots.txt", "sitemap.xml", ".nojekyll"):
        path = ROOT / name
        if path.exists():
            shutil.copy2(path, DIST / name)
    for name in ("assets", "news", "events"):
        path = ROOT / name
        if path.exists():
            shutil.copytree(path, DIST / name, ignore=shutil.ignore_patterns(".DS_Store", ".gitkeep"))
    if (ROOT / "translations.json").exists():
        subprocess.run([sys.executable, str(ROOT / "localize_site.py")], check=True)
    print(f"Built {len(list(DIST.rglob('*.html')))} public pages in {DIST}")


if __name__ == "__main__":
    main()
