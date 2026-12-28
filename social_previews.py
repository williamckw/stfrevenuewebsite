"""Create branded share cards and attach them to public page metadata.

Run with --render after editorial or image changes. The normal publish step only
attaches cards that already exist, so GitHub Pages does not need image libraries.
"""

from html import unescape, escape
from pathlib import Path
import json
import re
import sys

from seo_site import BASE, PAGES, ROOT, GOOGLE_SITE_VERIFICATION, BING_SITE_VERIFICATION

CARD_DIR = ROOT / "assets" / "social"
EDITORIAL_IMAGES = {
    "about.html": "office-home.webp",
    "mm2h.html": "mockup-family-hero.webp",
    "pvip.html": "mockup-pvip-investment.webp",
    "why-malaysia.html": "mockup-neighborhood-life.webp",
    "faq.html": "consultation.webp",
    "contact.html": "office.webp",
}


def page_details():
    pages = []
    for key, (path, _, _, image, _) in PAGES.items():
        filename = path or "index.html"
        pages.append((ROOT / filename, image))
    for folder in ("news", "events"):
        for path in sorted((ROOT / "content" / folder).glob("*.json")):
            item = json.loads(path.read_text())
            if item.get("draft") or item.get("status", "published") != "published":
                continue
            page = ROOT / folder / (path.stem + ".html")
            image = str(item.get("cover") or "assets/office.webp").removeprefix("assets/")
            pages.append((page, image))
    return [(page, EDITORIAL_IMAGES.get(page.name, image)) for page, image in pages]


def meta_value(source, attribute, value):
    pattern = rf'<meta {attribute}="{re.escape(value)}" content="([^"]*)"'
    match = re.search(pattern, source)
    return unescape(match.group(1)) if match else ""


def card_name(page):
    return ("home" if page.name == "index.html" else page.stem) + ".jpg"


def render_card(page, photo_name):
    from PIL import Image, ImageDraw, ImageFont, ImageOps

    source = page.read_text()
    title = unescape(re.search(r"<title>(.*?)</title>", source, re.S).group(1))
    topic = re.sub(r"\s*[|–-]\s*STF Revenue\s*$", "", title, flags=re.I).strip()
    if topic.lower().startswith("stf revenue"):
        topic = topic.split("|", 1)[-1].strip() if "|" in topic else topic
    brief = meta_value(source, "name", "description")
    image_path = ROOT / "assets" / photo_name
    if not image_path.exists():
        image_path = ROOT / "assets" / "office.webp"

    canvas = Image.new("RGB", (1200, 630), "#fffaf6")
    with Image.open(image_path) as original:
        photo = ImageOps.fit(original.convert("RGB"), (460, 630), method=Image.Resampling.LANCZOS)
    canvas.paste(photo, (740, 0))
    draw = ImageDraw.Draw(canvas)
    draw.rectangle((0, 0, 739, 629), fill="#fffaf6")
    draw.rectangle((0, 0, 11, 629), fill="#970c24")
    draw.rectangle((740, 0, 748, 629), fill="#970c24")
    draw.rounded_rectangle((48, 35, 222, 106), 13, fill="#ffffff", outline="#eaded8", width=1)
    with Image.open(ROOT / "assets" / "stf-logo.webp") as brand:
        brand.thumbnail((150, 62), Image.Resampling.LANCZOS)
        canvas.paste(brand, (59, 42 + (57 - brand.height) // 2), brand if brand.mode == "RGBA" else None)

    latin = "/System/Library/Fonts/Supplemental/Arial Bold.ttf"
    unicode = "/System/Library/Fonts/Supplemental/Arial Unicode.ttf"
    regular = "/System/Library/Fonts/Supplemental/Arial.ttf"
    font_file = unicode if any(ord(char) > 255 for char in topic) else latin
    if not Path(font_file).exists():
        font_file = "/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf"
    if not Path(regular).exists():
        regular = "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf"

    def lines(text, font, width, limit):
        words = text.split(" ") if " " in text else list(text)
        joiner = " " if " " in text else ""
        result = []
        line = ""
        for word in words:
            candidate = word if not line else line + joiner + word
            if draw.textlength(candidate, font=font) <= width:
                line = candidate
            else:
                if line:
                    result.append(line)
                line = word
        if line:
            result.append(line)
        if len(result) > limit:
            result = result[:limit]
            while result[-1] and draw.textlength(result[-1] + "…", font=font) > width:
                result[-1] = result[-1][:-1]
            result[-1] += "…"
        return result

    draw.text((54, 135), "STF REVENUE", font=ImageFont.truetype(font_file, 19), fill="#970c24")
    for size in range(50, 32, -2):
        headline = ImageFont.truetype(font_file, size)
        title_lines = lines(topic, headline, 625, 4)
        if len(title_lines) <= 3 or size == 34:
            break
    y = 184
    for line in title_lines:
        draw.text((54, y), line, font=headline, fill="#21191b")
        y += size + 8
    draw.line((54, 458, 660, 458), fill="#e4d5cf", width=2)
    summary_font = ImageFont.truetype(regular, 23)
    for index, line in enumerate(lines(brief, summary_font, 620, 3)):
        draw.text((54, 480 + index * 32), line, font=summary_font, fill="#594d4e")
    draw.text((54, 597), "YOUR MALAYSIA PLAN, MADE CLEARER", font=ImageFont.truetype(regular, 13), fill="#970c24")
    CARD_DIR.mkdir(parents=True, exist_ok=True)
    canvas.save(CARD_DIR / card_name(page), "JPEG", quality=82, optimize=True, progressive=True)


def attach_cards():
    for page, _ in page_details():
        card = CARD_DIR / card_name(page)
        if not page.exists() or not card.exists():
            continue
        source = page.read_text()
        url = BASE + "assets/social/" + card.name
        alt = "STF Revenue guide: " + unescape(re.search(r"<title>(.*?)</title>", source, re.S).group(1))
        source = re.sub(r'(<meta property="og:image" content=")[^"]*(">)', lambda m: m.group(1) + escape(url, quote=True) + m.group(2), source, count=1)
        source = re.sub(r'(<meta property="og:image:alt" content=")[^"]*(">)', lambda m: m.group(1) + escape(alt, quote=True) + m.group(2), source, count=1)
        source = re.sub(r'(<meta name="twitter:image" content=")[^"]*(">)', lambda m: m.group(1) + escape(url, quote=True) + m.group(2), source, count=1)
        insert = '<meta property="og:image:type" content="image/jpeg"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">\n<meta name="twitter:image:alt" content="' + escape(alt, quote=True) + '">\n'
        source = re.sub(r'<meta property="og:image:type"[^>]*>|<meta property="og:image:width"[^>]*>|<meta property="og:image:height"[^>]*>|<meta name="twitter:image:alt"[^>]*>\n?', '', source)
        source = source.replace('<meta name="twitter:card"', insert + '<meta name="twitter:card"', 1)
        for key, value in (("google-site-verification", GOOGLE_SITE_VERIFICATION), ("msvalidate.01", BING_SITE_VERIFICATION)):
            if value and f'name="{key}"' not in source:
                source = source.replace("</head>", f'<meta name="{key}" content="{escape(value, quote=True)}">\n</head>', 1)
        head, body = source.split("</head>", 1)
        source = re.sub(r"\n{3,}", "\n\n", head) + "</head>" + body
        page.write_text(source)


if __name__ == "__main__":
    if "--render" in sys.argv:
        for page, photo in page_details():
            if page.exists():
                render_card(page, photo)
        print(f"Rendered {len(list(CARD_DIR.glob('*.jpg')))} STF Revenue social previews")
    attach_cards()
