"""Generate the redesigned top-level STF Revenue pages."""
from pathlib import Path
from seo_site import seo_block, tracking_head, tracking_body, build_site_seo

ROOT = Path(__file__).parent
LOGO = "assets/stf-logo.webp"
FOOTER = f'''<footer class="site-footer"><div class="footer-top">
<div class="footer-brand"><a class="brand" href="index.html" aria-label="STF Revenue home"><img class="brand-logo" src="{LOGO}" alt="STF Revenue (MM2H) Sdn Bhd"></a><p>Thoughtful guidance for living, investing and building your future in Malaysia.</p><a class="footer-contact-link" href="contact.html">Start a conversation <span aria-hidden="true">↗</span></a></div>
<div class="footer-column"><h3>Explore</h3><nav aria-label="Explore"><a href="mm2h.html">MM2H</a><a href="pvip.html">Premium Visa</a><a href="why-malaysia.html">Why Malaysia</a><a href="news.html">Insights & news</a></nav></div>
<div class="footer-column"><h3>STF Revenue</h3><nav aria-label="STF Revenue"><a href="about.html">About us</a><a href="events.html">Events</a><a href="faq.html">FAQs</a><a href="contact.html">Contact</a></nav></div>
<div class="footer-column footer-location"><h3>Visit & contact</h3><address>Menara Exchange 106, Lingkaran TRX<br>55188 Kuala Lumpur, Malaysia</address><a href="tel:+60333412539">+603-3341 2539</a><a href="mailto:mm2h@stfgroup.com.my">mm2h@stfgroup.com.my</a></div>
</div><div class="footer-bottom"><span>© <span id="year">2026</span> STF Revenue (MM2H) Sdn Bhd</span><a href="#top">Back to top <span aria-hidden="true">↑</span></a></div></footer>'''

def cards(items):
    return '<div class="detail-grid">' + ''.join(
        f'<article class="detail-card"><span class="detail-number">{i:02}</span><h3>{title}</h3><p>{copy}</p></article>'
        for i, (title, copy) in enumerate(items, 1)
    ) + '</div>'

def section(kicker, title, body, extra_class=""):
    return f'<section class="inner-section {extra_class}"><div class="inner-wrap"><p class="eyebrow red">{kicker}<span></span></p><h2>{title}</h2>{body}</div></section>'

about = (
    section("WHO WE ARE", "A trusted partner for your next chapter",
        '<div class="inner-split"><div class="prose"><p>STF Revenue (MM2H) Sdn Bhd is an officially licensed agency helping international clients navigate Malaysia residency applications and the practical steps that follow.</p><p>Based at The Exchange 106 in Kuala Lumpur’s TRX district, the team works across consultation, documents, applications and partner introductions for life in Malaysia.</p><a class="inner-link" href="contact.html">Speak with our team <span>→</span></a></div><img src="assets/office.webp" alt="Consultation space in Kuala Lumpur" loading="lazy"></div>')
    + section("HOW WE WORK", "Personal guidance, from first question to arrival",
        cards([("Listen first", "We begin with your goals, family plans and preferred timeline."),
               ("Clarify the path", "Our team explains the programme and document steps relevant to you."),
               ("Stay alongside you", "Application support and partner connections make the move easier.")]), "tinted")
    + section("OUR VALUES", "Built on trust, care and commitment",
        '<p class="inner-lede">STF Group describes hard work, integrity and commitment as the foundations of its service. STF Revenue brings that approach to each client relationship, with clear guidance and dependable follow-through.</p>')
    + section("OUR NETWORK", "Support beyond the application",
        '<p class="inner-lede">STF Revenue’s network spans banking, insurance, healthcare, education, property, accommodation, business services and relocation.</p>'
        + cards([("Residency", "MM2H and PVIP guidance through an authorised agency."),
                 ("Business & property", "Introductions to relevant professional and property partners."),
                 ("Everyday life", "Connections for healthcare, education, travel and settling in.")]))
)

