"""Render editorial JSON entries into the static STF Revenue site."""

from datetime import date
from html import escape
import json
from pathlib import Path
import re
from urllib.parse import urlparse
from xml.etree import ElementTree as ET

from seo_site import BASE, GOOGLE_ADS_ID, GOOGLE_TAG_ID, GTM_ID

ROOT = Path(__file__).parent
PROJECT_PREFIX = "/stfrevenuewebsite/"


def h(value):
    return escape(str(value or ""), quote=True)


def safe_url(value):
    value = str(value or "").strip()
    parsed = urlparse(value)
    if parsed.scheme in {"https", "http"} and parsed.netloc:
        return value
    return ""


def local_image(value, depth=0):
    value = str(value or "").strip()
    if value.startswith(PROJECT_PREFIX):
        value = value[len(PROJECT_PREFIX):]
    elif value.startswith("/"):
        value = value[1:]
    if not value.startswith("assets/") or ".." in Path(value).parts or "?" in value or "#" in value:
        value = "assets/office.webp"
    return "../" * depth + value


def pretty_day(value):
    return date.fromisoformat(str(value)[:10]).strftime("%d %B %Y").lstrip("0")


def inline(text):
    text = h(text)
    text = re.sub(r"\[([^\]]+)\]\((https?://[^\s)]+)\)",
                  lambda m: f'<a href="{m.group(2)}" rel="noopener noreferrer">{m.group(1)}</a>', text)
    text = re.sub(r"\*\*([^*]+)\*\*", r"<strong>\1</strong>", text)
    text = re.sub(r"\*([^*]+)\*", r"<em>\1</em>", text)
    return text


def markdown(text):
    """Small escaped Markdown subset used by the editor: paragraphs, headings, lists and links."""
    blocks, lines, list_items = [], [], []
    def flush_paragraph():
        if lines:
            blocks.append("<p>" + " ".join(inline(line) for line in lines) + "</p>")
            lines.clear()
    def flush_list():
        if list_items:
            blocks.append("<ul>" + "".join(f"<li>{inline(item)}</li>" for item in list_items) + "</ul>")
            list_items.clear()
    for raw in str(text or "").splitlines():
        line = raw.strip()
        if not line:
            flush_paragraph(); flush_list()
        elif line.startswith(("- ", "* ")):
            flush_paragraph(); list_items.append(line[2:])
        elif line.startswith("## ") or line.startswith("### "):
            flush_paragraph(); flush_list()
            level = 3 if line.startswith("### ") else 2
            blocks.append(f"<h{level}>{inline(line[level+1:])}</h{level}>")
        else:
            flush_list(); lines.append(line)
    flush_paragraph(); flush_list()
    return "\n".join(blocks)


def entries(kind):
    items = []
    for path in sorted((ROOT / "content" / kind).glob("*.json")):
        data = json.loads(path.read_text())
        if data.get("draft", True):
            continue
        required = ["title", "summary", "published_at", "body"]
        missing = [field for field in required if not data.get(field)]
        if missing:
            raise ValueError(f"{path}: published entry missing {', '.join(missing)}")
        date.fromisoformat(data["published_at"][:10])
        if kind == "events" and data.get("start_date"):
            date.fromisoformat(data["start_date"][:10])
        data["kind"] = kind
        data["slug"] = path.stem
        data["url"] = f"{kind}/{path.stem}.html"
        items.append(data)
    return sorted(items, key=lambda item: item["published_at"], reverse=True)


def card(item, depth=0):
    prefix = "../" * depth
    label = "EVENT" if item["kind"] == "events" else h(item.get("category") or "NEWS")
    action = "View event" if item["kind"] == "events" else "Read story"
    return (f'<a class="archive-card cms-card" data-content-type="{item["kind"]}" data-date="{h(item["published_at"])}" href="{prefix}{h(item["url"])}">'
            f'<img src="{h(local_image(item.get("cover"), depth))}" alt="{h(item.get("cover_alt"))}" loading="lazy">'
            f'<div><span>{label}</span><h3>{h(item["title"])}</h3>'
            f'<p>{h(item["summary"])}</p><small>{pretty_day(item["published_at"])}</small><b>{action} ↗</b></div></a>')


