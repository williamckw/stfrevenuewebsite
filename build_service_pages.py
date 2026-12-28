"""Build the STF service and practical-guide pages in the approved site theme."""

from html import escape
from pathlib import Path

from seo_site import PAGES, seo_block, tracking_body, tracking_head

ROOT = Path(__file__).parent
ABOUT = (ROOT / "about.html").read_text()
BODY_HEADER = ABOUT.split('<body class="content-upgrade" data-page="about">', 1)[1].split('<main id="main">', 1)[0]
FOOTER = ABOUT.split('</main>\n', 1)[1]


def section(label, title, content, tinted=False):
    shade = " tinted" if tinted else ""
    return (f'<section class="inner-section{shade}"><div class="inner-wrap">'
            f'<p class="eyebrow red">{label}<span></span></p><h2>{title}</h2>{content}</div></section>')


def cards(items, class_name="info-strip"):
    return f'<div class="{class_name}">' + "".join(
        f'<article><h3>{title}</h3><p>{copy}</p></article>' for title, copy in items
    ) + '</div>'


def checklist(items):
    return '<ul class="plain-checks">' + ''.join(f'<li>{item}</li>' for item in items) + '</ul>'


def split(copy, image, alt):
    width, height = {
        "mockup-property-hero.webp": (1500, 844),
        "mockup-business-connections.webp": (1440, 810),
        "mockup-arrival-family-pet.webp": (1200, 676),
        "mockup-after-property-interior.webp": (1200, 676),
        "business.webp": (1122, 1402),
        "malaysia-family.webp": (1122, 1402),
        "posts/1103-cover.webp": (1200, 1200),
    }[image]
    return (f'<div class="inner-split"><div class="prose">{copy}</div>'
            f'<img src="assets/{image}" alt="{alt}" width="{width}" height="{height}" '
            'loading="lazy" decoding="async"></div>')


def related(items):
    return '<div class="related-grid">' + ''.join(
        f'<a href="{href}"><span>{label}</span><strong>{title}</strong><span aria-hidden="true">↗</span></a>'
        for href, label, title in items
    ) + '</div>'


MM2H_SOURCE = 'https://www.mm2h.gov.my/category/overview/'
PVIP_FAQ = 'https://imigresen-online.imi.gov.my/eservices/doc/FAQ_PVIP.pdf'
PVIP_TERMS = 'https://imigresen-online.imi.gov.my/eservices/doc/TERMS__CONDITIONS.pdf'


