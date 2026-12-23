# STF Revenue redesign: launch notes

## Implemented in this local build

- Ten redesigned top-level pages plus generated News and Events detail pages, with crawlable HTML links and one primary heading per page.
- A GitHub-backed Pages CMS editorial schema for News and Events, with draft control, reusable archive/detail formats and a GitHub Actions publishing workflow. See `EDITOR_GUIDE.md`.
- Unique page titles, descriptions, canonical URLs, Open Graph and X metadata, and truthful Organization/ProfessionalService, WebPage, and relevant Service JSON-LD.
- Local official logo and favicons, WebP photography, responsive hero images, image dimensions, lazy loading below the fold, and preloaded first-screen images.
- A photographic hibiscus integrated into the action band on every page, cropped at the edge and faded into the background. The contact button text now describes the action it actually opens.
- `sitemap.xml` and `robots.txt` for the planned `https://stfrevenue.com.my/` deployment.
- Existing public-site Google tag `GT-WPTK7777`, Google Ads tag `AW-4447030903`, and Tag Manager container `GTM-M55KPXHM` are carried over. Contact, phone, email and WhatsApp clicks have GA event names; opening an email draft is tracked separately from a completed lead.
- No `meta keywords` tag or separate AI-search file was added: Google's search guidance does not use `meta keywords`, and AI search relies on accessible, useful page content and standard search foundations.

## Required before replacing the live site

1. **Preserve existing URLs.** The static pages use `.html` URLs. Configure permanent redirects from the current top-level slugs, or publish the redesign at the existing slugs and update canonical URLs and the sitemap. Verified current slugs:

   | Current URL path | Planned static path |
   | --- | --- |
   | `/about-stf-revenue-mm2h/` | `/about.html` |
   | `/mm2h/` | `/mm2h.html` |
   | `/pvip/` | `/pvip.html` |
   | `/our-events/` | `/events.html` |
   | `/new-updates/` | `/news.html` |
   | `/why-malaysia-for-mm2h-or-pvip/` | `/why-malaysia.html` |
   | `/faqs/` | `/faq.html` |
   | `/contact-us/` | `/contact.html` |

2. **Keep or migrate article and event detail URLs.** Most legacy Events and News cards still link to live WordPress articles. Two short example entries now have new detail pages, but full historical articles have not been migrated. Replacing WordPress without preserving old URLs would break existing links and search traffic.
3. **Connect a real enquiry endpoint.** The current contact form opens an email draft; it does not confirm delivery. A form backend or CRM endpoint plus a success state is needed for reliable lead capture and Google Ads conversion measurement. A conversion ID alone is insufficient; the specific conversion label/action must also be configured.
4. **Check tag destinations.** In Tag Assistant and the account dashboards, confirm the existing Google tag reaches the intended GA4 property and Ads account, check for duplicate pageviews from the Google tag and GTM, and configure the desired conversion actions. The public IDs were taken from the current site, but account settings are not visible from this repository.
5. **Review business facts.** Confirm current MM2H/PVIP terms, office hours, company claims, event dates and all contact details with STF Revenue before publishing. Office hours were removed from this build because the current site and earlier mockup disagreed.
6. **Publish privacy information** appropriate to the final analytics, advertising and enquiry setup.
7. **Measure the deployed URL.** Run PageSpeed Insights for mobile and desktop after deployment, and verify actual Core Web Vitals, server compression, cache headers, redirects, indexability and structured data. A static source audit cannot certify a 100 score or search ranking.
8. **Submit the deployed sitemap** in Google Search Console and inspect the important URLs. It now includes the ten top-level pages and published CMS entries.
9. **Activate the editor.** The GitHub Pages source is now GitHub Actions and the first build/deploy succeeded. Sign in to Pages CMS and grant its GitHub App access to this repository. Until that account authorization is completed, the publishing interface is not active. See `EDITOR_GUIDE.md`.

## Content opportunities after launch

- Publish original, dated MM2H and PVIP guides with reviewed eligibility details, rather than relying only on short summaries.
- Add real team, office and event photography where available; several current layout images are conceptual.
- Create useful pages for property, business setup and relocation if those are active services.
- Maintain event and news archives, with their original article URLs and publication dates.