mm2h = (
    section("THE PROGRAMME", "A longer stay, with a clearer plan",
        '<div class="inner-split"><div class="prose"><p>Malaysia My Second Home (MM2H) is a renewable long-stay programme for eligible international applicants. STF Revenue helps families, retirees and investors understand their options and prepare an application.</p><p>Current programme categories include Silver, Gold, Platinum and SEZ/SFZ. Requirements vary by category and may change, so the right starting point is an individual eligibility review.</p><a class="inner-link" href="contact.html">Request an eligibility review <span>→</span></a></div><img src="assets/malaysia-family.webp" alt="Family making a life in Malaysia" loading="lazy"></div>')
    + section("MM2H CATEGORIES", "Options for different plans",
        cards([("Silver", "A renewable long-stay route with category-specific financial and property conditions."),
               ("Gold", "A longer-term option with its own deposit, property and participation requirements."),
               ("Platinum", "A premium tier with higher financial and property thresholds."),
               ("SEZ / SFZ", "A location-specific route with distinct eligibility and property conditions.")]), "tinted")
    + section("THE JOURNEY", "What an application involves",
        cards([("Eligibility review", "Discuss your goals and confirm the current category conditions."),
               ("Documents", "Gather identity, financial, family and good-conduct records as required."),
               ("Submission", "STF Revenue checks and submits the application through the authorised process."),
               ("After approval", "Complete bank, health, endorsement and property steps on the required timeline.")]))
    + section("IMPORTANT TO KNOW", "Requirements depend on your category",
        '<p class="inner-lede">Most current categories include a residential property requirement. Deposit, age, medical, insurance and dependent conditions vary. Review the latest terms with STF Revenue before making financial or property commitments.</p><a class="inner-link" href="https://stfrevenue.com.my/complete-guide-to-malaysia-my-second-home-mm2h-visa-2026/">Read the current STF Revenue guide <span>↗</span></a>', "tinted")
)

pvip = (
    section("THE PROGRAMME", "A long-term route for eligible applicants",
        '<div class="inner-split"><div class="prose"><p>Malaysia’s Premium Visa Programme (PVIP) is a residency route for eligible investors, entrepreneurs and international talent. STF Revenue is an authorised processing agency and can help assess fit, prepare documents and guide the application.</p><p>The programme has a long validity period and distinct financial and participation conditions. Those terms should be confirmed directly with the team before applying.</p><a class="inner-link" href="contact.html">Discuss PVIP with STF Revenue <span>→</span></a></div><img src="assets/business.webp" alt="Business professionals in Kuala Lumpur" loading="lazy"></div>')
    + section("HOW STF REVENUE HELPS", "A dedicated consultant at every stage",
        cards([("Personal consultation", "A review of eligibility, family circumstances and the current process."),
               ("Document preparation", "Pre-screening and organisation of supporting documents."),
               ("Application submission", "Coordination of submission through the authorised channel."),
               ("Arrival support", "Guidance for bank, medical and visa endorsement steps after conditional approval.")]), "tinted")
    + section("APPLICATION PATH", "From first meeting to endorsement",
        cards([("Appoint an agent", "Begin with STF Revenue as your processing agency."),
               ("Pre-screen", "Provide documents for an initial review."),
               ("Submit", "Complete the application and required payment steps."),
               ("Complete conditions", "After approval, finish applicable bank, medical and endorsement steps.")]))
    + section("LIFE BEYOND THE PASS", "A connected support network",
        cards([("Banking & insurance", "Introductions for financial setup and protection needs."),
               ("Healthcare & education", "Connections to medical and learning providers."),
               ("Professional services", "Company secretarial, legal and accounting introductions."),
               ("Home & relocation", "Property, accommodation, movers and transport support.")]), "tinted")
    + section("PROGRAMME DETAILS", "Get the latest criteria before you decide",
        '<p class="inner-lede">Financial thresholds, fees and privileges can change. Ask STF Revenue to confirm the current conditions for your situation before making a decision.</p><a class="inner-link" href="https://stfrevenue.com.my/pvip/">View STF Revenue’s PVIP page <span>↗</span></a>', "tinted")
)

