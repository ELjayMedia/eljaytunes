# EljayTunes customisations

Everything that makes BeMusic look like **EljayTunes** lives in this folder.
None of it edits BeMusic's own code, so Envato updates and reinstalls never
overwrite it.

| What | Where it is applied | Survives code updates / redeploys |
|---|---|---|
| `custom-code/custom-styles.css` | Admin → Settings → Custom code → **Custom CSS** | ✅ saved to `public/storage/custom-code/` (persistent volume) |
| `branding/logo-dark.svg`, `logo-light.svg`, `favicon.svg` | Admin → Settings → **Branding** | ✅ uploaded to `public/storage/` (persistent volume) |
| Font, theme names | Admin → Settings → **Themes** | ✅ stored in the database |

This folder is the source of truth: change files here, commit, then paste or
upload into the admin panel. If the server is ever rebuilt from scratch, redo
the steps below.

## Step 1: Custom CSS

1. Open **Admin → Settings → Custom code**.
2. Replace everything in **Custom CSS** with the contents of
   `custom-code/custom-styles.css`.
3. Save, then hard-refresh the site (Ctrl/Cmd + Shift + R).

The CSS sets all colors, radii, spacing and component tweaks for both light and
dark mode. It overrides the theme colors, so the admin color pickers no longer
change the look; edit the tokens at the top of the CSS file instead.

## Step 2: Logos

**Admin → Settings → Branding**

| Field | File |
|---|---|
| Dark logo (shown on light backgrounds) | `branding/logo-dark.svg` (PNG: `branding/png/logo-dark.png`) |
| Light logo (shown on dark backgrounds) | `branding/logo-light.svg` (PNG: `branding/png/logo-light.png`) |
| Favicon | `branding/png/app-icon-512.png` (BeMusic generates the smaller sizes from it) |

The mark is the official EljayTunes logo (`branding/mark-original.svg`). All
other logo files are built from it; see `branding/brand-board.html` (rendered
in `screenshots/brand-board.png`) for the usage rules. Other files:
`mark*.svg` (mark alone, orange / black / white), `logo-mono-*.svg` (one-colour
lockups), `logo-on-orange.svg`, `app-icon*.svg` (ink, orange, light, Android
maskable).

Colour rule: the logo is **orange only on white/light backgrounds**. On dark
or orange backgrounds, use the all-white version (mark and wordmark).

Also set **Site name** to `EljayTunes` in Admin → Settings → General, so browser
tabs and emails stop saying "BeMusic".

## Step 3: Font and browser-bar color

**Admin → Settings → Themes**, for **both** the Light and the Dark theme:

1. **Font** → choose **Inter** (Google font).
2. Colors (these only affect the phone's browser bar / PWA color and the admin
   preview; the CSS handles the rest):

| Theme | Field | Value |
|---|---|---|
| Light | Background alt | `#FFFFFF` |
| Light | Accent | `#FFA500` |
| Dark | Background | `#0A0A0A` |
| Dark | Accent | `#FFA500` |

3. Save.

## When BeMusic updates

1. Update the code (Git merge of the new release, see the plan in the PR/notes).
2. Open the site and check the home page, an album page and the player, on
   desktop and phone.
3. If something looks off, the CSS is split into numbered, independent blocks.
   Delete or fix the block that targets the broken area. Nothing else depends
   on it.

## Not covered by CSS (needs Step 2 of the plan: component overrides)

- The Home page greeting and "New release" banner
- The desktop "Now playing" panel with large artwork
- Changing which items appear in the sidebar / bottom tab bar (that part is
  done in Admin → Appearance → Menus, no code needed)
