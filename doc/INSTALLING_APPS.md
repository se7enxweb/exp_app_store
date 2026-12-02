# How an install, update and rollback run

An admin with `appstore/install` presses **Get**, **Update** or **Roll back** (or runs
`appstore.php install|update|rollback`). The App Store writes a **run** (`<var>/appstore/runs/<id>.json` and its
`.log`), starts it, and shows its page (History), which follows it until it ends.

## Where it runs

appstore.ini `[Install] Runner`:

- **The job queue** (`expqueue`): the job type `appstore.run`, run by the queue's worker or its cron part **as the
  site user**. That user runs the steps of this machine itself and reaches the other nodes with its own ssh key: give
  it a key, authorise it for the site user on each other node (restricted with `from=` to this node's address), give
  the site user a real shell there (in Plesk: the subscription's SSH access, `/bin/bash`), and name the hosts in its
  `~/.ssh/config` as `settings/cluster.ini` `Ssh=` does. Set each node's `User=` to that site user.
- **Within the request** (`sync`), or on the command line.
- `auto` (the default): the command line runs it directly; the admin runs it within the request when every node is
  this machine and needs no other user, else queues it.

No run uses sudo for the user it runs as, and a web request never tries sudo: a node whose `User=` is another user
is refused up front, on the app's page, Updates, a run's page and Information, with the reason.

As the site user, the deploy of each node skips the PHP-FPM reload and the Velocity restart (it may not do them):
instead, each node touches `[Install] ReloadTrigger` (`var/appstore/reload.trigger`) when that file exists. An
administrator installs a small root path unit per node that watches it and runs only the fixed reload of that node
(`systemctl reload <php-fpm>`, `vcc restart <site>`) and reads nothing from the file. Without the file the step says
that the reload is left to an administrator.

## On every node

The nodes are the hosts of `settings/cluster.ini` (the kernel's `expClusterHosts`), in the order of `HostList[]`.
For each node, through the kernel's `expClusterRemote` (ssh with BatchMode, `Ssh=local` with `sh -c`, as the host's
`User=`):

1. **The App Store step**: `php extension/exp_app_store/bin/php/appstore.php apply <run>` in the node's root:
   - **composer**: ezupdate takes a snapshot of `composer.json` and `composer.lock` under the run's id and applies the
     local changes policy (`composer status`: refuse, or `git stash` in each changed package); then
     `composer require <package>:<version> --no-update` and a **guarded** update of that package with its
     dependencies only: a dry run first, and when it would install, update or remove any other installed package
     (vendor/ differs from the lock, a dependency would move) nothing runs, the snapshot goes back and the log names
     those packages. Packages whose locked version no longer satisfies what composer.json already requires (the lock
     fell behind the root) come along, to the newest version their constraint allows: the run lists them first
     ("Also brings up to composer.json: ..."), and the local changes policy applies to them too. Never
     `composer install` or a full `composer update`: every other package stays as it is;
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

## Adopt into Composer

An app installed as plain files (a folder under `extension/` that is neither in `composer.lock` nor a git working
copy; the Library and Updates pages mark it "installed as files") is updated with **Update (adopt into Composer)**.
With the composer method the run takes it over, on every node:

1. the folder moves into the run's snapshot directory (`.../b`), and the release it says it is (its own version,
   from extension.xml, ezinfo.php or composer.json) is downloaded next to it (`.../a`);
2. the difference between the two is the site's local edits, written to `adopt.patch` and shown in the log
   ("Local edits against release ...");
3. with the local changes policy **refuse** and a non-empty patch, the folder goes back as it was and the run stops;
   with **stash**, or when there are no edits, Composer installs the new release through the guarded update above
   (only that package and its dependencies), then the patch is applied on top (`patch -p1 --forward`) and the log
   says "Applied the local edits"; a hunk that no longer applies fails the node, which puts everything back.

A rollback removes the package from `composer.json` and `composer.lock` again (the snapshot) and puts the plain
folder, with its edits, back where it was.

## Rollback

A finished run can be rolled back from its page (or `appstore.php rollback <run>`): a new run, on every node,
that reads the node's record of the first run:

- composer: the snapshot's `composer.json` and `composer.lock` go back, then a guarded update of only the packages
  that differ from it (never `composer install`);
- git: git_manager checks out what was there before (a stash made for the update stays in `git stash list`), or
  moves a fresh clone aside to `extension/<name>.rolled-back-<run>` (nothing is deleted);
- an extension the install switched on is switched off again.

## Not xne

The App Store installs apps of a site. Upgrades of the Exponential installation itself (the kernel, a whole
distribution) are not its job.
