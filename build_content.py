"""Render editorial JSON entries into the static STF Revenue site."""

from datetime import date, datetime, timezone, timedelta
from html import escape, unescape
import json
from pathlib import Path
import re
from urllib.parse import urlparse, urlsplit, urlunsplit, parse_qsl, urlencode
from xml.etree import ElementTree as ET

from seo_site import BASE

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


def link_attrs(value):
    host = urlparse(unescape(value)).netloc.lower()
    return ' target="_blank" rel="noopener noreferrer"' if host and host != urlparse(BASE).netloc.lower() else ""


def category_label(item):
    categories = item.get("categories")
    if not isinstance(categories, list):
        categories = [item.get("category", "")]
    names = [str(name).strip() for name in categories if str(name).strip()]
    return " · ".join(names[:3]) or "NEWS"


def button_icon(name):
    paths = {
        "whatsapp": '<path d="M20.5 11.8a8.5 8.5 0 0 1-12.4 7.5L3 20.7l1.4-5A8.5 8.5 0 1 1 20.5 11.8Z"/><path d="M8.4 8.2c.2-.4.4-.5.7-.5h.5l.7 1.8-.5.8c.5 1 1.3 1.8 2.3 2.3l.8-.5 1.8.7v.6c0 .3-.1.5-.5.7-1 .5-2.8-.1-4.3-1.6-1.5-1.5-2.1-3.3-1.5-4.3Z"/>',
        "instagram": '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".7" fill="currentColor" stroke="none"/>',
        "facebook": '<path d="M14.5 21v-8h2.7l.4-3h-3.1V8.1c0-.9.3-1.5 1.6-1.5H18V3.9c-.4-.1-1.6-.2-2.8-.2-2.8 0-4.7 1.7-4.7 4.8V10H8v3h2.5v8"/>',
        "calendar": '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18M8 14h3M8 17h3"/>',
        "link": '<path d="M10 13a5 5 0 0 0 7 .2l2-2a5 5 0 0 0-7.1-7.1l-1.1 1.1M14 11a5 5 0 0 0-7-.2l-2 2a5 5 0 0 0 7.1 7.1l1.1-1.1"/>',
        "email": '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/>',
    }
    return (f'<svg class="post-button-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{paths[name]}</svg>') if name in paths else ""


def button_expiry(value):
    try:
        return datetime.strptime(value, "%Y-%m-%dT%H:%M").replace(tzinfo=timezone(timedelta(hours=8))) if value else None
    except (TypeError, ValueError):
        return None


def button_url(block, title):
    url = safe_url(block.get("url"))
    if not url or block.get("icon") != "whatsapp":
        return url
    parts = urlsplit(url)
    if (parts.hostname or "").lower() not in {"wa.me", "api.whatsapp.com"}:
        return url
    query = dict(parse_qsl(parts.query))
    query["text"] = str(block.get("message") or "").strip() or title
    return urlunsplit((parts.scheme, parts.netloc, parts.path, urlencode(query), parts.fragment))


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
                  lambda m: f'<a href="{m.group(2)}"{link_attrs(m.group(2))}>{m.group(1)}</a>', text)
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


def image_button(path, alt, depth=1, priority=False):
    src = h(local_image(path, depth))
    label = h(alt or "Enlarge image")
    loading = 'fetchpriority="high"' if priority else 'loading="lazy"'
    return (f'<button class="post-image-trigger" type="button" data-lightbox-src="{src}" '
            f'data-lightbox-alt="{label}" aria-label="Enlarge image: {label}">'
            f'<img src="{src}" alt="{label}" {loading} decoding="async"></button>')


