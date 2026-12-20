# SUST Physics Alumni Association website

Plain PHP 8 + MySQL, no framework and no Composer dependencies, built to run on ordinary cPanel shared hosting.

## Status

| Step | Scope | State |
|------|-------|-------|
| 1 | Foundation: routing, database, registration, email verification, login, password reset, admin approval of accounts, layout, home/about/contact | Done |
| 1b | Membership rework: Guest / General / Life / Expired / EC / Admin, subscription-based access | Done |
| 2 | Alumni directory, events + RSVPs, news, job board, executive committee page, admin screens for each, settings | Done |
| 2b | Events: banner slideshow, Markdown descriptions (events + news), member / non-member / adult / child fees | Done |
| 3 | Bank-transfer payments with admin verification (annual fee, life membership, events, donations) | Done |
| 3b | Member IDs, logo + SUST emblem, community feed | Done |
| 3c | Colour themes, dark mode, design refresh, homepage photo slideshow, new About/home text | Done |
| 4 | Final review on the test subdomain, then go live | Next |

## Folder layout

```
app/            PHP code (not web-accessible)
  Core/         Router, DB, Auth, Membership, Session, CSRF, Validator, Mailer, Upload, Settings
  Controllers/  Page, Auth, Account, Admin, Committee, Directory, News, Event, Job, Settings
  Views/        Templates (layouts, pages, auth, account, admin, emails, …)
  routes.php    All URLs and who can open them
  config.php    Your settings (copy from config.sample.php; never committed)
bin/            Command-line helpers
database/       schema.sql (fresh installs), migrations/ (upgrades)
public/         Web root: index.php, .htaccess, assets/, uploads/
storage/logs/   Error and mail logs
```

## Deploying on cPanel (test subdomain)

1. **Subdomain**: cPanel → Domains → create e.g. `beta.sustphysicsalumni.org` with its document root set to the `public/` folder. If you can't change the document root, upload as-is: the root `.htaccess` forwards everything to `public/` and blocks the other folders.
2. **Database**: cPanel → MySQL Databases → create a database and user, grant ALL PRIVILEGES. Then phpMyAdmin → select the database → Import → `database/schema.sql`.
3. **Files**: upload the repo contents (or use cPanel → Git Version Control).
4. **Config**: copy `app/config.sample.php` to `app/config.php` and fill in `app.url`, the `db` block and the `mail` addresses. Keep `env` as `production`.
5. **PHP**: cPanel → MultiPHP Manager → PHP 8.1 or newer, with pdo_mysql, mbstring, gd, fileinfo, dom and curl (curl is only for link previews in the community feed).
6. **Permissions**: `public/uploads/`, `storage/logs/`, `storage/receipts/` and `storage/sessions/` must be writable.
7. **SSL**: run AutoSSL for the subdomain and set `app.url` to the `https://` address. The site then sends plain-http visitors to https by itself (and sends HSTS); the redirect in `public/.htaccess` is optional.
8. **First admin**: register on the site, then run `php bin/make-admin.php you@example.com` in cPanel Terminal, or in phpMyAdmin:
   `UPDATE users SET role='admin', status='active', email_verified_at=NOW(), approved_at=NOW() WHERE email='you@example.com';`

## Upgrading an existing install

Run the files in `database/migrations/` you haven't run yet, in order, in phpMyAdmin (select the database → SQL tab → paste the file → Go), then upload the new code. Don't upload over your `app/config.php` or `public/uploads/`.

- `002_membership.sql`: membership subscriptions (needed when moving from step 1 to step 2).
- `003_event_banners_fees.sql`: event banner slideshow and member / non-member / guest fees.
- `004_payments.sql`: donor email and submitter IP on payments (step 3).
- `005_member_ids_feed.sql`: member IDs and the community feed. Afterwards, open Admin → Dashboard and click **Give them the next IDs** so existing members get an ID.
- `006_theme_home.sql`: colour theme setting and homepage photos.
- `007_past_events_map.sql`: past-event write-ups and photo galleries, and the "show me on the member map" choice.
- `008_security.sql`: remembers the network each account signed up from, to limit mass sign-ups.
- `009_small_children.sql`: free "children 5 or under" count on event registrations (run after 008).
- `010_committees.sql`: executive committees with terms (current, past, being prepared), an editable list of posts and mid-term changes. Existing committee entries are moved over.
- `011_advisers.sql`: advisers as their own standing list, separate from committees.
- `013_membership_emails.sql`: remembers which subscription status each member was last emailed about. Then set up the hourly cron job (see **Membership emails** below).
- `014_attachments.sql`: PDF attachments on news, events, job posts and Community posts. Files are kept in `storage/attachments/` (outside the web root; make it writable) and served through `/attachments/{id}` with the same access rules as the page they belong to. The size limit is `uploads.pdf_max_bytes` (default 10 MB), capped by PHP's `upload_max_filesize`.