events = section("OUR EVENTS", "Meet us at the conversation", '<p class="inner-lede">Browse STF Revenue’s sessions and roadshows. Check each event page for dates and details.</p><div class="archive-grid"><!-- CMS_EVENTS -->'
    + ''.join(f'<a class="archive-card" href="{url}"><img src="{image}" alt="" loading="lazy"><div><span>STF REVENUE EVENT</span><h3>{title}</h3><p>{copy}</p><b>View original event ↗</b></div></a>' for title, copy, image, url in [
        ("Achieve Your Ideal Second Life in Malaysia", "A Japanese-language session about long-term living and investment in Malaysia.", "assets/malaysia-family.webp", "https://stfrevenue.com.my/%E2%9C%A8-%E3%83%9E%E3%83%AC%E3%83%BC%E3%82%B7%E3%82%A2%E3%81%A7%E5%8F%B6%E3%81%88%E3%82%8B%E3%80%81%E7%90%86%E6%83%B3%E3%81%AE%E3%82%BB%E3%82%AB%E3%83%B3%E3%83%89%E3%83%A9%E3%82%A4%E3%83%95-%E2%9C%A8/"),
        ("MM2H Private Session in Singapore", "A focused conversation about long-stay, investment and business planning.", "assets/business.webp", "https://stfrevenue.com.my/mm2h-malaysia-private-session-in-singapore-for-selected-investors/"),
        ("MM2H & PVIP Exhibition Surabaya 2026", "An exhibition on Malaysian residency and investment options.", "assets/kl-hero-reference.webp", "https://stfrevenue.com.my/mm2h-pvip-exhibition-surabaya-2026/"),
        ("Doing Business in Malaysia — Chinese Session", "A Chinese-language guide for overseas founders and investors.", "assets/business.webp", "https://stfrevenue.com.my/%E5%9C%A8%E9%A9%AC%E6%9D%A5%E8%A5%BF%E4%BA%9A%E5%BC%80%E5%B1%95%E4%B8%9A%E5%8A%A1-%E6%B5%B7%E5%A4%96%E4%BA%BA%E5%A3%AB%E5%AE%8C%E6%95%B4%E6%8C%87%E5%8D%97/"),
        ("Building a Business in Malaysia", "Another Chinese-language discussion about starting and growing a company.", "assets/office.webp", "https://stfrevenue.com.my/%E5%9C%A8%E9%A9%AC%E6%9D%A5%E8%A5%BF%E4%BA%9A%E5%BC%80%E5%B1%95%E4%BA%8B%E4%B8%9A-%E6%B5%B7%E5%A4%96%E4%BA%BA%E5%A3%AB%E5%AE%8C%E6%95%B4%E6%8C%87%E5%8D%97/"),
        ("Doing Business in Malaysia", "A session for foreign entrepreneurs considering a Malaysian business presence.", "assets/office.webp", "https://stfrevenue.com.my/doing-business-in-malaysia/"),
        ("Road Show at Desa ParkCity", "One-to-one conversations about relocation and long-term residency.", "assets/malaysia-family.webp", "https://stfrevenue.com.my/road-show-desa-parkcity/"),
        ("Doing Business in Malaysia — A Complete Guide", "A session on practical considerations for foreign business owners.", "assets/business.webp", "https://stfrevenue.com.my/doing-business-in-malaysia-a-complete-guide-for-foreigners/"),
        ("Planning Long-Term Residency or Retirement", "A Singapore-based conversation about Malaysia as a long-term base.", "assets/kl-hero-reference.webp", "https://stfrevenue.com.my/considering-long-term-residency-or-retirement-positioning-in-malaysia/"),
        ("Singapore Business & Residency Session", "Business setup, compliance and residency planning for decision-makers.", "assets/office.webp", "https://stfrevenue.com.my/singapore-based-session-designed-for-business-owners-investor-and-senior-decision-makers-covering-business-setup-structures-compliance-requirements-and-visa-residency-planning-in-malaysia/"),
    ]) + '</div>')