def render_blocks(item):
    blocks = item.get("blocks")
    if not isinstance(blocks, list):
        blocks = [{"type": "text", "text": item.get("body", "")}]
        if item.get("gallery"):
            blocks.append({"type": "gallery", "images": item["gallery"], "columns": 2})
    result = []
    for block in blocks:
        if not isinstance(block, dict):
            continue
        kind = block.get("type")
        if kind == "text" and block.get("text", "").strip():
            result.append(f'<div class="post-block post-block--text">{markdown(block["text"])}</div>')
        elif kind == "image" and block.get("path"):
            size = block.get("size") if block.get("size") in {"small", "medium", "full"} else "full"
            align = block.get("align") if block.get("align") in {"left", "center", "right"} else "center"
            caption = f'<figcaption>{h(block["caption"])}</figcaption>' if block.get("caption") else ""
            result.append(f'<figure class="post-block post-block--image post-block--{size} post-block--{align}">'
                          f'{image_button(block["path"], block.get("alt"))}{caption}</figure>')
        elif kind == "gallery":
            columns = 3 if str(block.get("columns")) == "3" else 2
            figures = []
            for photo in block.get("images", [])[:20]:
                if not photo.get("path"):
                    continue
                caption = f'<figcaption>{h(photo["caption"])}</figcaption>' if photo.get("caption") else ""
                figures.append(f'<figure>{image_button(photo["path"], photo.get("alt"))}{caption}</figure>')
            if figures:
                result.append(f'<div class="post-block post-gallery post-gallery--{columns}">{"".join(figures)}</div>')
        elif kind == "details":
            rows = []
            for row in block.get("rows", [])[:12]:
                if row.get("label") and row.get("value"):
                    rows.append(f'<div><dt>{h(row["label"])}</dt><dd>{h(row["value"])}</dd></div>')
            if rows:
                title = h(block.get("title") or "Details")
                result.append(f'<section class="post-block post-custom-details"><h2>{title}</h2><dl>{"".join(rows)}</dl></section>')
        elif kind == "button":
            url = button_url(block, item.get("title", ""))
            if url and block.get("label"):
                style = "outline" if block.get("style") == "outline" else "solid"
                content = button_icon(block.get("icon")) + f'<span>{h(block["label"])}</span>'
                expiry = button_expiry(block.get("expires_at"))
                if expiry and expiry <= datetime.now(timezone.utc):
                    result.append(f'<div class="post-block post-button-block"><span class="btn {style} post-button-expired" aria-disabled="true">{content} · Closed</span></div>')
                else:
                    expires = f' data-button-expires="{h(expiry.isoformat())}"' if expiry else ""
                    result.append(f'<div class="post-block post-button-block"><a class="btn {style}" href="{h(url)}"{link_attrs(url)}{expires}>{content}</a></div>')
    return "".join(result)


def entries(kind):
    items = []
    for path in sorted((ROOT / "content" / kind).glob("*.json")):
        data = json.loads(path.read_text())
        if data.get("draft", True):
            continue
        required = ["title", "summary", "published_at"]
        missing = [field for field in required if not data.get(field)]
        if not data.get("body") and not data.get("blocks"):
            missing.append("body or blocks")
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
    label = "EVENT" if item["kind"] == "events" else h(category_label(item))
    action = "View event" if item["kind"] == "events" else "Read story"
    language = item.get("language", "en")
    return (f'<a class="archive-card cms-card" data-content-type="{item["kind"]}" data-date="{h(item["published_at"])}" href="{prefix}{h(item["url"])}">'
            f'<img src="{h(local_image(item.get("cover_card") or item.get("cover"), depth))}" alt="{h(item.get("cover_alt"))}" loading="lazy">'
            f'<div><span>{label}</span><h3 lang="{language}">{h(item["title"])}</h3>'
            f'<p lang="{language}">{h(item["summary"])}</p><small>{pretty_day(item["published_at"])}</small><b>{action} ↗</b></div></a>')


def metadata(item):
    title = f'{item["title"]} | STF Revenue'
    description = item["summary"]
    url = BASE + item["url"]
    canonical_url = BASE + item.get("canonical_path", item["url"])
    language = item.get("language", "en")
    locale = {"en": "en_MY", "ms": "ms_MY", "zh-Hans": "zh_CN"}.get(language, "en_MY")
    image = BASE + local_image(item.get("cover"))
    is_event = item["kind"] == "events" and bool(item.get("start_date"))
    organization = {"@type": "Organization", "name": "STF Revenue (MM2H) Sdn Bhd", "url": BASE}
    schema = {"@context": "https://schema.org", "@type": "Event" if is_event else "Article",
              "name" if is_event else "headline": item["title"],
              "description": description, "url": canonical_url, "image": image,
              "mainEntityOfPage": canonical_url, "inLanguage": language}
    if not is_event:
        schema.update(datePublished=item["published_at"], dateModified=item.get("updated_at") or item["published_at"],
                      author=organization, publisher=organization)
    else:
        schema.update(startDate=item["start_date"])
        schema["organizer"] = organization
        if item.get("end_date"):
            schema["endDate"] = item["end_date"]
        if item.get("venue") or item.get("city"):
            schema["location"] = {"@type": "Place", "name": item.get("venue") or item.get("city"),
                                  "address": item.get("city", "")}
        end = item.get("end_date") or item["start_date"]
        if date.fromisoformat(end[:10]) >= date.today():
            schema["eventStatus"] = "https://schema.org/EventScheduled"
    breadcrumb = {"@context": "https://schema.org", "@type": "BreadcrumbList", "itemListElement": [
        {"@type": "ListItem", "position": 1, "name": "Home", "item": BASE},
        {"@type": "ListItem", "position": 2, "name": "News & Events", "item": BASE + "updates.html"},
        {"@type": "ListItem", "position": 3, "name": item["title"], "item": url},
    ]}
    data = json.dumps([schema, breadcrumb], ensure_ascii=False).replace("<", "\\u003c")
    return f'''<title>{h(title)}</title><meta name="description" content="{h(description)}">
<meta name="robots" content="index,follow,max-image-preview:large"><link rel="canonical" href="{h(canonical_url)}">
<link rel="icon" type="image/webp" href="assets/favicon-32.webp" sizes="32x32">
<meta property="og:type" content="article"><meta property="og:site_name" content="STF Revenue"><meta property="og:locale" content="{locale}">
<meta property="og:title" content="{h(title)}"><meta property="og:description" content="{h(description)}">
<meta property="og:url" content="{h(canonical_url)}"><meta property="og:image" content="{h(image)}"><meta property="og:image:alt" content="{h(item.get('cover_alt') or item['title'])}">
<meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="{h(title)}"><meta name="twitter:description" content="{h(description)}"><meta name="twitter:image" content="{h(image)}"><script type="application/ld+json">{data}</script>'''