PAGES_CONTENT = {
    "services": {
        "hero": ("ONE CONNECTED STARTING POINT", "Support for the whole Malaysia plan.",
                 "Explore the services that may matter before you apply, invest, build a business or move. STF helps clarify the sequence and coordinate the right people for each step."),
        "image": "office.webp",
        "body": (
            section("FIND YOUR PATH", "Start with the decision in front of you",
                    '<p class="inner-lede">A residency pass, property purchase and business plan each have different requirements. Choose the route that matches your goal; the related support can follow.</p>' +
                    related([("mm2h.html", "01 · LIVE", "Malaysia My Second Home"),
                             ("pvip.html", "02 · LIVE & WORK", "Premium Visa Programme"),
                             ("investment.html", "03 · INVEST", "Property & investment"),
                             ("business-expansion.html", "04 · BUILD", "Business expansion")]))
            + section("SEVEN SERVICE AREAS", "What STF can help you plan",
                      cards([("MM2H & PVIP", "Compare eligibility, prepare an application and plan the obligations that follow approval."),
                             ("Company incorporation", "Identify the proposed structure and the company-secretarial steps required to establish it."),
                             ("Licensing & regulation", "Map activity-specific approvals and engage the relevant licensed professionals or authorities."),
                             ("Halal & business development", "Plan certification readiness and identify useful industry or market introductions."),
                             ("Property & investment", "Consider location, purchase process and due diligence for residential or business premises."),
                             ("Banking & insurance", "Identify accounts, cover and documentation to discuss with the relevant providers."),
                             ("Relocation & pets", "Coordinate housing, schools, healthcare, transport and pet-entry questions before arrival.")], "service-grid") +
                      '<p class="source-note">STF coordinates project planning and relevant introductions. Legal, tax, investment, medical and other regulated advice is provided by the appropriately qualified party.</p>', True)
            + section("EXPLORE IN DEPTH", "The right detail for your next step",
                      related([("compare-mm2h-pvip.html", "RESIDENCY", "Compare MM2H & PVIP"),
                               ("investment.html", "PROPERTY", "Plan a purchase"),
                               ("business-expansion.html", "BUSINESS", "Establish operations"),
                               ("relocation.html", "ARRIVAL", "Settle in Malaysia"),
                               ("ecosystem.html", "NETWORK", "See how support connects"),
                               ("buying-a-car.html", "PRACTICAL GUIDE", "Buying a car")]))
        ),
        "cta": "Tell us what you are planning.",
        "cta_copy": "Share the goal first. STF can explain which programme, service or specialist may be relevant."
    },
    "compare": {
        "hero": ("PROGRAMME COMPARISON", "MM2H or PVIP? Start with the difference.",
                 "Both can support a longer presence in Malaysia, but they differ in financial commitments, activities and property rules."),
        "image": "mockup-neighborhood-life.webp",
        "body": (
            section("AT A GLANCE", "Compare the commitments before choosing",
                    '<p class="inner-lede">This is a planning overview, not an eligibility decision. MM2H has four categories; the MM2H column shows the range across them.</p>'
                    '<div class="table-scroll" role="region" aria-label="MM2H and PVIP comparison" tabindex="0"><table class="programme-table"><thead><tr><th scope="col">Question</th><th scope="col">MM2H</th><th scope="col">PVIP</th></tr></thead><tbody>'
                    '<tr><th scope="row">Best starting point</th><td>Longer-term family or lifestyle residence under a chosen category.</td><td>Long-term residence with employment, business and investment possibilities.</td></tr>'
                    '<tr><th scope="row">Programme term</th><td>Silver 5 years; Gold 15; Platinum 20; SEZ/SFZ 10. Renewable subject to rules.</td><td>Approval up to 20 years, endorsed in four five-year stages.</td></tr>'
                    '<tr><th scope="row">Fixed deposit</th><td>USD32,000–USD1 million, depending on category and SEZ/SFZ age.</td><td>RM1 million with a licensed Malaysian bank.</td></tr>'
                    '<tr><th scope="row">Income</th><td>No separate monthly offshore-income test under the current categories.</td><td>Income test of RM40,000 monthly or RM480,000 annually; confirm accepted evidence.</td></tr>'
                    '<tr><th scope="row">Property</th><td>Qualifying residence purchase after approval; threshold depends on category.</td><td>Property purchase permitted but not an MM2H-style compulsory programme condition.</td></tr>'
                    '<tr><th scope="row">Government fees</th><td>One-off participating fee starts at RM1,000 and varies by category; other charges are separate.</td><td>RM200,000 principal participation fee, plus dependant and annual pass charges.</td></tr>'
                    '<tr><th scope="row">STF fee</th><td>STF application fee quoted separately from government charges, deposit and property.</td><td>Request a separate written quotation for STF service scope.</td></tr>'
                    '<tr><th scope="row">Family</th><td>Eligible spouse, children, parents and parents-in-law subject to category rules.</td><td>Eligible family members subject to Immigration rules and dependant fees.</td></tr>'
                    '<tr><th scope="row">Work &amp; business</th><td>Platinum has relevant privileges subject to law; other categories generally require another pass.</td><td>Employment and legal business activity permitted, subject to other approvals.</td></tr>'
                    '<tr><th scope="row">Annual stay</th><td>90 cumulative days for participants below 50; family presence may count under stated rules.</td><td>No minimum stay in the official PVIP FAQ.</td></tr>'
                    '</tbody></table></div><p class="source-note">Programme facts checked against the <a href="'+MM2H_SOURCE+'">official MM2H category overview</a>, <a href="'+PVIP_FAQ+'">Immigration PVIP FAQ</a> and <a href="'+PVIP_TERMS+'">PVIP terms</a>. Confirm the current terms and a written STF fee breakdown before applying.</p>')
            + section("HOW TO DECIDE", "Three questions that narrow the choice",
                      cards([("What will you do?", "Clarify whether your goal is residence, employment, active business, property or a combination."),
                             ("What will you commit?", "Compare the deposit, government and STF fees, property obligation and dependant costs separately."),
                             ("Who is moving?", "Check each family member's eligibility, documents and endorsement or renewal timeline.")]), True)
            + section("THE NEXT STEP", "Explore the full programme details",
                      related([("mm2h.html", "MM2H", "Explore all four categories"),
                               ("pvip.html", "PVIP", "Review eligibility and costs"),
                               ("contact.html", "PERSONAL REVIEW", "Ask STF about your situation")]))
        ),
        "cta": "Not sure which route fits?",
        "cta_copy": "Tell us your intended activities, family details and timeline for a focused comparison."
    },
    "investment": {
        "hero": ("PROPERTY & INVESTMENT", "Plan the purchase. Understand what follows.",
                 "A Malaysian property decision involves more than the viewing. Compare the location, ownership rules, financing, legal steps and the practical work after completion."),
        "image": "mockup-property-hero.webp",
        "body": (
            section("WHERE TO BEGIN", "Property for the life or business you plan",
                    split('<p>STF helps clients frame their intended use, location and timing before they engage developers, agents, lawyers, banks or other specialists.</p><p>A home under MM2H has programme conditions. Commercial and industrial premises have different ownership, zoning, licensing and operating considerations. Treat each as a separate decision.</p><a class="inner-link" href="contact.html">Discuss a property plan <span>→</span></a>',
                          'mockup-after-property-interior.webp', 'Illustrative interior of a Malaysian residence'))
            + section("PROPERTY ROUTES", "What are you looking for?",
                      cards([("Residential home", "Compare neighbourhoods, school access, building management and the state acquisition rules relevant to a foreign purchaser."),
                             ("Commercial premises", "Check use, tenancy, location, operating costs and whether the planned activity requires additional approvals."),
                             ("Industrial or factory space", "Review zoning, utilities, logistics, environmental requirements and manufacturing approvals with qualified advisers.")]), True)
            + section("THE PURCHASE PATH", "From shortlist to handover",
                      '<div class="step-ribbon"><span><small>01 · FRAME</small>Purpose &amp; budget</span><span><small>02 · CHECK</small>Title, rules &amp; finance</span><span><small>03 · COMPLETE</small>Legal purchase process</span><span><small>04 · SETTLE</small>Insurance, utilities &amp; management</span></div>'
                      '<p class="inner-lede">Ask for independent legal and financial advice on ownership, tax, financing and contract terms. A residency pass does not replace these checks.</p>'
                      + related([("mm2h.html", "RESIDENCY", "MM2H property conditions"),
                                 ("relocation.html", "AFTER PURCHASE", "Getting ready to move")]))
        ),
        "cta": "Make the next decision with context.",
        "cta_copy": "Share your property goal and STF can help identify the relevant process and specialists."
    },
    "business": {
        "hero": ("BUSINESS EXPANSION", "Build your Malaysia operation with a clear sequence.",
                 "Company setup is one step. Licences, premises, people, banking, market fit and specialist approvals determine what follows."),
        "image": "mockup-business-connections.webp",
        "body": (
            section("START WITH THE BUSINESS MODEL", "What will the company do in Malaysia?",
                    split('<p>STF can help an international founder or company organise the initial questions: activity, ownership, location, operating model, people and expected timeline.</p><p>From there, STF coordinates introductions and project conversations with the relevant company, legal, tax, licensing or industry specialists. The required approvals depend on the actual activity.</p><a class="inner-link" href="contact.html">Discuss a business project <span>→</span></a>',
                          'business.webp', 'Illustrative business consultation'))
            + section("SERVICE AREAS", "The work behind establishment and growth",
                      cards([("Company incorporation", "Plan entity structure, shareholder questions, secretarial work and the registration sequence."),
                             ("Licensing &amp; regulation", "Identify sector-specific licences, professional advice and the relevant authority process."),
                             ("Manufacturing setup", "Review site, utilities, workforce, regulatory and operating requirements before committing to a facility."),
                             ("Halal certification support", "Map documentation and readiness steps, then engage the relevant certification specialists and official process."),
                             ("Business matching", "Define the introduction you need and the commercial questions to discuss directly with a potential counterparty."),
                             ("Industrial property", "Compare factories and business premises alongside zoning, lease, purchase and approval checks.")], "service-grid"), True)
            + section("A WORKABLE SEQUENCE", "Move from idea to operation",
                      '<div class="step-ribbon"><span><small>01 · DISCOVER</small>Define activities</span><span><small>02 · STRUCTURE</small>Choose the route</span><span><small>03 · VERIFY</small>Check licences &amp; premises</span><span><small>04 · CONNECT</small>Engage specialists</span></div>'
                      '<p class="source-note">STF can coordinate relevant project introductions and clarify questions for professionals. An introduction does not guarantee a licence, certification, investment or government approval.</p>'
                      + related([("investment.html", "PROPERTY", "Explore business premises"),
                                 ("ecosystem.html", "NETWORK", "See the support ecosystem")]))
        ),
        "cta": "Tell us what you want to establish.",
        "cta_copy": "Bring the business activity, preferred market and timeline. We can map the next conversations."
    },
    "relocation": {
        "hero": ("LIFESTYLE & RELOCATION", "Make the move feel manageable.",
                 "Plan the everyday steps alongside the pass or purchase: where you will live, how your family will settle and what needs arranging before arrival."),
        "image": "mockup-arrival-family-pet.webp",
        "body": (
            section("BEFORE ARRIVAL", "A practical plan for people, home and timing",
                    split('<p>Start with your expected arrival date, family members, housing needs and the documents each service provider may request. Some steps can begin before travel; others depend on approval or being in Malaysia.</p><p>STF helps identify the sequence and connect you to relevant local providers where a specialist service is needed.</p>',
                          'malaysia-family.webp', 'Illustrative family life in Malaysia'))
            + section("SETTLING-IN CHECKLIST", "The details that shape daily life",
                      cards([("Banking &amp; insurance", "Ask providers about account-opening documents and cover suitable for your family, home or vehicle."),
                             ("Housing &amp; utilities", "Plan tenancy or purchase, handover, internet, utilities and building management."),
                             ("Schools &amp; healthcare", "Shortlist options early and check admissions, records, appointments and location."),
                             ("Transport", "Compare a new or used car, temporary transport and the licence rules relevant to you."),
                             ("Bringing pets", "Check current entry permission, health documents, transport and pet-friendly accommodation before booking."),
                             ("Ongoing support", "Keep renewal dates, insurance, home maintenance and key contacts in one place.")], "service-grid"), True)
            + section("YOUR FIRST WEEKS", "A simple arrival sequence",
                      '<div class="step-ribbon"><span><small>BEFORE TRAVEL</small>Documents &amp; bookings</span><span><small>ON ARRIVAL</small>Pass and home steps</span><span><small>FIRST MONTH</small>Banking, care &amp; school</span><span><small>ONGOING</small>Transport &amp; renewals</span></div>'
                      + related([("buying-a-car.html", "TRANSPORT", "Buying a car in Malaysia"),
                                 ("why-malaysia.html", "LIFESTYLE", "Explore life in Malaysia"),
                                 ("faq.html", "ANSWERS", "Relocation questions")]))
        ),
        "cta": "Plan your arrival around real life.",
        "cta_copy": "Tell STF who is moving, when and what you have already arranged."
    },
    "ecosystem": {
        "hero": ("OUR CONNECTED ECOSYSTEM", "The right expertise for each step.",
                 "STF brings residency planning together with relevant business, property and everyday-life conversations, while each specialist remains responsible for their own work."),
        "image": "office-home.webp",
        "body": (
            section("HOW IT WORKS", "One starting point. A relevant introduction.",
                    split('<p>Clients often need several kinds of support at different stages. STF begins with the project goal, explains what its team can coordinate, then identifies which qualified provider or organisation should handle the next question.</p><p>The scope of any engagement, professional advice and fees should be agreed directly and in writing with the relevant party.</p>',
                          'assets/posts/1103-cover.webp'.removeprefix('assets/'), 'Photograph from the STF Revenue TRX one-stop centre opening'))
            + section("SIX CONNECTIONS", "Support around the wider plan",
                      cards([("Institutional engagement", "Understand the applicable official channels and requirements; no approval can be guaranteed."),
                             ("Banking &amp; financial services", "Discuss account, deposit, financing or insurance questions with the relevant provider."),
                             ("Industry &amp; business", "Explore market, licensing, certification and commercial introductions."),
                             ("Property &amp; investment", "Connect project goals to property, legal and due-diligence specialists."),
                             ("Healthcare, education &amp; lifestyle", "Plan the providers and services a family may need after arrival."),
                             ("International connections", "Frame cross-border business and relocation needs before seeking counterparties.")], "service-grid"), True)
            + section("PROJECT COLLABORATIONS", "Organisations connected through STF activities",
                      '<p class="inner-lede">These organisations were presented in STF collaboration material. A logo here records that connection; it does not mean every service is offered by STF or that an organisation endorses an individual application.</p>'
                      '<div class="logo-grid">'
                      '<a href="https://mybha.org/"><img src="assets/partners/mybha.png" alt="MyBHA" loading="lazy"></a>'
                      '<a href="https://www.napei.org.my/"><img src="assets/partners/napei.png" alt="NAPEI Malaysia" loading="lazy"></a>'
                      '<a href="https://www.acp-agency.com/"><img src="assets/partners/acp-text.png" alt="ACP Agency" loading="lazy"></a>'
                      '<a href="https://www.taxman.com.my/"><img src="assets/partners/taxman.png" alt="Taxman Malaysia" loading="lazy"></a>'
                      '<a href="https://www.batikair.com.my/"><img src="assets/partners/batik.png" alt="Batik Air Malaysia" loading="lazy"></a>'
                      '<a href="https://rivertreegroup.com.my/"><img src="assets/partners/rivertree.png" alt="Rivertree Group" loading="lazy"></a>'
                      '<a href="https://www.affinalways.com/"><img src="assets/partners/affin-color.png" alt="AFFIN Bank" loading="lazy"></a>'
                      '<a href="https://micamalaysia.com.my/"><img src="assets/partners/mica.png" alt="MICA" loading="lazy"></a>'
                      '<a href="https://www.onecare.store/"><img src="assets/partners/onecare.jpg" alt="OneCare Wellness" loading="lazy"></a>'
                      '<a href="https://shinassociates.com.my/"><img src="assets/partners/shin.png" alt="Shin Associates" loading="lazy"></a>'
                      '</div><p class="source-note">For the full STF story, see the <a href="news/wp-1103.html">TRX one-stop centre opening</a>. Relationship and service scope should be confirmed for each project.</p>')
        ),
        "cta": "Build the right project team.",
        "cta_copy": "Explain your goal and STF can identify where a specialist conversation may help."
    },
    "car": {
        "hero": ("PRACTICAL GUIDE", "Buying a car in Malaysia: what comes next?",
                 "New, used and imported cars follow different routes. Start with the ownership, insurance, registration and driving questions before committing."),
        "image": "mockup-car-street.webp",
        "body": (
            section("CHOOSE A ROUTE", "New, used or imported?",
                    cards([("Buy new", "Ask the seller what is included in registration, warranty, insurance and the quoted on-road price."),
                           ("Buy used", "Check ownership, finance or claims, required inspection, transfer documents and condition before payment."),
                           ("Bring your vehicle", "Check whether an import permit, Customs duties, inspection and registration are possible before shipping.")]), True)
            + section("THE EVERYDAY COST", "Budget beyond the purchase price",
                      checklist(["Insurance cover and any excess or exclusions", "Road tax and annual renewal", "Inspection or ownership-transfer costs where applicable", "Parking, tolls, fuel and maintenance", "Financing terms if a lender accepts the application"])
                      + '<p class="inner-lede">Bank financing and licence eligibility depend on the applicant and provider. Do not assume an MM2H or PVIP pass guarantees a loan or a tax-free vehicle purchase.</p>')
            + section("BEFORE YOU DRIVE", "Check the official route for your situation",
                      '<div class="step-ribbon"><span><small>IDENTITY</small>Passport &amp; pass</span><span><small>OWNERSHIP</small>Seller &amp; transfer</span><span><small>VEHICLE</small>Insurance &amp; road tax</span><span><small>DRIVER</small>Valid licence route</span></div>'
                      '<p class="source-note">Official starting points: <a href="https://www.jpj.gov.my/en/guide-to-voluntary-transfer-of-ownership/">JPJ ownership transfer guide</a> and <a href="https://www.miti.gov.my/ap">MITI import-permit information</a>. Driving-licence conversion rules differ by category and can change; confirm with JPJ before driving. Vehicle import permissions and any tax treatment require separate current checks.</p>'
                      + related([("relocation.html", "SETTLING IN", "Plan transport with your move"),
                                 ("contact.html", "YOUR SITUATION", "Ask STF about next steps")]))
        ),
        "cta": "Plan transport before you arrive.",
        "cta_copy": "Tell us whether you are buying, leasing or bringing a car, and what stage your move has reached."
    },
}