news = section("NEWS UPDATE", "Stories from STF Revenue", '<p class="inner-lede">Programme explainers, company news and updates from the team.</p><div class="archive-grid"><!-- CMS_NEWS -->'
    + ''.join(f'<a class="archive-card" href="{url}"><img src="{image}" alt="" loading="lazy"><div><span>{tag}</span><h3>{title}</h3><p>{copy}</p><b>Read original article ↗</b></div></a>' for tag, title, copy, image, url in [
        ("MM2H GUIDE", "Complete Guide to Malaysia My Second Home Visa 2026", "An overview of categories, requirements and the application process.", "assets/kl-hero-reference.webp", "https://stfrevenue.com.my/complete-guide-to-malaysia-my-second-home-mm2h-visa-2026/"),
        ("COMPANY NEWS", "STF Revenue’s TRX One-Stop Centre — Chinese Coverage", "Chinese-language coverage of the office opening at The Exchange 106.", "assets/office.webp", "https://stfrevenue.com.my/stf-revenue%E5%9C%A8-trx-%E5%BC%80%E8%AE%BE%E6%96%B0%E7%9A%84%E9%9B%B6%E5%94%AE%E5%8A%9E%E4%BA%8B%E5%A4%84%E4%BD%9C%E4%B8%BA%E4%B8%80%E7%AB%99%E5%BC%8Fmm2h%E4%B8%AD%E5%BF%83-2/"),
        ("COMPANY NEWS", "TRX One-Stop Centre — Additional Chinese Coverage", "A second Chinese-language report about the centre and its partner network.", "assets/office.webp", "https://stfrevenue.com.my/stf-revenue%E5%9C%A8-trx-%E5%BC%80%E8%AE%BE%E6%96%B0%E7%9A%84%E9%9B%B6%E5%94%AE%E5%8A%9E%E4%BA%8B%E5%A4%84%E4%BD%9C%E4%B8%BA%E4%B8%80%E7%AB%99%E5%BC%8Fmm2h%E4%B8%AD%E5%BF%83/"),
        ("COMPANY NEWS", "TRX MM2H One-Stop Centre — Malay Coverage", "Malay-language coverage of the TRX centre opening.", "assets/office.webp", "https://stfrevenue.com.my/pusat-sehenti-mm2h-di-trx-perkukuh-daya-tarikan-malaysia-kepada-ekspatriat-diterajui-stf-revenue/"),
        ("COMPANY NEWS", "Another Look at the TRX Office Opening", "Further coverage of STF Revenue’s one-stop centre.", "assets/office.webp", "https://stfrevenue.com.my/pusat-sehenti-mm2h-di-trx-perkukuh-daya-tarikan-malaysia-kepada-ekspatriat/"),
        ("COMPANY NEWS", "Enhancing Malaysia’s Expatriate Services", "STF Revenue’s new TRX office as an MM2H one-stop centre.", "assets/office.webp", "https://stfrevenue.com.my/enhancing-malaysias-expatriate-services-stf-revenue-opens-new-trx-office-as-mm2h-one-stop-centre/"),
        ("COMPANY NEWS", "MM2H One-Stop Centre Strengthens Malaysia’s Appeal", "More reporting on the new TRX location and partner ecosystem.", "assets/property.webp", "https://stfrevenue.com.my/pusat-sehenti-mm2h-di-trx-perkukuh-daya-tarikan-malaysia/"),
        ("COMPANY NEWS", "STF Revenue Opens TRX MM2H One-Stop Centre", "A new point of contact for international clients in Kuala Lumpur.", "assets/office.webp", "https://stfrevenue.com.my/stf-revenue-opens-malaysias-first-privately-operated-mm2h-one-stop-centre-at-trx/"),
    ]) + '</div>')

why = (
    section("WHY MALAYSIA", "A place for every kind of possibility",
        '<div class="inner-split"><div class="prose"><p>Malaysia brings together vibrant cities, many cultures, tropical landscapes and strong regional connections. For international families and professionals, everyday life can combine modern services with a welcoming sense of place.</p><p>STF Revenue helps clients consider the practical details of making a home here, from residency to property, schools, healthcare and relocation.</p><a class="inner-link" href="contact.html">Plan your move <span>→</span></a></div><img src="assets/kl-hero-reference.webp" alt="Kuala Lumpur skyline at sunset" loading="lazy"></div>')
    + section("DISCOVER THE COUNTRY", "Many ways to feel at home",
        cards([("Culture & community", "A multicultural society with a wide range of food, languages and traditions."),
               ("Connected cities", "Modern infrastructure and a strategic Southeast Asian location."),
               ("Family life", "Education, healthcare and neighbourhood choices for different needs."),
               ("Nature & travel", "From island coastlines to rainforests and historic towns.")]), "tinted")
    + section("PLACES TO EXPLORE", "From city energy to island calm",
        '<div class="place-grid"><div><img src="assets/kl-hero-reference.webp" alt="Kuala Lumpur" loading="lazy"><h3>Kuala Lumpur</h3></div><div><img src="assets/malaysia-family.webp" alt="Life in Malaysia" loading="lazy"><h3>Malaysia living</h3></div><div><img src="assets/property.webp" alt="Modern Malaysian residences" loading="lazy"><h3>Property & place</h3></div></div>')
)

