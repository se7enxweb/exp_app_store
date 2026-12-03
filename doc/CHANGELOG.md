# Changelog

## 1.1.0 (2026-12-02)

- Added: buying an app from the admin (policy appstore/buy, appstore.ini [Market] Stores): an app page shows what the
  stores (exp_app_market) sell of it, with price, warranty, support and guarantees, and a Buy button that opens the
  store's checkout. Back at appstore/bought the license key is claimed from that store only, kept in the secret store as
  appstore_license_<vendor>_<name>, and the app installs itself on every node with Composer. Without the policy, a
  user asks the site's administrators by mail (appstore/request).
- Added: licensed Composer installs and updates: the registry of the key joins composer.json's repositories, and the
  key reaches Composer in COMPOSER_AUTH for that run only (never a file, never the run's log). A private app no source
  lists is read from the registry with the site's key, so its page, installs and updates work.
- Added: a bundle's license key is kept for every package of the bundle: when the store's claim names a bundle, the
  same key goes into the secret store under each of its packages, so each installs and updates as a licensed app.
- Added: a buyer guide in English and German (doc/buyer-guide.md, doc/ger-de/buyer-guide.md), linked from the README;
  the Help control of appstore/buy, appstore/bought and appstore/request opens it in the help center.
- Fixed: the purchase flow's notices (appstore/bought, appstore/request) show once on the next App Store page.

## 1.0.2 (2026-12-02)

- Fixed: a page of Downloads holds [AppStore] DownloadsPerPage apps (48), so a store whose own Downloads page shows
  one page of the ranking lists as many apps as before 1.0.1.

## 1.0.1 (2026-12-02)

- Fixed: the store renders fast for its visitors: the curated entries are kept in <var>/appstore/curated.json until
  the directory changes ([Curated] CacheTTL, 3600 s at most) and built by the refresh; an app's page fetches only
  its own hand-written text. An anonymous visitor no longer gets a session (and its cookie) from the store's view,
  so a cache can keep its public pages.
- Fixed: the App Store's script loads again (the view kept the persistent variable the templates fill): the shelf
  arrows, confirmations, a run's progress and the left column tab work.
- Added: every table sorts by its column headings, on the server with the view parameters (sort) and (order),
  keeping the filter and the page; versions by version_compare, dates as dates, counts as numbers.
- Added: every app in the lists (Categories, search, Downloads, Library) has Open, Install, Update, Remove and its
  source; Install and Update without a version take the newest stable release.
- Added: every package the store lists links to its app page; a package no source knows (or a plain local
  extension, app-detail/(extension)/<dir>) shows a "Not in any source" page instead of an error.
- Added: the shelves scroll with a slim slider and are dragged with the mouse; Categories has cards and a sortable
  table; Develop has a "Join the community" section.
- Fixed: the tables fit their column (no sideways scroll); Discover's banners stay dark in dark mode; package names
  in the tables are links (an include parameter called name had swallowed them).

- Added: curated content (appstore.ini [Curated], expAppStoreCurated): the site's hand-written entries, such as an
  extension directory of content objects, found by package name and shown on the app's page above the sources' data
  and on Discover by their directory category; entries without a package are "not yet packaged". Off by default.
- Added: appstore.ini [Install] Enabled=disabled with DisabledNote: a site browses the store and installs nothing from
  the administration (every install button and run shows the note), for sites whose other nodes an install cannot
  reach yet.

## 1.0.0 (2026-12-01)

- Added: the App Store tab in every admin design (admin, admin3, admin4, admin4l), with its own navigation:
  Discover, Search, Library, Updates, Downloads, Categories, Sources, History, Develop, Information.
- Added: dynamic mode on Packagist.org: the catalogue of the se7enxweb packages, search of all of Packagist,
  versions, downloads and GitHub release notes; a source abstraction with the packagist and composer types.
- Added: the cache of the sources' answers (appstore.ini [Cache]) and a systemd timer that refreshes it.
- Added: installs, updates and rollbacks on every node of settings/cluster.ini with Composer (ezupdate snapshots)
  or git (git_manager working copies), local changes refused or stashed, as jobs of expqueue or within the
  request, followed live on the run's page, then the deploy of each node.
- Added: the policies appstore/read and appstore/install.
- Added: Update (adopt into Composer) for an app installed as plain files: its local edits are refused or carried
  over onto the Composer install, and a rollback puts the plain folder back.
- Added: Remove for apps, from the app page and the Library through a confirmation page, on every node: the extension
  switched off first, Composer packages removed through the guarded update (refused when another package would
  move), git and plain folders moved into the run's folder; refused when another active extension or package needs
  the app; a rollback puts everything back.
- Fixed: adopting into Composer treats a node whose folder is empty or missing as a fresh install there, and never
  applies the files a folder lacks as deletions.
- Added: a tree sync between the nodes is held during a run (var/appstore/sync.hold) and is given the paths each run
  changed (var/appstore/sync-writeback.list), so a mirror pulled with --delete neither copies a half-done state in
  nor undoes the run; the adopt step counts files that already carry the edits as applied.
- Updated: the prototype's screens rebuilt from the administration's shared components and tokens, light and dark,
  without inline CSS; the mockup's stylesheet, Tabler icons and Splide are no longer needed.
