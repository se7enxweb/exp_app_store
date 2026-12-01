# How an install, update and rollback run

An admin with `appstore/install` presses **Get**, **Update** or **Roll back** (or runs
`appstore.php install|update|rollback`). The App Store writes a **run** (`<var>/appstore/runs/<id>.json` and its
`.log`), starts it, and shows its page (History), which follows it until it ends.

## Where it runs

appstore.ini `[Install] Runner`:

- **The runner service** (`service`, chosen by `auto` once it is installed): the request writes the run and a trigger
  file in `<root>/var/appstore-queue`; the systemd path unit `exp-appstore-runner@<root>.path` starts
  `exp-appstore-runner@<root>.service`, which runs `appstore.php run-pending` **as root** on this node. It runs each
  node's steps as that node's `User=` (sudo, as root may) and reaches the other nodes over root's ssh, as
  `exp:cluster:run` does. The web server's user needs no sudo rights and no ssh keys, and gets none.
- **The job queue** (`expqueue`): the job type `appstore.run`. Its worker runs as the site user, so this fits a site
  whose nodes need no other user and no ssh.
- **Within the request** (`sync`), or on the command line.

With `auto`, a site whose nodes need privileges (a node over ssh, a node with another `User=`) and no runner service
refuses to start a run from the admin and says so on the app's page, Updates and Information, instead of trying sudo.

### The runner service

```bash
cp extension/exp_app_store/share/systemd/exp-appstore-runner@.* /etc/systemd/system/
I=$(systemd-escape --path "$PWD")
mkdir -p var/appstore-queue && chown <site user>:<group> var/appstore-queue && chmod 2775 var/appstore-queue
systemctl edit exp-appstore-runner@$I.service    # [Service] Environment=PHP=/opt/plesk/php/8.5/bin/php
systemctl daemon-reload && systemctl enable --now exp-appstore-runner@$I.path
systemctl start exp-appstore-runner@$I.service   # once: writes var/appstore-queue/.service, so auto chooses it
```

Install it on the node whose `settings/cluster.ini` lists the others (the primary).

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
     those packages. Never `composer install` or a full `composer update`: every other package stays as it is;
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

- composer: the snapshot's `composer.json` and `composer.lock` go back, then a guarded update of only the packages
  that differ from it (never `composer install`);
- git: git_manager checks out what was there before (a stash made for the update stays in `git stash list`), or
  moves a fresh clone aside to `extension/<name>.rolled-back-<run>` (nothing is deleted);
- an extension the install switched on is switched off again.

## Not xne

The App Store installs apps of a site. Upgrades of the Exponential installation itself (the kernel, a whole
distribution) are not its job.