def metadata(item):
    title = f'{item["title"]} | STF Revenue'
    description = item["summary"]
    url = BASE + item["url"]
    image = BASE + local_image(item.get("cover"))
    is_event = item["kind"] == "events" and bool(item.get("start_date"))
    schema = {"@context": "https://schema.org", "@type": "Event" if is_event else "Article",
              "name" if is_event else "headline": item["title"],
              "description": description, "url": url, "image": image}
    if not is_event:
        schema.update(datePublished=item["published_at"], publisher={"@type": "Organization", "name": "STF Revenue"})
    else:
        schema.update(startDate=item["start_date"])
        if item.get("end_date"):
            schema["endDate"] = item["end_date"]
        if item.get("venue") or item.get("city"):
            schema["location"] = {"@type": "Place", "name": item.get("venue") or item.get("city"),
                                  "address": item.get("city", "")}
        end = item.get("end_date") or item["start_date"]
        if date.fromisoformat(end[:10]) >= date.today():
            schema["eventStatus"] = "https://schema.org/EventScheduled"
    data = json.dumps(schema, ensure_ascii=False).replace("<", "\\u003c")
    return f'''<title>{h(title)}</title><meta name="description" content="{h(description)}">
<meta name="robots" content="index,follow,max-image-preview:large"><link rel="canonical" href="{h(url)}">
<link rel="icon" type="image/webp" href="assets/favicon-32.webp" sizes="32x32">
<meta property="og:type" content="article"><meta property="og:site_name" content="STF Revenue">
<meta property="og:title" content="{h(title)}"><meta property="og:description" content="{h(description)}">
<meta property="og:url" content="{h(url)}"><meta property="og:image" content="{h(image)}">
<meta name="twitter:card" content="summary_large_image"><script type="application/ld+json">{data}</script>'''


