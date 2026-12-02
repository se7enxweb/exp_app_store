# Changelog

## 1.0.0 (not released yet)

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
- Updated: the prototype's screens rebuilt from the administration's shared components and tokens, light and dark,
  without inline CSS; the mockup's stylesheet, Tabler icons and Splide are no longer needed.