updates = (
    section("THE LATEST", "Stories and conversations", '<p class="inner-lede">Follow STF Revenue’s news, practical guides and events in Malaysia and beyond.</p><div class="archive-grid"><!-- CMS_LATEST --></div>')
    + section("EXPLORE", "Choose what interests you", '<div class="detail-grid"><a class="detail-card update-choice" href="news.html"><span class="detail-number">01</span><h3>News & Insights</h3><p>Company updates and guides for planning life in Malaysia.</p><strong>Read the news →</strong></a><a class="detail-card update-choice" href="events.html"><span class="detail-number">02</span><h3>Events</h3><p>Meet the team at sessions, exhibitions and roadshows.</p><strong>Browse events →</strong></a></div>', "tinted")
)

faq = (
    section("FREQUENTLY ASKED QUESTIONS", "Answers for the next step",
        '<p class="inner-lede">These answers summarise topics covered on STF Revenue’s current FAQ and MM2H pages. Programme and property rules should be confirmed for your category and location.</p><div class="faq-list">'
        + ''.join(f'<details><summary>{q}</summary><p>{a}</p></details>' for q, a in [
            ("Do I need to purchase property under MM2H?", "Under the current three-tier and SEZ/SFZ frameworks, an eligible residential property purchase is generally required within the applicable timeline. Requirements differ for earlier MM2H holders and by category."),
            ("Can I rent instead of buying?", "The current programme’s property condition generally calls for a purchase rather than a rental. Ask STF Revenue to check the latest rule for your application category."),
            ("What should I check before placing a property deposit?", "Property ownership is governed by state rules. STF Revenue recommends obtaining local legal advice and confirming the applicable MM2H property conditions before paying a deposit."),
            ("Can I include family members?", "Eligible dependents may be included, subject to the current category rules and supporting documents."),
            ("What documents may need certification?", "Family documents and good-conduct records can require certified copies, translation or embassy attestation. The process depends on where each document was issued."),
            ("How does the application begin?", "Start with an eligibility review. STF Revenue can then guide document preparation, submission and the steps that follow conditional approval."),
            ("Does PVIP have different conditions?", "Yes. PVIP has its own eligibility, financial, participation and endorsement requirements. Ask for the current criteria before making a decision."),
        ]) + '</div>')
    + section("NEED A PERSONAL ANSWER?", "Let’s talk through your situation",
        '<p class="inner-lede">The right answer depends on your programme, family and property plans.</p><a class="inner-link" href="contact.html">Contact STF Revenue <span>→</span></a>', "tinted")
)

contact = section("CONTACT STF REVENUE", "A conversation is a good place to start",
    '<div class="contact-layout"><div class="contact-info"><h3>Visit or call our team</h3><p>Lot #UG,3A, Level Upper Ground<br>Menara Exchange 106, Lingkaran TRX<br>55188 Tun Razak Exchange, Kuala Lumpur</p><p><a href="tel:+60333412539">+603-3341 2539</a><br><a href="mailto:mm2h@stfgroup.com.my">mm2h@stfgroup.com.my</a></p><p>Contact our team to arrange a visit.</p><a class="inner-link" href="https://wa.link/96e3ii">WhatsApp the team <span>↗</span></a></div><form class="contact-form" id="contact-form" data-mailto><h3>Tell us about your plans</h3><label>Your name <input name="name" required autocomplete="name"></label><label>Email address <input name="email" type="email" required autocomplete="email"></label><label>Phone number <input name="phone" type="tel" autocomplete="tel"></label><label>Interested in <select name="interest"><option>MM2H</option><option>PVIP</option><option>Property & relocation</option><option>Business services</option><option>Other inquiry</option></select></label><label>Your message <textarea name="message" rows="5" required></textarea></label><button class="btn solid" type="submit">Open email draft →</button><p>This opens your email app with the details you entered. You can also email <a href="mailto:mm2h@stfgroup.com.my">mm2h@stfgroup.com.my</a> directly.</p></form></div>')

