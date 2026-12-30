# STF Revenue Post Admin

This is an STF Revenue PHP application. Staff log in at `/post-admin/`; no hosted CMS or third-party sign-in is involved. It stores stories and events in a private SQLite database, generates the public archive/detail pages, and offers a private preview for drafts. The admin has separate News and Events management views. The public `updates.html` page brings every post together with All, News and Events filters, search, sort controls and 12-post pages.

The Post Admin interface has **English, Bahasa Malaysia and Simplified Chinese** controls on the login screen and every signed-in screen. The selected interface language is remembered in that browser. Switching it does not reload the editor or change a post's title, article text, categories or saved content. Staff may write posts in their chosen language, but the interface switch does not automatically translate a post into three public editions. Account notification emails remain in English.

## Hosting requirements

- A PHP 8.1+ server with `pdo_sqlite`, `sodium`, `gd`, `fileinfo`, and Argon2id password support enabled.
- HTTPS for the entire site. The admin rejects ordinary HTTP requests; localhost is allowed only for local testing.
- A document root you can set to the bundle's `public/` directory. The sibling `private/` directory must **never** be web accessible.
- Write permission for PHP to `private/`, `private/sessions/`, `private/uploads/`, `public/news/`, `public/events/`, `public/assets/uploads/`, and the public archive/sitemap files.
- An STF controlled SMTP account for staff notifications. Until its settings are available, localhost writes private email previews instead of sending messages.

