# QA Checklist

Status: Draft

## WordPress

- Active theme confirmed.
- CPT archives load.
- Single templates load.
- Taxonomy archives load.
- Search works.

## Frontend

- Desktop check complete.
- Mobile check complete.
- Navigation works.
- Images load.
- No visible PHP warnings.

## SEO

- Pages are indexable where intended.
- One H1 per page.
- Titles and meta behavior confirmed.
- Internal links present.
- Sitemap behavior confirmed.

## Accessibility

- Keyboard navigation spot-check complete.
- Focus states visible.
- Color contrast spot-check complete.
- Images have useful alt text where needed.

## Pre-release regression (functional, SEO, performance)

Run on the synchronized LocalWP theme, with a representative copy of published content; repeat the public read-only checks on staging/production before switching traffic. Record the commit, URL, HTTP status and evidence. A successful offline workflow is not a WordPress runtime pass.

### Functional

- Open Home, each CPT archive, Explore, all six level routes, a representative lesson per CPT, My Study, Level Test, Contact and a nonexistent URL. Verify mobile menu, keyboard focus, previous/next, related lessons and recovery links. Roadmap units remain expanded.
- Search and filter across lesson types; compare direct GET, live filtered results, reset and back/forward. Verify empty results, child topics, page 2 and an out-of-range page. Disable JavaScript and confirm GET filters and the Contact link still work.
- Save/complete a lesson, reload, rename its slug in a disposable staging copy, then unpublish it; My Study and resume must not lead to retired URLs. Restore the test post. Check empty study data and temporary directory/API failure. Guest activity remains local; do not enable public registration or account sync.
- Check both composed and decomposed accented answers (e.g. á and a + U+0301); unaccented spelling remains distinct. Check exercise feedback with keyboard/screen reader.
- Test comment moderation, contact, newsletter confirmation/unsubscribe and mail receipt in an isolated mail-capture environment, not against real subscribers.

### SEO

- Compare old production URL inventory and sitemap against staging; confirm retained URLs are 200 and changed URLs use a single permanent redirect to the intended destination. Unknown routes return 404. Do not invent a redirect map without this evidence.
- Inspect the actual HTML with the active SEO plugin: a single intentional title/canonical, page-specific descriptions, stable H1 on Home, and robots directives. Check XML sitemap entries are indexable 200 URLs and that redirected grammar topics are not advertised. Verify filter combinations, search, Level Test, My Study, newsletter and catalog pagination. Check Search Console/Site Kit after deployment without replacing production plugin settings.

### Performance

- Collect cold/warm measurements for Home, a busy archive, filter requests, a level route and a lesson at mobile and desktop widths. Compare the baseline and release with identical settings/content. Record query count, server response time, transferred bytes, Lighthouse LCP/CLS and runtime interaction measurements; no score is inferred from static code.
- Confirm live filter requests return only the catalog fragment and obsolete requests are cancelled; public navigation works after a cache miss. Change a disposable published lesson/term and verify menu, curriculum and catalog update without stale results.
- Verify image dimensions/format, compression, cache headers and deferred audio/video. Do not cache private/account, token, form-submission or authenticated responses without checking cache rules.