After step 3, also make `storage/receipts/` writable (permissions 755, owned by your cPanel user).

## Accounts and membership

**Joining** is free:
1. A graduate registers (name, email, session, degree, country, …) and is logged in.
2. They confirm their email through the link sent to them (valid 48 hours, can be re-sent).
3. Admins get an email and see them under **Admin → Members → Waiting for approval**.
4. An admin approves (the member gets an email) or rejects with an optional reason. Admins can also suspend and reactivate.

**Member types** (worked out automatically, see `app/Core/Membership.php`):

| Type | Who | Access |
|------|-----|--------|
| Non-member | Approved, never subscribed | Home, about, news, donate; events that are open to non-members, at the non-member fee |
| General | Paid 1,000 BDT for the current calendar year | Directory, job board, event registration |
| Life | Paid 10,000 BDT once | Same as General, forever |
| Expired | General whose paid year and grace period have passed | Same as Non-member, with a "Renew" prompt |
| EC | General/Life member linked to the **current** committee (Admin → Committee) | Member access + post news and events, review job posts |
| Admin | `role = admin` (can be outside the EC) | Everything: members, committee, settings, payments |

Rules: the General year runs January to December. Members keep access until **31 January** after their paid year (grace period). Payments from **1 November** count toward the next year. Members can pay several years ahead. Fees and these dates are editable in **Admin → Settings**. Nothing needs to run on 1 January: access is checked against the paid-until date on every request.

Admins can still set a member's subscription by hand on the member's page (e.g. for cash paid at an event).

**Membership emails**: members get an email whenever their subscription status changes (Non-member, General, renewal due, Expired, Life):

- when an admin changes it on the member's page (there is an "Email the member" box, ticked by default);
- when an admin approves a membership payment (the "Payment received" email says the new status; no second email);
- when time changes it: on 1 January a General member whose year has ended is told renewal is due and how long access lasts, and after the grace period they are told it has expired. This needs a cron job. In **cPanel → Cron Jobs**, choose "Once Per Hour" and enter `php /home/CPANELUSER/public_html/bin/membership-emails.php >/dev/null 2>&1` (the admin dashboard shows the exact path until the job has run). Each change is emailed once; at most 100 emails go per run, the rest on the next run. The first run only records everyone's status. `--dry-run` lists who would be emailed.

**Directory**: lists every approved alumnus who hasn't opted out (non-members and expired included), but only General/Life members, EC and admins can open it. Email and phone show only if the member allows it in their profile.

**Job board**: members' posts wait for EC/admin review; EC and admin posts go live directly. Posts disappear after their deadline.

**Events**: everyone sees the list. Each event sets its own fees: member, non-member, adult guest and child guest (0 = free), how many guests (spouse, children…) one registration may bring, the capacity in people, and whether non-members may register at all. Members (General/Life) register at the member fee; non-members and expired members at the non-member fee, only if the event is open to them. "Guest" always means someone accompanying an attendee. Free registrations confirm immediately; paid ones hold the place as "awaiting payment" until the payment is verified. EC/admins see attendees (member/non-member, adults, children) and can download a CSV.

Each event can have up to 8 banner images, shown as a rotating slideshow. In the event editor, drag inside each image's frame to choose the visible part and use the slider to zoom; uploads are resized to 2000 px wide.

**Payments** (no payment gateway): the member transfers money to one of the association's accounts (bank or mobile wallet, managed in **Admin → Bank accounts**; hidden accounts are not offered), then submits a form with the transaction ID, date, sender name and an optional receipt (JPG/PNG/PDF, max 3 MB). Amounts are always computed by the server:

- **Membership** (`/pay/membership`): General for 1 to 5 years ahead, or Life (10,000 BDT).
- **Events** (`/events/{slug}/pay`): the registration's amount due; the registration shows "payment submitted" and can't be cancelled online until it is reviewed.
- **Donations** (`/donate`): any amount; visitors without an account give an email; donors choose to show their name (never the amount) or stay anonymous. Visitor submissions are limited to 5 per hour per network and have a spam trap.

Admins review under **Admin → Payments** (filters, totals, CSV export) and see a warning if the transaction ID was used before. **Approve** extends the membership (or makes it Life), confirms the event registration, or adds the donor to the list, and emails the payer. **Reject** needs a reason, emails it, and puts the event registration back to "awaiting payment". Members see their history under **My account → My payments**. Receipts are stored outside the web root in `storage/receipts/` and only the payer and admins can open them.

