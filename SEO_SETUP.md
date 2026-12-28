# STF Revenue search and analytics setup

## What is ready

The generated public pages have individual titles and descriptions, canonical URLs, social sharing metadata, crawlable links, a sitemap, robots.txt, and JSON-LD describing the company, pages, services, and published articles or events. The templates use responsive WebP images, image dimensions, lazy loading below the first screen, and preloaded hero imagery. This is the technical foundation; search position and PageSpeed scores depend on the deployed site, content quality, competition, hosting, and actual user measurements.

The published redesign currently lives at `https://williamckw.github.io/stfrevenuewebsite/`, so its canonical URLs, sitemap and robots.txt use that address. `https://stfrevenue.com.my/` still serves the older site. When the redesign moves to the company domain, build it with `STF_PUBLIC_BASE_URL=https://stfrevenue.com.my/` and update the GitHub Pages deployment environment or final hosting accordingly. Preserve or redirect existing company-domain URLs before the switch. See `LAUNCH_NOTES.md`.

## Add Google IDs later

Edit `site_settings.json` in the source project:

```json
{
  "ga4_measurement_id": "G-XXXXXXXXXX",
  "google_ads_id": "AW-123456789",
  "google_tag_manager_id": "",
  "google_site_verification": ""
}
```

Use your actual IDs. For GA4, use the `G-` measurement ID from the correct web data stream. The Ads ID is optional. If you manage both through Google Tag Manager, fill only `google_tag_manager_id` with your `GTM-` container ID and configure GA4 and Ads inside that container. When a GTM ID is present, the build inserts GTM only, to avoid loading a direct Google tag as well. Blank IDs load no Google tracking script. `google_site_verification` accepts the content value of Search Console’s HTML meta tag.

Rebuild the public preview with `python3 publish_site.py`. For PHP hosting, run `python3 prepare_selfhost.py` to create a fresh deployment bundle; set `STF_PUBLIC_BASE_URL` to the final public address for that build. Do not replace an initialized `private/` database or encryption key on a live installation; deploy the new public files and application/template files while preserving live private data. Check `INTERNAL_ADMIN.md` for the admin deployment process.

After publishing on the final domain, verify the site in Search Console, submit `https://stfrevenue.com.my/sitemap.xml`, inspect key URLs, and check GA4 Realtime and Google Tag Assistant. Configure and test specific Ads conversions separately; an Ads ID alone does not define a lead conversion. Add the appropriate privacy and consent information for the final tracking setup.

## Search and speed checks at launch

1. Confirm the canonical URLs, sitemap, redirects, and article URLs all resolve on the final domain.
2. Use Google Search Console URL Inspection for the home, MM2H, PVIP, News & Events, and representative article pages.
3. Validate JSON-LD with Google’s Rich Results Test or Schema Markup Validator. Structured data can clarify page meaning but does not guarantee a rich result.
4. Run PageSpeed Insights on the **deployed** home, service, archive, and article pages on mobile and desktop. Fix measured issues, especially largest image loading, layout shift, server response, and third-party scripts. A score of 100 cannot be guaranteed before measuring the production hosting.
5. Keep publishing accurate, original, dated content that answers actual client questions. Google does not use a `meta keywords` tag, and its AI search features rely on the same accessible, useful content and sound technical SEO.

Google references: [SEO Starter Guide](https://developers.google.com/search/docs/fundamentals/seo-starter-guide), [structured data](https://developers.google.com/search/docs/appearance/structured-data/intro-structured-data), [AI search guidance](https://developers.google.com/search/docs/fundamentals/ai-optimization-guide), [GA4 installation](https://support.google.com/analytics/answer/14183469), [PageSpeed Insights](https://developers.google.com/speed/docs/insights/v5/about).
