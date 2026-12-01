# How an install, update and rollback run

An admin with `appstore/install` presses **Get**, **Update** or **Roll back** (or runs
`appstore.php install|update|rollback`). The App Store writes a **run** (`<var>/appstore/runs/<id>.json` and its
`.log`), starts it, and shows its page (History), which follows it until it ends.

## Where it runs

- **The job queue** (expqueue active and a worker or its cron part running, `[Install] Runner=auto`): the run is
  the job type `appstore.run`; the queue's pages show it too.
- **Within the request** otherwise (`Runner=sync`): the page answers when the run is over.

## On every node

The nodes are the hosts of `settings/cluster.ini` (the kernel's `expClusterHosts`), in the order of `HostList[]`.
For each node, through the kernel's `expClusterRemote` (ssh with BatchMode, `Ssh=local` with `sh -c`, as the host's
`User=`):

1. **The App Store step**: `php extension/exp_app_store/bin/php/appstore.php apply <run>` in the node's root:
   - **composer**: ezupdate takes a snapshot of `composer.json` and `composer.lock` under the run's id, applies the
     local changes policy (`composer status`: refuse, or `git stash` in each changed package), runs
     `composer require <package>:<exact version>`, and puts the snapshot back if Composer fails;
   - **git**: git_manager clones the repository into `extension/<name>` at the release tag, or updates the working
     copy to the tag after the local changes policy (refuse, or `git stash`), and records what was checked out
     before under the run's id. A private repository takes its SSH key or HTTPS token from the secret store
     (`[Install] KeySecret[<host>]`), written to a 0600 file only for the git call that needs it;
   - an extension that was not active is switched on (`settings/override/site.ini.append.php`, as Setup >
     Extensions does), then the autoloads are regenerated;
   - the node keeps what it did in `<var>/appstore/node/<run>.json`.
2. **The deploy** (`[Install] Deploy=enabled`): `exp:velocity deploy` with the host's `DeployOptions[]`, as the
   host's deploy user: autoloads, INI and template caches, the PHP-FPM reload, the Velocity restart on a Velocity
   node, the caches of rendered output. An `Engine=fpm` host gets `--no-velocity`.

When a node fails, its own step has already put it back (the snapshot, the earlier checkout), and the run rolls back
the nodes done before it, newest first. The site never stays half updated.

## Rollback

A finished run can be rolled back from its page (or `appstore.php rollback <run>`): a new run, on every node,
that reads the node's record of the first run:

- composer: ezupdate puts the snapshot's `composer.json` and `composer.lock` back and runs `composer install`;
- git: git_manager checks out what was there before (a stash made for the update stays in `git stash list`), or
  moves a fresh clone aside to `extension/<name>.rolled-back-<run>` (nothing is deleted);
- an extension the install switched on is switched off again.

## Not xne

The App Store installs apps of a site. Upgrades of the Exponential installation itself (the kernel, a whole
distribution) are not its job.
