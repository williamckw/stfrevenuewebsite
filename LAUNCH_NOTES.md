# STF Revenue redesign: launch notes

## Implemented in this local build

- Seventeen redesigned top-level pages plus eighteen generated News and Events detail pages, with crawlable HTML links and one primary heading per page.
- A self-hosted PHP/SQLite News and Events admin with staff login, draft previews, gallery uploads, encrypted editorial records and reusable archive/detail formats. See `INTERNAL_ADMIN.md`.
- Unique page titles, descriptions, canonical URLs, Open Graph and X metadata, and truthful Organization/ProfessionalService, WebPage, and relevant Service JSON-LD.
- Local official logo and favicons, WebP photography, responsive hero images, image dimensions, lazy loading below the fold, and preloaded first-screen images.
- A photographic hibiscus integrated into the action band on every page, cropped at the edge and faded into the background. The contact button text now describes the action it actually opens.
- `sitemap.xml` and `robots.txt` use the live GitHub Pages preview address. Set `STF_PUBLIC_BASE_URL=https://stfrevenue.com.my/` for the future company-domain build.
- Google Analytics 4, Google Ads and Tag Manager have one configurable integration point in `site_settings.json`. Tracking is disabled until STF Revenue enters its own IDs. Contact, phone, email and WhatsApp clicks have event names; opening an email draft is tracked separately from a completed lead. See `SEO_SETUP.md`.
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

2. **Redirect legacy article and event URLs.** Eighteen News and Events detail pages are now generated in the redesign. Map each old WordPress URL to its new detail page before replacing the old site; some posts still include a link to their original announcement. Replacing WordPress without redirects would break old links and search traffic.
3. **Connect a real enquiry endpoint.** The current contact form opens an email draft; it does not confirm delivery. A form backend or CRM endpoint plus a success state is needed for reliable lead capture and Google Ads conversion measurement. A conversion ID alone is insufficient; the specific conversion label/action must also be configured.
4. **Enter and check tag destinations.** Add STF Revenue’s verified IDs to `site_settings.json` and rebuild. In Tag Assistant and the account dashboards, confirm that pageviews reach the intended GA4 property and Ads account without duplicates, and configure the desired conversion actions. See `SEO_SETUP.md`.
5. **Review business facts.** Confirm current MM2H/PVIP terms, office hours, company claims, event dates and all contact details with STF Revenue before publishing. Office hours were removed from this build because the current site and earlier mockup disagreed.
6. **Publish privacy information** appropriate to the final analytics, advertising and enquiry setup.
7. **Measure the deployed URL.** Run PageSpeed Insights for mobile and desktop after deployment, and verify actual Core Web Vitals, server compression, cache headers, redirects, indexability and structured data. A static source audit cannot certify a 100 score or search ranking.
8. **Submit the deployed sitemap** in Google Search Console and inspect the important URLs. It includes seventeen top-level pages and seventeen canonical editorial entries; one near-duplicate story is accessible but excluded from the sitemap.
9. **Deploy the internal editor.** GitHub Pages runs only the static preview; it cannot host the PHP login or database. Deploy the self-hosted bundle to PHP hosting, initialize a staff account, and confirm the public pages and admin over HTTPS. See `INTERNAL_ADMIN.md`.

## Content opportunities after launch

- Publish original, dated MM2H and PVIP guides with reviewed eligibility details, rather than relying only on short summaries.
- Add real team, office and event photography where available; several current layout images are conceptual.
- Expand the existing property, business setup and relocation pages with verified case studies and practical questions from clients.
- Maintain event and news archives, with their original article URLs and publication dates.
