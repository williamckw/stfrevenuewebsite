# STF Revenue News & Events editor

## Sign in and publish

1. Open [Pages CMS](https://app.pagescms.org/), sign in with the GitHub account that has access to `williamckw/stfrevenuewebsite`, and install/authorize the Pages CMS GitHub App for this repository.
2. Open the `stfrevenuewebsite` project. The **News & Insights** and **Events** collections are configured in `.pages.yml`.
3. Choose **New entry**, fill the ready-made fields, upload a cover photo, and write the body. New entries begin with **Keep as draft** on.
4. When reviewed, turn **Keep as draft** off and save. Pages CMS commits the JSON entry and image to GitHub. The GitHub Pages workflow builds the archives and detail page automatically.
5. Check the public [News & Events page](https://williamckw.github.io/stfrevenuewebsite/updates.html) after the deployment finishes.

The public GitHub Pages site has no password form. Login and editing are provided by Pages CMS using GitHub authorization; content remains in this repository. Only authorize accounts that should be able to publish.

## Editorial fields

Both collections have a headline, summary, publication date, cover photo, accessible photo description, formatted body, optional original source link, and draft control. Events also have start/end dates, time, venue, city and optional registration URL. Archive cards, detail layouts, metadata and sitemap entries are generated from the same entry.

For a new event, make sure the date and location match the public announcement. For an old event, keep the past date; the page remains as an archive. A draft is omitted from public pages and the sitemap.

Uploaded images go to `assets/uploads/`. The editor's media URL currently includes the GitHub Pages project prefix `/stfrevenuewebsite/`. If the finished site moves to `stfrevenue.com.my`, change `.pages.yml` `media.output` to `/assets/uploads` and update the site's canonical base/redirect plan before launch.

## Existing material

Legacy cards still link to their original pages on `stfrevenue.com.my`; full historical articles were not copied into this repo. The two seeded entries are short, attributed summaries based on the original STF Revenue announcements. Keep the original site or redirects active until every historical URL is accounted for.