def detail(item, related):
    kind = item["kind"]
    template = (ROOT / ("news.html" if kind == "news" else "events.html")).read_text()
    language = item.get("language", "en")
    if language not in {"en", "ms", "zh-Hans"}:
        language = "en"
    template = template.replace('<html lang="en">', f'<html lang="{language}">', 1)
    start = template.index("<!-- SEO_START -->") + len("<!-- SEO_START -->")
    end = template.index("<!-- SEO_END -->", start)
    template = template[:start] + "\n" + metadata(item) + "\n" + template[end:]
    # All site assets and navigation links need one level of relative depth.
    template = re.sub(r'(href|src)="(?!https?:|mailto:|tel:|#|/)([^\"]+)"',
                      lambda m: f'{m.group(1)}="../{m.group(2)}"', template)
    template = template.replace('data-page="news"', 'data-page="updates"').replace('data-page="events"', 'data-page="updates"')
    hero_start = template.index('<main id="main">')
    hero_end = template.index('</main>', hero_start) + len('</main>')
    category = "Events" if kind == "events" else category_label(item)
    layout = item.get("cover_layout", "wide")
    if layout not in {"poster", "square", "wide"}:
        layout = "wide"
    detail_rows = []
    if kind == "events":
        if item.get("start_date"):
            dates = pretty_day(item["start_date"])
            if item.get("end_date") and item["end_date"] != item["start_date"]:
                dates += " – " + pretty_day(item["end_date"])
            detail_rows.append(("Date", dates))
        detail_rows.extend((label, str(item[key])) for key, label in (("time", "Time"), ("venue", "Venue"), ("city", "Location")) if item.get(key))
    details_html = "".join(f'<div><dt>{h(label)}</dt><dd>{h(value)}</dd></div>' for label, value in detail_rows)
    event_info = (f'<div class="post-event-info"><p class="post-kicker">EVENT DETAILS</p><dl>{details_html}</dl></div>') if detail_rows and item.get("show_event_info", True) else ""
    source = safe_url(item.get("source_url"))
    registration = safe_url(item.get("registration_url"))
    actions = ''
    if registration:
        actions += f'<a class="btn solid" href="{h(registration)}"{link_attrs(registration)}>Event registration ↗</a>'
    if source:
        actions += f'<a class="post-source" href="{h(source)}"{link_attrs(source)}>View original announcement ↗</a>'
    actions_html = f'<div class="post-actions" lang="en">{actions}</div>' if actions else ""
    cover_image = image_button(item.get("cover"), item.get("cover_alt"), priority=True)
    if layout == "poster":
        cover_image += '<figcaption>Tap or click the poster to enlarge</figcaption>'
    feature = f'<div class="post-feature post-feature--{layout}"><figure class="post-cover">{cover_image}</figure></div>' if item.get("show_cover", True) else ""
    related_html = ''.join(card(other, 1) for other in related[:2])
    content = f'''<main id="main" class="post-main"><section class="post-hero"><div class="post-hero-wrap">
<a class="post-back" href="../updates.html?type={kind}">← News &amp; Events</a><div class="post-header-meta"><p class="post-kicker">{h(category.upper())}</p><span>Published {pretty_day(item["published_at"])}</span></div>
<h1 lang="{language}">{h(item["title"])}</h1><p class="post-deck" lang="{language}">{h(item["summary"])}</p></div></section>
{feature}{event_info}
<div class="post-reading"><div class="post-reading-label"><span>{'EVENT OVERVIEW' if kind == 'events' else 'THE STORY'}</span><span>STF REVENUE</span></div>
<article class="post-content" lang="{language}">{render_blocks(item)}{actions_html}</article></div>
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
        if item.get("canonical_path"):
            continue
        ET.SubElement(ET.SubElement(tree.getroot(), f'{{{ns}}}url'), f'{{{ns}}}loc').text = BASE + item["url"]
    tree.write(ROOT / "sitemap.xml", encoding="utf-8", xml_declaration=True)


if __name__ == "__main__":
    build()
