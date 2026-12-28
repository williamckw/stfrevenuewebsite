"""Shared search metadata and static-site publishing assets."""

from html import escape, unescape
import json
import os
from pathlib import Path
import re
import struct
from urllib.parse import urlsplit
from xml.etree.ElementTree import Element, SubElement, tostring

ROOT = Path(__file__).parent
# Canonical URLs must resolve to the version that is actually published.
# Set STF_PUBLIC_BASE_URL when the redesign moves to the company domain.
BASE = os.environ.get("STF_PUBLIC_BASE_URL", "https://williamckw.github.io/stfrevenuewebsite/").rstrip("/") + "/"
if urlsplit(BASE).scheme != "https" or not urlsplit(BASE).netloc:
    raise ValueError("STF_PUBLIC_BASE_URL must be an HTTPS website URL")
LOGO = BASE + "assets/stf-logo.webp"
SETTINGS = json.loads((ROOT / "site_settings.json").read_text())
GOOGLE_TAG_ID = SETTINGS.get("ga4_measurement_id", "").strip()
GOOGLE_ADS_ID = SETTINGS.get("google_ads_id", "").strip()
GTM_ID = SETTINGS.get("google_tag_manager_id", "").strip()
GOOGLE_SITE_VERIFICATION = SETTINGS.get("google_site_verification", "").strip()
BING_SITE_VERIFICATION = SETTINGS.get("bing_site_verification", "").strip()
for value, pattern in ((GOOGLE_TAG_ID, r"G-[A-Z0-9]+"),
                       (GOOGLE_ADS_ID, r"AW-[0-9]+"),
                       (GTM_ID, r"GTM-[A-Z0-9]+")):
    if value and not re.fullmatch(pattern, value):
        raise ValueError(f"Invalid Google ID in site_settings.json: {value}")

# One primary search topic per page; the visible page copy must support it.
PAGES = {
    "home": ("", "STF Revenue | Malaysia MM2H & PVIP Residency Guidance",
             "STF Revenue helps international clients plan Malaysia residency, MM2H, PVIP, relocation and property decisions from its Kuala Lumpur TRX office.",
             "kl-hero-reference.webp", "Kuala Lumpur skyline at sunset"),
    "about": ("about.html", "About STF Revenue | MM2H & PVIP Agency in Kuala Lumpur",
              "Meet STF Revenue, a Malaysia MM2H and PVIP agency based at The Exchange 106 in Kuala Lumpur, and learn how its team supports clients.",
              "office.webp", "STF Revenue consultation space"),
    "mm2h": ("mm2h.html", "Malaysia My Second Home (MM2H) Support | STF Revenue",
             "Explore Malaysia My Second Home (MM2H) application guidance, document support and relocation planning with STF Revenue in Kuala Lumpur.",
             "malaysia-family.webp", "Family enjoying life in Malaysia"),
    "pvip": ("pvip.html", "Malaysia Premium Visa Programme (PVIP) | STF Revenue",
             "Learn about Malaysia's Premium Visa Programme (PVIP) and the application support available from STF Revenue's Kuala Lumpur team.",
             "business.webp", "Business professionals in Malaysia"),
    "events": ("events.html", "STF Revenue Events | Malaysia Residency & MM2H Sessions",
               "Discover STF Revenue events and conversations about Malaysia residency, MM2H, PVIP and building a future in Malaysia.",
               "kl-hero-reference.webp", "Kuala Lumpur skyline"),
    "news": ("news.html", "Malaysia MM2H, PVIP & Relocation Insights | STF Revenue",
             "Read STF Revenue updates and practical guides on MM2H, PVIP, living in Malaysia, property, business and relocation.",
             "office.webp", "STF Revenue office"),
    "updates": ("updates.html", "News & Events | STF Revenue Malaysia",
                "Explore STF Revenue news, practical Malaysia residency insights, MM2H and PVIP events, roadshows and exhibitions.",
                "kl-hero-reference.webp", "Kuala Lumpur skyline"),
    "why": ("why-malaysia.html", "Why Live in Malaysia? | Residency & Relocation Guide",
            "Explore life in Malaysia, from culture and connectivity to schools, healthcare, property and residency planning with STF Revenue.",
            "kl-hero-reference.webp", "Kuala Lumpur at sunset"),
    "faq": ("faq.html", "MM2H & PVIP FAQs | Malaysia Residency Questions",
            "Find practical answers to common questions about MM2H, PVIP and planning a move to Malaysia with STF Revenue.",
            "consultation.webp", "Residency consultation"),
    "contact": ("contact.html", "Contact STF Revenue | MM2H & PVIP Consultation in KL",
                "Contact STF Revenue at The Exchange 106 in Kuala Lumpur to discuss MM2H, PVIP, relocation and your plans for Malaysia.",
                "office.webp", "STF Revenue office"),
    "services": ("services.html", "Malaysia Residency, Business & Relocation Services | STF Revenue",
                 "Explore STF Revenue support for MM2H, PVIP, property, company setup, banking and settling in Malaysia.",
                 "office.webp", "STF Revenue service planning"),
    "compare": ("compare-mm2h-pvip.html", "MM2H vs PVIP Malaysia | Programme Comparison | STF Revenue",
                "Compare Malaysia MM2H and PVIP by duration, deposit, income, property, family and permitted activities.",
                "mockup-neighborhood-life.webp", "Family life in Malaysia"),
    "investment": ("investment.html", "Property & Investment Planning in Malaysia | STF Revenue",
                   "Plan residential, commercial or industrial property decisions in Malaysia with clear legal, financing and residency checks.",
                   "mockup-property-hero.webp", "Residential property in Malaysia"),
    "business": ("business-expansion.html", "Business Setup & Expansion in Malaysia | STF Revenue",
                 "Explore company incorporation, licensing, manufacturing, halal certification and market-entry planning with STF Revenue.",
                 "mockup-business-connections.webp", "Business planning in Malaysia"),
    "relocation": ("relocation.html", "Relocation & Settling in Malaysia | STF Revenue",
                   "Plan banking, insurance, schools, healthcare, transport and pet relocation alongside your move to Malaysia.",
                   "mockup-arrival-family-pet.webp", "Family arriving in Malaysia"),
    "ecosystem": ("ecosystem.html", "STF Revenue Ecosystem | Malaysia Partner Network",
                  "See how STF Revenue coordinates relevant specialists and organisations around residency, property, business and daily life.",
                  "office-home.webp", "STF Revenue one-stop centre"),
    "car": ("buying-a-car.html", "Buying a Car in Malaysia as a Foreigner | STF Revenue Guide",
            "Compare new, used and imported car routes in Malaysia, including transfer, insurance, road tax and driving-licence checks.",
            "mockup-car-street.webp", "Car on a Malaysian street"),
}

