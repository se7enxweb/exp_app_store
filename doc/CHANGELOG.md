# Changelog

## Unreleased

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