def build(key, data):
    path = PAGES[key][0]
    label, headline, deck = data["hero"]
    image = data["image"]
    mobile_image = {
        "office.webp": "office-hero-mobile.webp",
        "mockup-neighborhood-life.webp": "mockup-neighborhood-life-hero-mobile.webp",
        "mockup-property-hero.webp": "mockup-property-hero-mobile.webp",
        "mockup-business-connections.webp": "mockup-business-connections-hero-mobile.webp",
        "mockup-arrival-family-pet.webp": "mockup-arrival-family-pet-hero-mobile.webp",
        "office-home.webp": "office-home-hero-mobile.webp",
        "mockup-car-street.webp": "mockup-car-street-hero-mobile.webp",
    }[image]
    hero = (f'<section class="inner-hero has-mobile-hero" style="--hero-image:url(\'assets/{image}\');--hero-image-mobile:url(\'assets/{mobile_image}\')">'
            f'<div class="inner-hero-copy"><p class="eyebrow">{label} <span></span></p>'
            f'<h1>{headline}</h1><p>{deck}</p>'
            '<a class="btn solid" href="contact.html">Book a consultation <span>→</span></a></div></section>')
    cta = (f'<section class="inner-cta"><img class="inner-cta-flower" src="assets/hibiscus-photo.webp" '
           f'alt="" aria-hidden="true" loading="lazy" decoding="async" width="900" height="822">'
           f'<div><p class="eyebrow">YOUR MALAYSIA JOURNEY <span></span></p><h2>{data["cta"]}</h2>'
           f'<p>{data["cta_copy"]}</p></div><a class="btn light" href="contact.html">Contact our team <span>→</span></a></section>')
    head = (f'<!doctype html>\n<html lang="en"><head><meta charset="utf-8">'
            f'<meta name="viewport" content="width=device-width,initial-scale=1">\n'
            f'<!-- SEO_START -->\n{seo_block(key)}\n<!-- SEO_END -->\n'
            f'<link rel="preload" as="image" href="assets/{mobile_image}" media="(max-width: 540px)" fetchpriority="high">\n'
            f'<link rel="preload" as="image" href="assets/{image}" media="(min-width: 541px)" fetchpriority="high">\n'
            f'<!-- TRACKING_START -->\n{tracking_head()}\n<!-- TRACKING_END -->\n'
            '<link rel="preload" href="assets/fonts/cormorant-latin.woff2" as="font" type="font/woff2" crossorigin>'
            '<link rel="preload" href="assets/fonts/inter-latin.woff2" as="font" type="font/woff2" crossorigin>'
            '<link rel="stylesheet" href="styles.css?v=perf-2">'
            '<link rel="stylesheet" href="subpages.css?v=chrome-10"></head>\n')
    output = (head + f'<body class="content-upgrade service-page" data-page="{escape(key)}">'
              + tracking_body() + BODY_HEADER + '<main id="main">' + hero + data["body"] + cta
              + '</main>\n' + FOOTER)
    (ROOT / path).write_text(output)


if __name__ == "__main__":
    for page_key, content in PAGES_CONTENT.items():
        build(page_key, content)
