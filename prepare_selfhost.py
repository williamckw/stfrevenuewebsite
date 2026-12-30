"""Create a self-hosted PHP deployment bundle with a private admin directory."""

from pathlib import Path
import os
import shutil
import subprocess
import sys

ROOT = Path(__file__).parent
BUNDLE = Path(os.environ.get("STF_BUNDLE_OUTPUT", ROOT / "selfhost_bundle")).resolve()


def main():
    if (BUNDLE / "private" / "content.sqlite").exists():
        raise SystemExit("Refusing to replace an initialized private database. Move or back it up first.")
    # Preserve archive templates before the static preview builder inserts entries.
    subprocess.run([sys.executable, str(ROOT / "build_pages.py")], check=True)
    templates = {name: (ROOT / f"{name}.html").read_text() for name in ("news", "events", "updates")}
    sitemap = (ROOT / "sitemap.xml").read_bytes()
    subprocess.run([sys.executable, str(ROOT / "publish_site.py")], check=True)
    if BUNDLE.exists():
        shutil.rmtree(BUNDLE)
    public = BUNDLE / "public"
    private = BUNDLE / "private"
    shutil.copytree(ROOT / "dist", public)
    (public / "post-admin").mkdir()
    (public / "admin").mkdir()
    shutil.copy2(ROOT / "selfhost" / "index.php", public / "post-admin" / "index.php")
    shutil.copy2(ROOT / "selfhost" / "editor.js", public / "post-admin" / "editor.js")
    shutil.copy2(ROOT / "selfhost" / "admin-i18n.js", public / "post-admin" / "admin-i18n.js")
    shutil.copy2(ROOT / "selfhost" / "editor.css", public / "post-admin" / "editor.css")
    shutil.copy2(ROOT / "selfhost" / "index.php", public / "admin" / "index.php")
    (private / "templates").mkdir(parents=True)
    private.chmod(0o700)
    (private / "templates").chmod(0o700)
    for name, source in templates.items():
        (private / "templates" / f"{name}.html").write_text(source)
    (private / "templates" / "sitemap.xml").write_bytes(sitemap)
    shutil.copy2(ROOT / "selfhost" / "app.php", private / "app.php")
    shutil.copy2(ROOT / "selfhost" / "mailer.php", private / "mailer.php")
    shutil.copy2(ROOT / "selfhost" / "setup.php", private / "setup.php")
    shutil.copytree(ROOT / "content", private / "import")
    (private / "import").chmod(0o700)
    (private / "sessions").mkdir()
    (private / "sessions").chmod(0o700)
    (private / "sessions" / ".gitkeep").write_text("")
    (private / "uploads").mkdir()
    (private / "uploads").chmod(0o700)
    (BUNDLE / "README.txt").write_text(
        "Set public/ as the web document root. Keep private/ outside the web root.\n"
        "Run: php private/setup.php\n"
        "Serve only over HTTPS. See INTERNAL_ADMIN.md in the source repository.\n"
    )
    print(f"Prepared self-hosted site at {BUNDLE}")


if __name__ == "__main__":
    main()
