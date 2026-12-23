# Applying CodeCanyon (Envato) updates to EljayTunes

EljayTunes is built on a script bought on CodeCanyon. The vendor ships new
versions as a full copy of the app. Our own code (Ticketiv shows, royalties,
payouts, EljayTunes branding and anything else we add) lives in the same
folders, so a vendor update must never be copied straight over the live app.

## Why the built-in updater is switched off

Admin > Settings > System > Updates runs the vendor's one-click updater
(`POST api/v1/update`). It downloads the vendor's release and **deletes and
replaces** `app/`, `bootstrap/`, `common/`, `config/`, `database/`,
`resources/`, `routes/`, `tests/`, `vendor/`, `public/build` and
`public/vendor`. Every change we made in those folders would be lost.

So it is off by default:

- The Updates tab is hidden in the admin.
- `POST api/v1/update` (app updates and module installs) returns 403.
- The switch is `ELJAYTUNES_VENDOR_UPDATER_ENABLED` in
  `config/vendor-updates.php`. Turn it on only in a throwaway copy, never
  on UAT or production.

This is done in our own files (`app/Http/Controllers/Admin/GuardedUpdateController.php`,
bound in `AppServiceProvider`), so a vendor update does not undo it. The one
vendor file touched is the admin tab list in
`common/foundation/resources/client/admin/settings/pages/system-settings/system-settings.tsx`;
check it after each vendor merge.

## The workflow

We keep the vendor's untouched releases on their own branch, `vendor/codecanyon`,
and let Git merge each new release into our code. Git then shows every place
where the vendor changed a file we also changed.

### One-time setup

1. Find the vendor version our `main` is based on (the `APP_VERSION` in
   `env.example`, currently 3.1.4, and the top entry of `changelog.html`).
2. Download that exact version from CodeCanyon (Downloads > All files).
3. Create the vendor branch from the first commit of the repo or an empty
   branch: `git switch --orphan vendor/codecanyon`, unzip the release into it,
   commit as `Vendor release 3.1.4` and tag it `vendor-3.1.4`.
4. Record the relationship: `git switch main && git merge vendor/codecanyon
   --allow-unrelated-histories -s ours -m "Record vendor 3.1.4 as merged"`.
   This tells Git that `main` already contains 3.1.4 without changing any file.
5. Run `git diff vendor-3.1.4 main --stat` to see every file we have changed
   from the vendor's code so far, and add the vendor files among them to the
   list at the end of this page.

### Each new vendor release

1. Download the new release from CodeCanyon. Read its changelog.
2. `git switch vendor/codecanyon`, delete everything except `.git`, unzip the
   new release, commit `Vendor release X.Y.Z` and tag `vendor-X.Y.Z`. Never
   edit files on this branch by hand.
3. `git switch -c chore/vendor-X.Y.Z main` and `git merge vendor/codecanyon`.
4. Resolve conflicts. A conflict means both the vendor and we changed the
   same lines. Keep our behaviour and take the vendor's fix around it. Check
   the files listed under "Files we changed in vendor code" below.
5. Run `composer install`, `npm ci`, `npm run build`, the PHP tests and the
   JS tests. Confirm the Updates tab is still hidden.
6. Open a pull request into `main`. Review the diff, then deploy to UAT.
7. On UAT, run the database migrations (`php artisan migrate`, or the
   vendor's `/update/perform` page, which only runs migrations and update
   actions), then test login, playback, uploads, subscriptions, the admin and
   our own features.
8. Merge to `main` and deploy to production the same way, after a database
   backup.

## Keeping our code easy to merge

- Put new features in our own files: `app/Services/...`, new controllers,
  `config/eljaytunes.php`, new migrations and new front-end components.
  Vendor updates rarely touch files they did not ship.
- To change vendor behaviour, extend the vendor class and bind ours in
  `AppServiceProvider` (as with the updater) rather than editing the vendor
  file.
- When a vendor file must change, keep the edit small, mark it with an
  `EljayTunes:` comment, and add it to the list below.
- Never edit files under `vendor/` or `node_modules/`. Those come from
  Composer and npm.

## Files we changed in vendor code

Keep this list current. Check each one after every vendor merge.

| File | Why |
| --- | --- |
| `common/foundation/resources/client/admin/settings/pages/system-settings/system-settings.tsx` | Hides the Updates tab unless the updater is switched on |
| `common/foundation/resources/client/player/state/player-store.tsx` | Asks `onBeforeSkip` before a listener skips, and marks the end-of-track advance as automatic (TUNES-25 free tier) |
| `common/foundation/resources/client/player/state/player-store-options.ts` | Adds the `onBeforeSkip` option (TUNES-25) |
| `common/foundation/resources/client/player/state/player-state.tsx` | `playNext` takes an optional `{auto}` flag (TUNES-25) |
| `app/Providers/AppServiceProvider.php` | Binds our updater guard and registers the TUNES-40 support lookup route (`EljayTunes:` comment) |