def seo_block(key):
    path, title, description, image, image_alt = PAGES[key]
    url = BASE + path
    image_url = BASE + "assets/" + image
    organization_id = BASE + "#organization"
    website_id = BASE + "#website"
    graph = [
        {
            "@type": "ProfessionalService", "@id": organization_id,
            "name": "STF Revenue (MM2H) Sdn Bhd", "url": BASE, "logo": LOGO,
            "telephone": "+60333412539", "email": "mm2h@stfgroup.com.my",
            "address": {"@type": "PostalAddress",
                        "streetAddress": "Lot #UG,3A, Level Upper Ground, Menara Exchange 106, Lingkaran TRX",
                        "postalCode": "55188", "addressLocality": "Kuala Lumpur",
                        "addressCountry": "MY"},
        },
        {"@type": "WebSite", "@id": website_id, "url": BASE,
         "name": "STF Revenue", "publisher": {"@id": organization_id},
         "inLanguage": "en-MY"},
        {"@type": "WebPage", "@id": url + "#webpage", "url": url,
         "name": title, "description": description,
         "primaryImageOfPage": image_url,
         "isPartOf": {"@id": website_id}, "about": {"@id": organization_id},
         "inLanguage": "en-MY"},
    ]
    if key in ("mm2h", "pvip", "investment", "business", "relocation"):
        service = {
            "mm2h": "Malaysia My Second Home (MM2H) guidance",
            "pvip": "Malaysia Premium Visa Programme (PVIP) guidance",
            "investment": "Malaysia property and investment planning",
            "business": "Malaysia business establishment planning",
            "relocation": "Malaysia relocation coordination",
        }[key]
        graph.append({"@type": "Service", "name": service, "url": url,
                      "provider": {"@id": organization_id},
                      "areaServed": {"@type": "Country", "name": "Malaysia"}})
    data = json.dumps({"@context": "https://schema.org", "@graph": graph},
                      ensure_ascii=False, separators=(",", ":")).replace("<", "\\u003c")
    e = lambda value: escape(value, quote=True)
    tags = [
        '<meta name="theme-color" content="#930d24">',
        f"<title>{e(title)}</title>",
        f'<meta name="description" content="{e(description)}">',
        '<meta name="robots" content="index,follow,max-image-preview:large">',
        '<link rel="icon" type="image/webp" href="assets/favicon-32.webp" sizes="32x32">',
        '<link rel="icon" type="image/webp" href="assets/favicon-192.webp" sizes="192x192">',
        f'<link rel="canonical" href="{e(url)}">',
        '<meta property="og:type" content="website">',
        '<meta property="og:site_name" content="STF Revenue">',
        '<meta property="og:locale" content="en_MY">',
        f'<meta property="og:url" content="{e(url)}">',
        f'<meta property="og:title" content="{e(title)}">',
        f'<meta property="og:description" content="{e(description)}">',
        f'<meta property="og:image" content="{e(image_url)}">',
        f'<meta property="og:image:alt" content="{e(image_alt)}">',
        '<meta name="twitter:card" content="summary_large_image">',
        f'<meta name="twitter:title" content="{e(title)}">',
        f'<meta name="twitter:description" content="{e(description)}">',
        f'<meta name="twitter:image" content="{e(image_url)}">',
        f'<script type="application/ld+json">{data}</script>',
    ]
    if GOOGLE_SITE_VERIFICATION:
        tags.append(f'<meta name="google-site-verification" content="{e(GOOGLE_SITE_VERIFICATION)}">')
    if BING_SITE_VERIFICATION:
        tags.append(f'<meta name="msvalidate.01" content="{e(BING_SITE_VERIFICATION)}">')
    return "\n".join(tags)


