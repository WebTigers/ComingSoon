# AGENTS.md — ComingSoon

Module-specific notes. Shared Tiger conventions live in tiger-core; this file only records what is
particular to ComingSoon.

## What it is
A public (BSD-3) Tiger module named **ComingSoon** (slug `comingsoon`, class prefix `Comingsoon_`). One
skinnable holding page that stands in front of the whole public surface **for guests** while active, and
steps aside the moment a real site publishes. Not a theme, not a site builder.

## Load-bearing facts
- **The takeover is a front-controller plugin** (`Comingsoon_Plugin_Home`, registered in `Bootstrap`), not
  a router route, so it wins deterministically over CMS/theme dispatch and covers routes that don't exist
  yet. While active (v1.1): **any logged-in user bypasses it entirely** (`Zend_Auth::hasIdentity()` — any
  role) and sees the real site; a **guest** gets `comingsoon/index` for every public GET. A short allowlist
  always passes (leading segment in `login|logout|lockscreen|auth|api|admin|comingsoon`, an `/_*` asset
  prefix, or any path ending in a file extension) — a client must be able to log IN from behind the wall.
  Walled responses are sent `Cache-Control: no-store, private`. Deactivating the module removes the plugin —
  nothing to clean up. Register the plugin with **no explicit stackIndex** (a fixed one collides with a core
  plugin and fatals every request).
- **Class prefix is `Comingsoon_`, not `ComingSoon_`.** The framework resolves the ACL resource and
  controller class as `_studly(slug)` = `Comingsoon` (it lowercases first). A capital-S prefix silently
  fails ACL (guest → login redirect) and dispatch. Display name is still "ComingSoon".
- **Never name an admin view var `skins`** (or any core layout var). The admin runs inside the PUMA `admin`
  layout, whose `_partials/skin-switcher.phtml` iterates `$skins` (the theme's skin-name list). A bare
  `$this->view->skins` clobbers it and 500s the whole admin chrome. All ComingSoon admin vars are
  `cs`-prefixed (`csSkins`, `csCurrent`, `csActive`, `csSite`, `csHeading`, `csTagline`, `csBgId`, `csBg`).
- **The public page inlines its skin CSS** (the skin file's contents, read by the controller) — this is the
  one place CSS is inlined, for self-containment (theme-independent, works on a brand-new account) and
  Lighthouse (no render-blocking request). Skins remain separate, swappable files; no bespoke CSS is
  authored in `.phtml`. The admin screen follows the normal house rules (semantic Bootstrap, `asset()` JS,
  no inline style — SVG swatches use presentation attributes, not CSS).
- **The owner's message is stored; site chrome is read.** As of v1.1 the owner edits an explicit
  **heading**, **tagline**, and optional **background media** (image *or* video, a media-library id) — stored
  as `comingsoon.heading` / `comingsoon.tagline` / `comingsoon.background`, defaulting via
  `Comingsoon_Content::DEFAULT_HEADING`/`DEFAULT_TAGLINE`. Contact/social still come from Site Identity
  config. All module settings (`comingsoon.skin`, `comingsoon.active`, and the three above) are written via
  `Tiger_Model_Config` as **ORG-scoped rows (SCOPE_ORG) for the admin's current org** — never SCOPE_GLOBAL
  (TIGER-511, v1.3). Reads take the lane they answer for: the public page (default `null`) reads the
  **site org** (`Tiger_Model_Org::siteOrgId()`, never the visitor's own org); the admin passes
  `adminOrgId()`. Each read = that org's row (an explicit `''` still wins), else the legacy GLOBAL row,
  else the default — never another org's row. A background media id only resolves to media whose `org_id`
  is the lane org or `''` (stored value and the preview `?bg` alike). The admin **never saves on click** — edits update the preview only;
  the explicit **Save** button persists skin+heading+tagline+background together; the on/off toggle stays
  a separate immediate action. **Both are `/api` calls to `Comingsoon_Service_Settings` (`save`,
  `setActive`), each validating a `Tiger_Form` (`Comingsoon_Form_Settings` / `_Active`) that shares one
  CSRF salt (`Comingsoon_Form_Write`), so the screen's single rendered `_csrf` serves both (TIGER-538).**
  Never add a write to the controller — the old `apiAction` took writes on an X-Requested-With header alone.
- **Reads for agents (TIGER-578).** `comingsoon/settings/get` (admin, read-only) returns `showing` (what a
  visitor sees right now: switched on AND no home page yet), `active` (the switch alone), `live_site_ready`,
  and the skin/heading/tagline/background. The Bootstrap also registers a `holding_page` section with core's
  `Tiger_Overview`, so `system/overview/get` reports it (site lane). Guarded by `class_exists` — older core
  just has no overview. Never make an agent fetch the site signed-out to find out.
- **Skins auto-discover** from `configs/skins/*.php` (must have a matching `assets/skins/<name>.css`).
  Adding a skin = adding those two files.

## Lifecycle (spec: coming-soon-module-spec.md / TIGER-229)
Active → the holding page shows to guests across the public surface (logged-in users bypass). The owner's
**Turn off Coming Soon** toggle (confirmed in a TigerModal) sets `comingsoon.active=0` (real site shows to
everyone) without deactivating. Because logged-in users bypass, `Comingsoon_Plugin_Notice` injects a slim
bar after `<body>` on public HTML pages for a signed-in user while `Content::showing()` (TIGER-537): a
dispatchLoopShutdown body rewrite, so it works with any theme; never on admin/auth layouts, XHR, JSON,
redirects or the module's own screens; links only for a role allowed `Comingsoon_AdminController`.

**Auto-activate** falls out of the install, not a bespoke hook: `comingsoon` is in
`Tiger_Headless_Spec::DEFAULT_MODULES`, so every fresh install (shared-host via TigerServer `installApp`,
and the TigerDen VPS firstboot) installs AND activates it, and `comingsoon.active` defaults to `'1'` — the
wall is up from first boot with no create-flow code.

**Auto-deactivate** is the module standing *itself* down (`Comingsoon_Plugin_Home` + `Comingsoon_Content::
liveSiteReady()`): the instant the owner publishes a real site — a home page is configured
(`tiger.site.home_page` non-empty, the CMS Settings "home page" field) — the wall is down. It is computed
at READ time (`Comingsoon_Content::showing()` = active AND no home page; the plugin checks it for guests)
and **nothing is written**: the old one-time flip persisted a GLOBAL `comingsoon.active=0` from inside
whatever GET noticed first — an anonymous visitor's request writing install config (TIGER-511). The admin
badge shows the effective state via `showing()`. This is done IN the module, not via a core hook, because core ships no publish event and a
module must never be imported by core (ARCHITECTURE §0/§11). Theme activation is deliberately NOT the
trigger — every install has a default `tiger.theme`, so it can't distinguish go-live from a fresh boot; the
home-page choice is the unambiguous "first real page published" act.

## No external CDN
Fonts are system stacks by design; no webfonts, no CDN — required for the offline/self-contained guarantee
and the Lighthouse target.

## Tests
`../tiger-core/vendor/bin/phpunit` (tiger-core as a sibling checkout, or `TIGER_CORE_VENDOR`). The integration
suite builds core's real `config` + `media` tables from tiger-core's own migrations into a DEDICATED test DB
(`TIGER_TEST_DB_NAME`; it self-skips when unset — never point it at dev/prod, it drops those tables).