**Member IDs**: only members with a subscription get one: `LM-YYYY-NNNN` for Life, `GM-YYYY-NNNN` for General. YYYY is the year the membership started (the first covered year for General) and NNNN restarts at 0001 each year for each type. When an admin approves a member's first membership payment, the approval form suggests the next ID; the admin can change it there, or later on the member's page (e.g. to give someone the number they had before this site, like LM-2024-0001). IDs are unique. Expired members keep their ID. A General member who upgrades to Life gets a new LM ID, and the old GM ID stays in their history.

**Community feed** (`/feed`): only subscribed members, EC and admins can see or use it. Posts can have text (links become a preview card), up to 4 photos and a poll (single or multiple choice, optional closing time; results show after you vote or once it closes). Members can like and comment; the post's author gets an alert (bell in the header) when someone comments. Posts go live immediately. Members can report a post; EC/admins see reports under **Admin → Community**, where they can hide (reversible), delete or dismiss. Authors can delete their own posts and comments. Link previews are fetched by the server with strict limits: http/https on ports 80/443 only, private and internal addresses refused, 5-second timeout, size caps, at most 3 redirects; preview pictures are re-encoded and stored locally.

**Colour themes and dark mode**: six themes are built in (SUST Green & Gold is the default; also Navy & Gold, Navy & Logo Orange, Graphite & Orange, Plum & Rose, Ocean Teal & Green). An admin picks one under **Admin → Settings → Colour theme**; clicking a theme previews it before saving. Every theme has a dark version. Visitors get dark mode automatically when their device uses it, and can switch with the moon/sun button in the header or the Appearance buttons in the footer (remembered in their browser). Colours live as CSS variables at the top of `public/assets/css/app.css`; `app/Core/Theme.php` lists the themes for the picker. Bengali text uses the Hind Siliguri font.

**Homepage photos**: the big slideshow at the top of the homepage. Built-in photos are in `public/assets/img/home/`. Under **Admin → Homepage photos** an admin can add (up to 8), remove, reorder and caption photos, and drag each one to choose the visible part.

**Logo**: the association logo (`public/assets/img/logo-white.svg`) and the SUST emblem (`sust-emblem.svg`, plus `sust-emblem.png` for emails) appear in the header, footer and emails; favicons come from the same logo kit. To change the emblem, replace those two files; delete them to show the association logo alone.

**Markdown**: event and news descriptions use Markdown (headings, **bold**, *italic*, lists, links, tables, quotes), with a toolbar, a Preview tab and an "Upload .md file" button. The renderer (`app/Core/Markdown.php`) escapes everything and never passes raw HTML through. Paragraphs are justified; tables and lists are not.

## Running locally

```bash
mysql -u root -e "CREATE DATABASE alumni CHARACTER SET utf8mb4"
mysql -u root alumni < database/schema.sql
cp app/config.sample.php app/config.php   # env=development, mail.driver=log, secure_cookies=false, url=http://localhost:8000
php -S localhost:8000 -t public public/index.php
```

With `mail.driver = log`, emails (verification and reset links) are written to `storage/logs/mail.log`.

## Security notes

- All SQL uses prepared statements; all output is HTML-escaped. News/event/job text is plain text turned into safe HTML.
- CSRF token on every form; session cookies are HttpOnly and SameSite=Lax (Secure on HTTPS).
- Passwords hashed with `password_hash`; verification and reset tokens are stored only as SHA-256 hashes and are single-use.
- Login throttling per email (5 failures / 15 min) and, more loosely, per IP. Unknown emails take as long to check as real ones.
- Changing or resetting a password logs out every other device (sessions carry a fingerprint of the password hash).
- Sign-ups: hidden honeypot field and at most 5 new accounts per network per hour.
- Security headers on every page: X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy, a CSP that blocks framing, plugins and off-site form posts, and HSTS on HTTPS.
- **Keep me logged in** (ticked by default on the login form): a 60-day cookie per device (`security.remember_days`), stored only as a SHA-256 hash in `remember_tokens` (migration 012), renewed on each use, ended by logout, password change (other devices) or password reset (all devices). Without it a login lasts until the browser closes or 24 idle hours (`security.session_hours`). Sessions are kept in `storage/sessions/` so the host's shared clean-up doesn't end them early.
- Uploaded images are re-encoded with GD and given random names; images over 40 megapixels are refused before decoding; PHP execution is disabled in `uploads/`.