def tracking_head():
    if GTM_ID:
        return f'''<script>(function(w,d,s,l,i){{w[l]=w[l]||[];w[l].push({{'gtm.start':new Date().getTime(),event:'gtm.js'}});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);}})(window,document,'script','dataLayer','{GTM_ID}');</script>'''
    destinations = [value for value in (GOOGLE_TAG_ID, GOOGLE_ADS_ID) if value]
    if not destinations:
        return ""
    configs = "\n".join(f"gtag('config', '{value}');" for value in destinations)
    return f'''<script async src="https://www.googletagmanager.com/gtag/js?id={destinations[0]}"></script>
<script>
window.dataLayer = window.dataLayer || [];
function gtag(){{dataLayer.push(arguments);}}
gtag('js', new Date());
{configs}
</script>'''


def tracking_body():
    return f'<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={GTM_ID}" height="0" width="0" style="display:none;visibility:hidden" title=""></iframe></noscript>' if GTM_ID else ""


def refresh_home():
    page = ROOT / "index.html"
    source = page.read_text()
    start_marker, end_marker = "<!-- SEO_START -->", "<!-- SEO_END -->"
    start = source.index(start_marker) + len(start_marker)
    end = source.index(end_marker, start)
    source = source[:start] + "\n  " + seo_block("home").replace("\n", "\n  ") + "\n  " + source[end:]
    start = source.index("<!-- TRACKING_START -->") + len("<!-- TRACKING_START -->")
    end = source.index("<!-- TRACKING_END -->", start)
    head_tag = tracking_head()
    source = source[:start] + ("\n  " + head_tag.replace("\n", "\n  ") + "\n  " if head_tag else "\n  ") + source[end:]
    start = source.index("<!-- TRACKING_BODY_START -->") + len("<!-- TRACKING_BODY_START -->")
    end = source.index("<!-- TRACKING_BODY_END -->", start)
    source = source[:start] + tracking_body() + source[end:]
    page.write_text(source)


def refresh_editorial_urls():
    # These six pages keep hand-edited copy and metadata; only their published
    # search URLs need to follow the deployment destination.
    for name in ("about", "contact", "pvip", "mm2h", "why-malaysia", "faq"):
        page = ROOT / f"{name}.html"
        head, rest = page.read_text().split("</head>", 1)
        for origin in ("https://stfrevenue.com.my/", "https://williamckw.github.io/stfrevenuewebsite/"):
            head = head.replace(origin, BASE)
        page.write_text(head + "</head>" + rest)


