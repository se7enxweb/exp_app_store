<?php /* #?ini charset="utf-8"?

# The Exponential App Store (extension/exp_app_store). doc/CONFIGURATION.md explains every setting.

[AppStore]
# dynamic: the pages read the sources below (Packagist.org by default) and what this site has installed.
# static: the same pages from the offline snapshot in share/snapshot/ (no network; for demonstrations and tests).
# The address part (mode)/static or (mode)/dynamic overrides this for one request.
Mode=dynamic
# The screens appstore/view/<page> accepts.
Pages[]
Pages[]=discover
Pages[]=library
Pages[]=downloads
Pages[]=sources
Pages[]=updates
Pages[]=categories
Pages[]=history
Pages[]=history-detail
Pages[]=app-detail
Pages[]=develop
Pages[]=information
# the confirmation page of a removal (not in the navigation)
Pages[]=remove
# Apps per page of a search or a category.
PerPage=24
# Apps on one page of Downloads, the ranking (at least PerPage)
DownloadsPerPage=48

[Cache]
# Where the answers of the sources are kept. Empty: <cache directory>/appstore (var/<site>/cache/appstore),
# which "Clear all" and bin/php/ezcache.php --clear-id=appstore empty. A relative path is below the installation
# root; an absolute one is used as it is.
Directory=
# Seconds an answer is used before it is asked again, per kind. A page never waits for a refresh when an
# older answer exists and the source does not answer: the older answer is shown, marked stale.
TTL[]
TTL[search]=3600
TTL[vendor]=21600
TTL[package]=21600
TTL[releases]=21600
TTL[market]=3600
# Seconds a source may take to answer one request.
Timeout=12
# What a page request may fetch itself: missing (only an answer that was never fetched, such as a new search or an
# app no page showed before; an expired answer is shown as it is and the timer renews it), never, or always.
RequestFetch=missing

[Sources]
# The sources the App Store reads, in this order. Each has a [Source_<id>] block. Type=packagist is built in;
# a new type is a class extending expAppStoreSource, named in [SourceTypes].
SourceList[]
SourceList[]=packagist

[SourceTypes]
Types[]
Types[packagist]=expAppStorePackagistSource
Types[composer]=expAppStoreComposerRepositorySource

[Source_packagist]
Type=packagist
Name=Packagist.org
URL=https://packagist.org
# The metadata of every version (Composer v2).
RepoURL=https://repo.packagist.org
# The vendors whose packages make the store's catalogue, first one first. Search covers all of Packagist.
Vendors[]
Vendors[]=se7enxweb
# The package types the catalogue lists (empty: every type).
Types[]
Types[]=exponential-extension
Types[]=ezpublish-legacy-extension
Types[]=ezpublish-legacy
Types[]=library
Types[]=metapackage
Types[]=project

# A private Composer repository (Satis, Private Packagist, packages.exponential.earth later): packages.json and
# the p2/ files. Not listed in SourceList[] until it is set up.
#[Source_private]
#Type=composer
#Name=Our packages
#URL=https://packages.example.com
# The name of a secret in the kernel's secret store (Setup > Secrets) holding the HTTP token; never the token.
#TokenSecret=appstore_private_token

[GitHub]
# Release notes come from the GitHub releases of a package whose repository is on github.com.
API=https://api.github.com
# The name of a secret (Setup > Secrets) holding a GitHub token, for the higher rate limit and private
# repositories. Empty: unauthenticated (60 requests an hour, answers cached).
TokenSecret=

[Featured]
# Apps shown first on Discover (the rest is ordered by downloads).
Apps[]
Apps[]=se7enxweb/exp_request_shield
Apps[]=se7enxweb/ezupdate
Apps[]=se7enxweb/git_manager
Apps[]=se7enxweb/expqueue
Apps[]=se7enxweb/eztags
Apps[]=se7enxweb/xrowmetadata

[Categories]
# Category identifier=Label. An app belongs to the first category one of whose keywords is in its name,
# description or Packagist keywords; else to the category of its package type.
List[]
List[content]=Content and editing
List[layouts]=Layouts and design
List[media]=Media and images
List[search]=Search and SEO
List[commerce]=Commerce
List[newsletter]=Newsletter and mail
List[security]=Security and users
List[data]=Import, export and data
List[developer]=Developer tools
List[operations]=Operations and updates
List[extensions]=Other extensions
List[libraries]=Libraries
List[projects]=Projects and kernels
Keywords[]
Keywords[content]=content;editor;xml;ezoe;richtext;autosave;tags;eztags;selection;binaryfile;birthday;class;owner;powercontent
Keywords[layouts]=layout;theme;design;template;block;zone;flow;ezflow;ezwebin;demo;menu
Keywords[media]=image;media;video;gallery;upload;multiupload;ezie;gmap;map;location
Keywords[search]=search;seo;sitemap;metadata;solr;find;statistics;analytics
Keywords[commerce]=shop;paypal;payment;commerce;cart;order;coupon;checkout
Keywords[newsletter]=newsletter;mail;syndication;rss;feed
Keywords[security]=security;shield;captcha;recaptcha;hcaptcha;2fa;authentication;login;password;ldap;sso;oauth
Keywords[data]=import;export;csv;extract;sqli;migration;odf;data
Keywords[developer]=developer;debug;code;api;rest;graphql;query;console;components;translator
Keywords[operations]=update;git;backup;queue;cron;cache;cluster;deploy;velocity;installer;server
TypeCategory[]
TypeCategory[exponential-extension]=extensions
TypeCategory[ezpublish-legacy-extension]=extensions
TypeCategory[library]=libraries
TypeCategory[metapackage]=libraries
TypeCategory[project]=projects
TypeCategory[ezpublish-legacy]=projects

[Curated]
# Hand-written entries of the site (an extension directory of content objects, such as exponential.earth's
# /extensions): found by their package name, shown on the app's page above the sources' data and on Discover by
# their directory category (the parent folder). Read with the visibility ignored, so the directory can be hidden
# once the store shows it. An entry without a package name is listed as "not yet packaged". doc/CONFIGURATION.md.
Enabled=disabled
# The root of the entries: a node id, or the remote id of its object (the remote id wins when both are set)
RootNodeID=
RootRemoteID=
ClassIdentifier=project
# The entries are kept in <var>/appstore/curated.json until something below the root changes, its settings change,
# or this many seconds pass (the refresh builds them again)
CacheTTL=3600
# The attribute of each role in that class
Attributes[]
Attributes[package]=composer
Attributes[brief]=brief
Attributes[intro]=intro
Attributes[version]=version
Attributes[status]=status
Attributes[compatible]=compatible_with
Attributes[url]=external_url
Attributes[image]=screenshot
Attributes[icon]=icon
Attributes[screenshots]=screenshots

[Install]
# How an app is installed, updated and rolled back (doc/INSTALLING_APPS.md):
#   composer: composer require of the exact version, with a snapshot of composer.json and composer.lock taken
#             before (ezupdate), so a rollback restores both and runs composer install;
#   git:      a clone of the package's repository at the release tag in extension/<name> (git_manager), so a
#             rollback checks out the commit that was there before.
# disabled: the store is browsed, nothing is installed from the administration; every install button and run shows
# DisabledNote instead (for a site whose nodes an install cannot reach yet). Default: enabled.
Enabled=enabled
DisabledNote=
DefaultMethod=composer
Methods[]
Methods[]=composer
Methods[]=git
# Local changes in a git working copy or a package installed from source: refuse (stop the run) or stash
# (git stash, kept in that repository, listed in the run's log).
LocalChanges=refuse
# Every node of the site (settings/cluster.ini [ClusterSettings] HostList[]) runs the same step, one after the
# other; a site without cluster.ini runs it here only. A failure on one node rolls back the nodes done before.
AllNodes=enabled
# After the step on each node: autoloads, caches; then exp:cluster:deploy (or exp:velocity deploy here), which
# reloads PHP-FPM and restarts Velocity where a node runs it.
Deploy=enabled
# More options of that deploy, e.g. --packer.
# Run as the site user, the deploy cannot reload PHP-FPM or restart Velocity: each node then touches this file (relative
# to the root) when it exists, for a reload service an administrator installs there (doc/INSTALLING_APPS.md).
ReloadTrigger=var/appstore/reload.trigger
DeployOptions[]
# fpm or velocity: how this installation is served, for a site without cluster.ini hosts (one local node).
LocalEngine=fpm
# auto: the command line runs it directly, the admin within the request when every node is this machine, else as a
# job of expqueue (run as the site user, which reaches the other nodes with its own ssh key); expqueue; sync: the run
# happens within the
# request (long runs may need a higher max_execution_time).
Runner=auto
# Never removed from the App Store (package names or extension directories): the store, its tools, the kernel.
KeepInstalled[]
KeepInstalled[]=se7enxweb/exp_app_store
KeepInstalled[]=exp_app_store
KeepInstalled[]=se7enxweb/ezupdate
KeepInstalled[]=ezupdate
KeepInstalled[]=se7enxweb/git_manager
KeepInstalled[]=git_manager
KeepInstalled[]=se7enxweb/expqueue
KeepInstalled[]=expqueue
KeepInstalled[]=se7enxweb/exponential
KeepInstalled[]=composer/installers
KeepInstalled[]=se7enxweb/exponential-legacy-installer
# A tree sync that mirrors this installation from another node (a dev tree pulled with --delete) must neither run during
# a run nor undo it afterwards. Relative to the root, empty to switch off:
# SyncHold: holds the run id while a run goes on (every node; emptied when it ends, also after a failure);
# SyncWriteback: the paths a run changed, appended per node, for the sync to push upstream before its next pull.
SyncHold=var/appstore/sync.hold
SyncWriteback=var/appstore/sync-writeback.list
# Finished runs (history, logs) kept.
KeepRuns=200
# The name of a secret (Setup > Secrets) holding an SSH key or token for private git repositories, per host:
# KeySecret[github.com]=appstore_github_deploy_key
KeySecret[]

[Market]
# Buying apps from the admin (policy appstore/buy): the App Markets (exp_app_market) whose apps the app pages offer
# with a Buy button. The checkout runs on the store; back here, the license key is claimed from that store only and
# kept in the secret store (Setup > Secrets) as appstore_license_<vendor>_<name>, then the app installs itself with
# Composer, the key handed to Composer for that run only. Stores[<id>]=<https address of the store site>.
Enabled=enabled
Stores[]
Stores[sevenx]=https://appstore.se7enx.com
Stores[exponential]=https://appstore.exponential.earth

*/ ?>