PAGES = {
 "about": ("About STF Revenue", "People first. Every step of the way.", "Meet the team and partner network helping international clients build a future in Malaysia.", "assets/office.webp", about),
 "mm2h": ("Malaysia My Second Home", "Make Malaysia your second home.", "Explore the MM2H programme and the support STF Revenue offers from eligibility to settlement.", "assets/malaysia-family.webp", mm2h),
 "pvip": ("Premium Visa Programme", "A wider view of what’s possible.", "Explore PVIP with guidance from an authorised Malaysian agency.", "assets/business.webp", pvip),
 "events": ("Our Events", "Good conversations begin here.", "Meet STF Revenue at private sessions, exhibitions and roadshows.", "assets/kl-hero-reference.webp", events),
 "news": ("News Update", "Stay close to what’s happening.", "Insights, programme guides and company news from STF Revenue.", "assets/office.webp", news),
 "updates": ("News & Events", "Stay connected to Malaysia.", "STF Revenue news, insights and events for your Malaysia journey.", "assets/kl-hero-reference.webp", updates),
 "why": ("Why Malaysia?", "A place to live well.", "Discover the culture, connectivity and everyday possibilities of Malaysia.", "assets/kl-hero-reference.webp", why),
 "faq": ("Frequently Asked Questions", "A clearer path starts with answers.", "Practical answers about MM2H, property and application planning.", "assets/consultation.webp", faq),
 "contact": ("Contact STF Revenue", "Let’s plan your next chapter.", "Tell us about your plans for Malaysia. Our team is here to help you take the next step.", "assets/office.webp", contact),
}

for key, (title, headline, deck, image, body) in PAGES.items():
    nav = '<a href="index.html">Home</a><a href="mm2h.html">MM2H</a><a href="pvip.html">PVIP</a><a href="about.html">About STF</a><a href="updates.html">News &amp; Events</a><a href="why-malaysia.html">Why Malaysia</a><a href="faq.html">FAQs</a>'
    contact_href = '#contact-form' if key == 'contact' else 'contact.html'
    html = f'''<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<!-- SEO_START -->
{seo_block(key)}
<!-- SEO_END -->
<link rel="preload" as="image" href="{image}" fetchpriority="high">
<!-- TRACKING_START -->
{tracking_head()}
<!-- TRACKING_END -->
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="styles.css?v=content-1"><link rel="stylesheet" href="subpages.css?v=content-1"></head>
<body data-page="{key}">{tracking_body()}<a class="skip-link" href="#main">Skip to content</a><header class="header" id="top"><a class="brand" href="index.html" aria-label="STF Revenue home"><img class="brand-logo" src="{LOGO}" alt="STF Revenue (MM2H) Sdn Bhd"></a><nav class="nav" id="main-nav" aria-label="Main navigation">{nav}</nav><span class="language">EN</span><a class="contact-button" href="contact.html">Contact Us</a><button class="menu-toggle" aria-label="Open menu" aria-expanded="false" aria-controls="main-nav"><span></span><span></span><span></span></button></header>
<main id="main"><section class="inner-hero" style="--hero-image:url('{image}')"><div class="inner-hero-copy"><p class="eyebrow">STF REVENUE <span></span></p><h1>{headline}</h1><p>{deck}</p><a class="btn solid" href="{contact_href}">Book a consultation <span>→</span></a></div></section>{body}<section class="inner-cta"><img class="inner-cta-flower" src="assets/hibiscus-photo.webp" alt="" aria-hidden="true" loading="lazy" decoding="async"><div><p class="eyebrow">YOUR MALAYSIA JOURNEY <span></span></p><h2>Let’s move forward, together.</h2><p>Speak with STF Revenue about the path that fits your plans.</p></div><a class="btn light" href="{contact_href}">Contact our team <span>→</span></a></section></main>
{FOOTER}<script src="site.js?v=content-1"></script><script src="subpages.js"></script></body></html>'''
    (ROOT / {"why": "why-malaysia"}.get(key, key)).with_suffix(".html").write_text(html)

build_site_seo()