def add_image_dimensions():
    def image_size(path):
        data = path.read_bytes()
        if data.startswith(b"\x89PNG\r\n\x1a\n") and len(data) >= 24:
            return struct.unpack(">II", data[16:24])
        if data[:4] == b"RIFF" and data[8:12] == b"WEBP":
            kind = data[12:16]
            if kind == b"VP8X" and len(data) >= 30:
                return (int.from_bytes(data[24:27], "little") + 1,
                        int.from_bytes(data[27:30], "little") + 1)
            if kind == b"VP8 " and len(data) >= 30:
                return (int.from_bytes(data[26:28], "little") & 0x3fff,
                        int.from_bytes(data[28:30], "little") & 0x3fff)
            if kind == b"VP8L" and len(data) >= 25:
                bits = int.from_bytes(data[21:25], "little")
                return ((bits & 0x3fff) + 1, ((bits >> 14) & 0x3fff) + 1)
        if data[:2] == b"\xff\xd8":
            offset = 2
            while offset + 4 < len(data):
                if data[offset] != 0xff:
                    break
                marker = data[offset + 1]
                offset += 2
                if marker in (0xd8, 0xd9, 0x01) or 0xd0 <= marker <= 0xd7:
                    continue
                length = int.from_bytes(data[offset:offset + 2], "big")
                if marker in (0xc0, 0xc1, 0xc2, 0xc3, 0xc5, 0xc6, 0xc7, 0xc9, 0xca, 0xcb, 0xcd, 0xce, 0xcf):
                    return (int.from_bytes(data[offset + 5:offset + 7], "big"),
                            int.from_bytes(data[offset + 3:offset + 5], "big"))
                offset += length
        return None

    sizes = {}

    def update_tag(match):
        tag = match.group(0)
        if re.search(r'\bwidth="\d+"', tag) and re.search(r'\bheight="\d+"', tag):
            return tag
        source = re.search(r'\bsrc="([^"]+)"', tag)
        if not source:
            return tag
        url = source.group(1)
        if urlsplit(url).scheme or url.startswith(("//", "/")):
            return tag
        path = (page.parent / urlsplit(url).path).resolve()
        if not path.is_relative_to(ROOT) or not path.is_file():
            return tag
        if path not in sizes:
            sizes[path] = image_size(path)
        dims = sizes[path]
        if dims is None:
            return tag
        tag = re.sub(r'\s(?:width|height)="\d+"', '', tag)
        return tag[:-1] + f' width="{dims[0]}" height="{dims[1]}">'

    for page in list(ROOT.glob("*.html")) + list((ROOT / "news").glob("*.html")) + list((ROOT / "events").glob("*.html")):
        source = page.read_text()
        updated = re.sub(r"<img\b[^>]*>", update_tag, source)
        if updated != source:
            page.write_text(updated)


def add_external_link_targets():
    """Keep the STF page open when a visitor follows another website."""
    site_host = urlsplit(BASE).netloc.lower()

    def update_tag(match):
        tag = match.group(0)
        href = re.search(r'\bhref\s*=\s*(["\'])(.*?)\1', tag, re.IGNORECASE | re.DOTALL)
        if not href:
            return tag
        address = urlsplit(unescape(href.group(2)))
        if address.scheme not in ("http", "https") or address.netloc.lower() == site_host:
            return tag
        if re.search(r'\btarget\s*=', tag, re.IGNORECASE):
            tag = re.sub(r'\btarget\s*=\s*(["\']).*?\1', 'target="_blank"', tag, count=1, flags=re.IGNORECASE | re.DOTALL)
        else:
            tag = tag[:-1] + ' target="_blank">'
        rel = re.search(r'\brel\s*=\s*(["\'])(.*?)\1', tag, re.IGNORECASE | re.DOTALL)
        if rel:
            values = rel.group(2).split()
            for value in ("noopener", "noreferrer"):
                if value not in values:
                    values.append(value)
            tag = tag[:rel.start()] + 'rel="' + ' '.join(values) + '"' + tag[rel.end():]
        else:
            tag = tag[:-1] + ' rel="noopener noreferrer">'
        return tag

    for page in list(ROOT.glob("*.html")) + list((ROOT / "news").glob("*.html")) + list((ROOT / "events").glob("*.html")):
        source = page.read_text()
        updated = re.sub(r'<a\b[^>]*>', update_tag, source, flags=re.IGNORECASE)
        if updated != source:
            page.write_text(updated)


def write_crawl_files():
    root = Element("urlset", xmlns="http://www.sitemaps.org/schemas/sitemap/0.9")
    for path, *_ in PAGES.values():
        SubElement(SubElement(root, "url"), "loc").text = BASE + path
    (ROOT / "sitemap.xml").write_bytes(b'<?xml version="1.0" encoding="UTF-8"?>\n' + tostring(root, encoding="utf-8") + b"\n")
    (ROOT / "robots.txt").write_text("User-agent: *\nAllow: /\n\nSitemap: " + BASE + "sitemap.xml\n")


def build_site_seo():
    refresh_home()
    refresh_editorial_urls()
    add_image_dimensions()
    write_crawl_files()


if __name__ == "__main__":
    build_site_seo()