GitHub Pages cannot run PHP or an authenticated database application. It remains a static preview of the source repository until the public site is deployed to PHP hosting. Posts made through this admin appear directly on the PHP-hosted website, not on the GitHub Pages preview. [GitHub Pages hosting limitation](https://docs.github.com/en/pages/getting-started-with-github-pages/creating-a-github-pages-site).

## Prepare and install

1. From the repository, run `python3 prepare_selfhost.py`. It creates `selfhost_bundle/public/` and `selfhost_bundle/private/` with the website, admin, templates and the 18 imported News and Events entries. Set `STF_BUNDLE_OUTPUT` to another directory when an initialized local bundle already exists.
2. Upload the bundle so **only** `public/` is the web document root. On cPanel, its contents can go in `public_html/`, with `private/` next to `public_html/`. Do not upload the entire repository into the web root.
3. On the server, run `php private/setup.php` in a terminal. This creates the initial `postadmin` administrator and prompts for a strong password. It creates the encrypted database, imports the 18 entries and publishes them. Create later staff accounts in **Profile → Staff users**.
4. Open `https://YOUR-DOMAIN/post-admin/` and sign in. Use **New post**, then choose **Post a story** or **Post an event**. Save as a draft, open **Preview page**, then change status to Published when ready. The old `/admin/` address redirects to Post Admin.
5. Point the domain to the PHP host only after the public site and admin work over HTTPS. Preserve or redirect the old WordPress URLs as described in `LAUNCH_NOTES.md`.

Do not run `prepare_selfhost.py` over an initialized bundle: it refuses to overwrite a private database. On updates, back up `private/content.sqlite`, `private/key.bin` and `private/uploads/` together, then update application code and public templates without replacing those files. Losing the key makes encrypted entries and images unreadable.

## Content format

### Quick posting flow

1. Sign in at `/post-admin/`, choose **New post**, then select a story or event. News and Events have separate management lists.
2. Add a title, short summary and date. The **Featured image** is a private Post Admin thumbnail. A separate **Public story cover** is optional and appears on the website. Write the article in the first text block.
3. Use **Preview page** to check the layout without saving or publishing. Use **Save draft** to keep it private, or **Publish post** to make it visible on the PHP-hosted website.
4. Open **More actions & activity** beside an existing post to duplicate it or review its author history. Use **Add photos, gallery, details or buttons** only when the article needs extra sections.

Each entry has a headline, short summary and publication date. The page editor uses ordered blocks: text, a single image, a gallery, a text details list, or a custom button. Add, remove and move blocks to build the page. A single image can be small, medium or full article width and aligned left, centre or right; a gallery can use two or three columns and contain up to 20 images. Images are optional, and published images open in an in-page lightbox. Each button has editable text, appearance, icon and full link. A WhatsApp button accepts a prefilled message; when left empty, the post title is used. An optional expiry time in Malaysia time disables the button after that moment. The cover image can also be hidden on the detail page. News can have up to eight categories: type a category and press Enter to add the next one. Events can add dates, time, venue, location and registration link. The standard event detail strip can be hidden when the author wants to place those details in a text Details block instead. A draft is absent from the public pages and sitemap; its preview requires a staff session.

The archive cover has a fixed **1200 × 750 pixel (16:10)** format. Upload a JPEG, PNG or WebP up to 8 MB, then drag to pan and use the zoom slider to frame it. The server validates the file and makes a 1200 × 750 WebP cover, trying progressively smaller quality settings toward a 230 KB target. The uncropped article image is separately resized to at most 1600 pixels on its longest side and converted to WebP toward a 480 KB target. These are targets, not absolute limits: very detailed images can remain larger at the minimum quality setting. Use a source image at least 1200 × 750 pixels for the sharpest cover.

The separate private featured image is also converted to a 1200 × 750 WebP thumbnail, encrypted in `private/uploads/`, and served only through an authenticated Post Admin URL. It is not copied into public files, article markup, public cards, metadata or the sitemap. For older imported entries without a private featured image, the admin list uses the existing public cover as a thumbnail. Public posts with no public cover display a text card and omit the article cover.

The floating **Preview** button opens the current form in a new tab without saving or publishing it. Saving records the signed-in username and a recent activity history in the private dashboard; these details do not appear on the public post. The dashboard also marks older imported posts as Imported.

### Saved versions and administrator review

Each edit keeps an encrypted copy of the previous post in the private database. An administrator can open **More actions & activity → Saved versions**, review an earlier version in a private preview, and restore it. Restoring keeps the former current version as another saved version, so the decision can be reversed. Restoring a draft also makes the post a draft again; check its public status after restoration.

If a save or publication fails unexpectedly, Post Admin creates an **Issues needing attention** alert on the administrator dashboard. It also attempts to email every approved administrator whose profile has an address when STF SMTP is configured. The alert does not restore content automatically. An administrator should inspect the post, its saved versions and the public page, resolve the underlying error, then restore or republish as needed and mark the alert reviewed. Without SMTP settings or an administrator email address, the dashboard alert remains available but no email can be delivered.

During publication, the application temporarily keeps private copies of the public files it changes. If the publish step fails, it restores those files before reporting the error. If even that restoration fails, it keeps the rollback copies in `private/publish-rollback-*` and writes their location to the PHP error log for server-operator recovery. These temporary copies do not replace regular, off-server backups of the database, encryption key and private uploads.

Use **Duplicate** beside an existing story or event to copy its layout and content into a new private draft. Edit the copy, save, preview and publish it. Older posts continue to display through their original body and gallery data; opening one in the editor converts those fields into editable blocks when it is next saved.

The **Cover presentation** setting keeps portrait posters fully visible, with event details below the image. Choose Automatic for new uploads, or select Wide photo, Square artwork, or Portrait poster when you want to control the layout. Gallery images also display without cropping.

Text blocks accept paragraphs, `##` headings, `-` list items, `**bold**`, `*italics*`, and `[link text](https://example.com)`. HTML entered into text or details is escaped.

## Security model

### Staff users

- **Administrator:** posts, Profile, staff approvals, suspension, role changes and temporary password resets.
- **Editor:** posts and their own Profile. Editors cannot manage staff users.
- **Profile:** every staff member can view their account, update their notification email and change their password. Administrators also see **Staff users** on the same page. The logout icon in the header ends the session.
- Administrators create staff accounts as **pending** with a temporary password, then explicitly approve them. There is no public registration. Pending and suspended users cannot sign in. New users must set their own password at first sign-in.
- Add each staff member's email in **Profile → Staff users**. Approval immediately permits sign-in and triggers a one-time access notification. The email contains the Post Admin link and username, never the temporary password. Share that password through a private channel. No email verification link or login code is required. An administrator can update the notification address or resend the access email from the staff controls. A password reset also sends a notice.
- Staff controls record who created each account, the latest sign-in and recent account changes. Existing staff accounts are migrated as active editors; the original `postadmin` account becomes an administrator. Active sessions are invalidated when an account is suspended, its role changes or its password is reset.
- To recover an administrator password on the server, run `php private/setup.php postadmin` and set a new password. Protect server access and the private database backup.

- Passwords are one-way hashed with Argon2id. Older hashes are upgraded on successful sign-in. They are never stored in readable or reversibly encrypted form.
- Editorial records, including drafts, are encrypted in SQLite with libsodium Secretbox. Uploaded images are also encrypted outside the web root until an entry is published. The key, database and draft images are excluded from Git.
- Saved post versions and notification email addresses use the same encryption. A keyed lookup allows the application to reject duplicate email addresses without storing a readable copy. Account names and security alert metadata remain in the private database; keep that database and its backups restricted to server operators. Do not upload the `private/` directory into the web root.
- Staff sessions use server-side storage, regenerated IDs after login, `HttpOnly` and `SameSite=Strict` cookies, idle/absolute timeouts, CSRF tokens, and a 15-minute login attempt limit across both IP address and account name. Changing a profile email requires the current password.
- The admin sends `noindex` and `no-store` headers. Uploads are accepted only as verified image uploads, decoded and re-encoded as WebP, with an 8 MB file limit and a 16-million-pixel limit.
- HTTPS encrypts browser traffic in production. Published pages and photos remain public by design so visitors and search engines can read them.

Back up the private database and key securely. Restrict server access to staff and keep PHP and the host updated. There is no email password recovery or public sign-up; an administrator or server operator must reset access when needed.

## STF SMTP notifications

Set these server environment variables outside the web root before sending real mail:

| Variable | Value |
| --- | --- |
| `STF_MAIL_MODE` | `smtp` (the local default is `preview`) |
| `STF_SMTP_HOST` | STF's SMTP host name |
| `STF_SMTP_PORT` | SMTP port, normally `587` for STARTTLS or `465` for implicit TLS |
| `STF_SMTP_SECURITY` | `starttls` or `tls` |
| `STF_SMTP_USER` | SMTP account username |
| `STF_SMTP_PASSWORD` | SMTP account password |
| `STF_SMTP_FROM` | STF sender email address |
| `STF_ADMIN_LOGIN_URL` | Full HTTPS URL ending in `/post-admin/` |

The sender uses authenticated, certificate-checked TLS. Keep SMTP credentials in the server environment, not Git or Post Admin fields. On localhost, `preview` stores messages as owner-only files in `private/mail-preview/`; it does not send them. A live HTTP request will not silently write a preview. If delivery fails, approval still grants access and Profile reports the failure; use **Send access email** under Staff users to retry after fixing SMTP. Existing staff accounts can have their notification addresses added there.