def detail(item, related):
    kind = item["kind"]
    template = (ROOT / ("news.html" if kind == "news" else "events.html")).read_text()
    start = template.index("<!-- SEO_START -->") + len("<!-- SEO_START -->")
    end = template.index("<!-- SEO_END -->", start)
    template = template[:start] + "\n" + metadata(item) + "\n" + template[end:]
    # All site assets and navigation links need one level of relative depth.
    template = re.sub(r'(href|src)="(?!https?:|mailto:|tel:|#|/)([^\"]+)"',
                      lambda m: f'{m.group(1)}="../{m.group(2)}"', template)
    template = template.replace('data-page="news"', 'data-page="updates"').replace('data-page="events"', 'data-page="updates"')
    hero_start = template.index('<main id="main">')
    hero_end = template.index('</main>', hero_start) + len('</main>')
    category = "Events" if kind == "events" else (item.get("category") or "News")
    layout = item.get("cover_layout", "wide")
    if layout not in {"poster", "square", "wide"}:
        layout = "wide"
    facts = [pretty_day(item["published_at"])]
    if kind == "events" and item.get("start_date"):
        dates = pretty_day(item["start_date"])
        if item.get("end_date") and item["end_date"] != item["start_date"]:
            dates += " – " + pretty_day(item["end_date"])
        facts = [dates] + [str(item[key]) for key in ("time", "venue", "city") if item.get(key)]
    elif kind == "events":
        facts = ["Published " + pretty_day(item["published_at"])]
    facts_html = "".join(f'<span>{h(fact)}</span>' for fact in facts)
    detail_rows = []
    if kind == "events":
        if item.get("start_date"):
            dates = pretty_day(item["start_date"])
            if item.get("end_date") and item["end_date"] != item["start_date"]:
                dates += " – " + pretty_day(item["end_date"])
            detail_rows.append(("Date", dates))
        detail_rows.extend((label, str(item[key])) for key, label in (("time", "Time"), ("venue", "Venue"), ("city", "Location")) if item.get(key))
    else:
        detail_rows.append(("Published", pretty_day(item["published_at"])))
    details_html = "".join(f'<div><dt>{h(label)}</dt><dd>{h(value)}</dd></div>' for label, value in detail_rows)
    feature_side = (f'<aside class="post-feature-details"><p class="post-kicker">{("EVENT DETAILS" if kind == "events" else "STORY DETAILS")}</p>'
                    f'<h2>{("At a glance" if kind == "events" else "From STF Revenue")}</h2><dl>{details_html}</dl>'
                    '<a href="../contact.html">Speak with our team <span aria-hidden="true">↗</span></a></aside>') if layout == "poster" else ""
    source = safe_url(item.get("source_url"))
    registration = safe_url(item.get("registration_url"))
    actions = ''
    if registration:
        actions += f'<a class="btn solid" href="{h(registration)}" rel="noopener noreferrer">Event registration ↗</a>'
    if source:
        actions += f'<a class="post-source" href="{h(source)}" rel="noopener noreferrer">View original announcement ↗</a>'
    gallery = ''
    for photo in item.get('gallery', []):
        caption = f'<figcaption>{h(photo.get("caption"))}</figcaption>' if photo.get('caption') else ''
        gallery += f'<figure><img src="{h(local_image(photo.get("path"), 1))}" alt="{h(photo.get("alt"))}" loading="lazy">{caption}</figure>'
    if gallery:
        gallery = f'<div class="post-gallery">{gallery}</div>'
    cover_url = h(local_image(item.get("cover"), 1))
    cover_image = f'<img src="{cover_url}" alt="{h(item.get("cover_alt"))}" decoding="async">'
    if layout == "poster":
        cover_image = (f'<a href="{cover_url}" target="_blank" rel="noopener noreferrer" aria-label="Open full poster image">{cover_image}</a>'
                       f'<figcaption>Poster shown in full · <a href="{cover_url}" target="_blank" rel="noopener noreferrer">Open full-size image ↗</a></figcaption>')
    related_html = ''.join(card(other, 1) for other in related[:2])
    content = f'''<main id="main" class="post-main"><section class="post-hero"><div class="post-hero-wrap">
<a class="post-back" href="../updates.html?type={kind}">← News &amp; Events</a><div class="post-header-meta"><p class="post-kicker">{h(category.upper())}</p><span>Published {pretty_day(item["published_at"])}</span></div>
<h1>{h(item["title"])}</h1><p class="post-deck">{h(item["summary"])}</p>{('<div class="post-facts">' + facts_html + '</div>') if kind == "events" and layout != "poster" else ''}</div></section>
<div class="post-feature post-feature--{layout}"><figure class="post-cover">{cover_image}</figure>{feature_side}</div>
<div class="post-reading"><div class="post-reading-label"><span>{'EVENT OVERVIEW' if kind == 'events' else 'THE STORY'}</span><span>STF REVENUE</span></div>
<article class="post-content">{markdown(item["body"])}{gallery}<div class="post-actions">{actions}</div></article></div>
<section class="inner-section tinted post-related"><div class="inner-wrap"><p class="eyebrow red">KEEP EXPLORING <span></span></p><h2>More from STF Revenue</h2>
<div class="archive-grid">{related_html}</div><a class="inner-link" href="../updates.html">All news &amp; events <span>→</span></a></div></section></main>'''
    return template[:hero_start] + content + template[hero_end:]


def build():
    news, events = entries("news"), entries("events")
    for name, items in (("news", news), ("events", events)):
        page = ROOT / f"{name}.html"
        source = page.read_text()
        page.write_text(source.replace(f"<!-- CMS_{name.upper()} -->", ''.join(card(item) for item in items)))
        folder = ROOT / name
        folder.mkdir(exist_ok=True)
        for stale in folder.glob("*.html"):
            stale.unlink()
        for item in items:
            (folder / f'{item["slug"]}.html').write_text(detail(item, [other for other in items if other != item]))
    latest = sorted(news + events, key=lambda item: item["published_at"], reverse=True)
    page = ROOT / "updates.html"
    page.write_text(page.read_text().replace("<!-- CMS_ALL_POSTS -->", ''.join(card(item) for item in latest)))
    tree = ET.parse(ROOT / "sitemap.xml")
    ns = "http://www.sitemaps.org/schemas/sitemap/0.9"
    for item in latest:
        ET.SubElement(ET.SubElement(tree.getroot(), f'{{{ns}}}url'), f'{{{ns}}}loc').text = BASE + item["url"]
    tree.write(ROOT / "sitemap.xml", encoding="utf-8", xml_declaration=True)


if __name__ == "__main__":
    build()
