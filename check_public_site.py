"""Check the built public site before a search-visible deployment."""

from html.parser import HTMLParser
import json
from pathlib import Path
from urllib.parse import unquote, urlsplit
from xml.etree import ElementTree

from seo_site import BASE

ROOT = Path(__file__).parent / "dist"


class Page(HTMLParser):
    def __init__(self):
        super().__init__()
        self.lang = ""
        self.h1 = 0
        self.title = ""
        self.in_title = False
        self.in_schema = False
        self.schema = []
        self.canonical = []
        self.description = []
        self.links = []
        self.images = []
        self.meta = {}
        self.alternates = {}

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == "html":
            self.lang = attrs.get("lang", "")
        elif tag == "h1":
            self.h1 += 1
        elif tag == "title":
            self.in_title = True
        elif tag == "script" and attrs.get("type") == "application/ld+json":
            self.in_schema = True
        elif tag == "link" and attrs.get("rel") == "canonical":
            self.canonical.append(attrs.get("href", ""))
        elif tag == "link" and attrs.get("rel") == "alternate" and attrs.get("hreflang"):
            self.alternates[attrs["hreflang"]] = attrs.get("href", "")
        elif tag == "meta" and attrs.get("name") == "description":
            self.description.append(attrs.get("content", ""))
            self.meta["description"] = attrs.get("content", "")
        elif tag == "meta":
            key = attrs.get("property") or attrs.get("name")
            if key:
                self.meta[key] = attrs.get("content", "")
        elif tag == "a":
            self.links.append(attrs)
        elif tag == "img":
            self.images.append(attrs)

    def handle_endtag(self, tag):
        if tag == "title":
            self.in_title = False
        elif tag == "script":
            self.in_schema = False

    def handle_data(self, data):
        if self.in_title:
            self.title += data
        if self.in_schema:
            self.schema.append(data)


def main():
    errors = []
    pages = list(ROOT.rglob("*.html"))
    canonical_urls = set()
    if not pages:
        errors.append("No public HTML pages were built")
    originals = [path for path in pages if path.relative_to(ROOT).parts[0] not in {"ms", "zh"}]
    if len(pages) != len(originals) * 3:
        errors.append("Expected matching English, Malay and Chinese editions of every page")
    for original in originals:
        for folder in ("ms", "zh"):
            if not (ROOT / folder / original.relative_to(ROOT)).exists():
                errors.append(f"Missing {folder} edition of {original.relative_to(ROOT)}")
    for path in pages:
        page = Page()
        page.feed(path.read_text())
        relative = path.relative_to(ROOT)
        prefix = str(relative)
        if not page.lang:
            errors.append(f"{prefix}: missing page language")
        expected_lang = {"ms": "ms", "zh": "zh-Hans"}.get(relative.parts[0], "en")
        if page.lang != expected_lang:
            errors.append(f"{prefix}: unexpected page language {page.lang}")
        if set(page.alternates) != {"en", "ms", "zh-Hans", "x-default"}:
            errors.append(f"{prefix}: incomplete language alternates")
        if page.h1 != 1:
            errors.append(f"{prefix}: expected one H1, found {page.h1}")
        if not page.title.strip() or len(page.description) != 1 or not page.description[0].strip():
            errors.append(f"{prefix}: missing title or description")
        if "STF Revenue" not in page.title:
            errors.append(f"{prefix}: title should identify STF Revenue")
        for key in ("og:title", "og:description", "og:image", "og:image:alt",
                    "og:image:width", "og:image:height", "twitter:card", "twitter:image"):
            if not page.meta.get(key):
                errors.append(f"{prefix}: missing {key}")
        preview = page.meta.get("og:image", "")
        if preview and preview.startswith(BASE + "assets/social/"):
            card = ROOT / "assets" / "social" / Path(urlsplit(preview).path).name
            if not card.exists() or not card.read_bytes().startswith(b"\xff\xd8"):
                errors.append(f"{prefix}: branded preview image is missing or invalid")
            elif card.stat().st_size > 225_000:
                errors.append(f"{prefix}: branded preview image is too large")
        else:
            errors.append(f"{prefix}: missing page-specific branded preview image")
        if len(page.canonical) != 1 or not page.canonical[0].startswith(BASE):
            errors.append(f"{prefix}: canonical URL does not use the published address")
        else:
            canonical_urls.add(page.canonical[0])
        for schema in page.schema:
            try:
                json.loads(schema)
            except json.JSONDecodeError:
                errors.append(f"{prefix}: invalid structured data")
        for image in page.images:
            if not image.get("width") or not image.get("height"):
                errors.append(f"{prefix}: image lacks dimensions: {image.get('src')}")
        for link in page.links:
            url = link.get("href", "")
            address = urlsplit(url)
            if address.scheme in ("http", "https") and address.netloc.lower() != urlsplit(BASE).netloc.lower():
                rel = link.get("rel", "").split()
                if link.get("target") != "_blank" or "noopener" not in rel or "noreferrer" not in rel:
                    errors.append(f"{prefix}: external link must open safely in a new tab: {url}")
        for url in [link.get("href", "") for link in page.links] + [image.get("src", "") for image in page.images]:
            parts = urlsplit(url)
            if not parts.path or parts.scheme or parts.netloc or parts.path.startswith("/"):
                continue
            target = (path.parent / unquote(parts.path)).resolve()
            if not target.is_relative_to(ROOT) or not target.exists():
                errors.append(f"{prefix}: broken local reference: {url}")

    sitemap = ElementTree.parse(ROOT / "sitemap.xml")
    listed = [node.text for node in sitemap.iter() if node.tag.endswith("}loc")]
    if set(listed) != canonical_urls or len(listed) != len(set(listed)):
        errors.append("Sitemap entries do not match the canonical public pages")
    if f"Sitemap: {BASE}sitemap.xml" not in (ROOT / "robots.txt").read_text():
        errors.append("robots.txt points to a different sitemap")
    if errors:
        raise SystemExit("\n".join(errors))
    print(f"Checked {len(pages)} pages, {len(canonical_urls)} canonical URLs, local links, images and structured data")


if __name__ == "__main__":
    main()
