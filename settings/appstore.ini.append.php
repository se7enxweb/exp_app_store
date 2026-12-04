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
# The package types the catalogue lists (empty: every type). Only exponential-extension (owner, 2026-12-03): the same one
# type on every surface; a package of the original type ezpublish-legacy-extension is re-released with the new type first.
Types[]
Types[]=exponential-extension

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

[DisplayRules]
# Which apps the App Store shows (doc/DISPLAY_RULES.md). Every list of apps this site does not have (Discover,
# Categories, Downloads, Search, an app's page, Featured, the curated entries) passes through these rules, whatever
# source an app comes from (Packagist, a registry, a private repository): no other package can show. Library and
# Updates list what this site already has; they are never filtered and show each app's status. The admin App Store
# shows the rules, what each one hides, and why one package is shown or hidden (Information, Display rules).
#
# The rules, in this order (the first that hides an app is the reason given):
#   1. ExcludePackages[]              these names never show
#   2. installed by default           DefaultInstalledPackages[] and, with HideKernelRequirements, what this
#                                     installation requires through KernelPackages[] (ExclusionMode below)
#   3. ExcludePatterns[]              glob or regular expression on vendor/name
#   4. ExcludeTypes[]                 Composer types that never show
#   5. type gate                      exponential-extension only (AllowLegacyType adds ezpublish-legacy-extension)
#   6. status gate                    the official status is in AllowedStatuses[]; Deprecated never shows here
#   7. allow list                     with RequireApproval=enabled, only ApprovedPackages[]
# enabled (the default) or disabled: disabled shows every app of the sources, as before this setting existed.
Enabled=enabled
# enabled (the default): only the packages on ApprovedPackages[] are shown, on every surface that runs this
# extension: appstore.se7enx.com, appstore.exponential.earth and each site's admin App Store.
RequireApproval=enabled
# The owner-reviewed allow list (vendor/name, lower case). PENDING THE OWNER'S APPROVAL: the "small fixed list" of the
# official status list draft (2026-12-03), ten packages, each an exponential-extension labeled Supported or Approved and
# not installed by default in Exponential 6.0.15, plus the paid app expmcp (owner, 2026-12-03). Nothing installed by
# default is on it (exp_app_store, ezupdate and git_manager are). Only the owner approves a change of this list; new
# packages come through a listing request (exp_app_market market/listing), a review, then the owner's approval. A site or siteaccess override of ApprovedPackages[] replaces it.
ApprovedPackages[]
ApprovedPackages[]=se7enxweb/sevenx_payment_stripe
ApprovedPackages[]=se7enxweb/sevenx_paypal
ApprovedPackages[]=se7enxweb/ezauthorize
ApprovedPackages[]=se7enxweb/sevenx_valkey_cache
ApprovedPackages[]=se7enxweb/sevenx_valkey
ApprovedPackages[]=se7enxweb/ticketsystem
ApprovedPackages[]=se7enxweb/ezpm
ApprovedPackages[]=se7enxweb/adminaid
ApprovedPackages[]=se7enxweb/bcurlaliaswithdash
ApprovedPackages[]=se7enxweb/cjw-bootstrap5
# a paid app (subscription), sold by both stores (exp_app_market) and delivered from the registry with a license key: no
# public source lists it, so its entry comes from the stores' answer ([Market] Stores)
ApprovedPackages[]=se7enxweb/expmcp
# enabled: the original extension type ezpublish-legacy-extension passes the type gate too. Default disabled: only
# exponential-extension.
AllowLegacyType=disabled
# The official statuses (owner, 2026-12-03): Supported, Approved, Official Community Project (composer.json "community",
# ezinfo.php 'Community Project') and Deprecated. The status gate lets through supported and approved. A Community
# Project is published on Packagist and the registries but never shown in the stores; deprecated is shown nowhere, not
# even in Library and Updates. An installed Community Project stays in the site's Library and Updates.
AllowedStatuses[]
AllowedStatuses[]=supported
AllowedStatuses[]=approved
# enabled: Official Community Projects pass the status gate too (for later, case by case). Default disabled.
ShowCommunity=disabled
# The store's own status list, over what a package states: PackageStatus[<vendor/name>]=supported|approved|deprecated,
# and ReplacedBy[<vendor/name>]=<what replaces a deprecated one>. A package states its own status in composer.json
# extra.exponential.status (and extra.exponential.replaced-by), ezinfo.php 'Official status' ('Replaced by') and
# extension.xml <status>.
PackageStatus[]
PackageStatus[se7enxweb/exp_app_store]=supported
PackageStatus[se7enxweb/exp_app_market]=supported
# the labels of the allow list (official status list draft, 2026-12-03), until each package states its own
PackageStatus[se7enxweb/sevenx_payment_stripe]=supported
PackageStatus[se7enxweb/sevenx_paypal]=supported
PackageStatus[se7enxweb/ezauthorize]=approved
PackageStatus[se7enxweb/sevenx_valkey_cache]=supported
PackageStatus[se7enxweb/sevenx_valkey]=supported
PackageStatus[se7enxweb/ticketsystem]=supported
PackageStatus[se7enxweb/ezpm]=supported
PackageStatus[se7enxweb/adminaid]=approved
PackageStatus[se7enxweb/bcurlaliaswithdash]=approved
PackageStatus[se7enxweb/cjw-bootstrap5]=supported
ReplacedBy[]
# The status of a package on ApprovedPackages[] that states none: approved (the default), supported, or empty (an
# approved package must then state its status itself).
ApprovedImpliesStatus=approved
# How the default-installed packages are applied:
#   separate (the default): a rule of its own, before the allow list: a package installed by default is hidden even
#                           when ApprovedPackages[] names it, and also with RequireApproval=disabled.
#   combined:               only through the allow list: ApprovedPackages[] minus the default-installed packages.
#                           With RequireApproval=disabled it then hides nothing.
# A component package (ComponentPatterns[]) installed by default is hidden in both modes.
ExclusionMode=separate
# The packages every installation of this release line (Exponential 6.0.15) has: the kernel's own se7enxweb requirements
# (composer.json of se7enxweb/exponential). Maintained per release line; the php-floor packages of each PHP floor are
# listed in doc/DISPLAY_RULES.md and caught by HideKernelRequirements.
DefaultInstalledPackages[]
DefaultInstalledPackages[]=se7enxweb/bcgooglesitemaps
DefaultInstalledPackages[]=se7enxweb/bcwebsitestatistics
DefaultInstalledPackages[]=se7enxweb/birthday
DefaultInstalledPackages[]=se7enxweb/enhancedezbinaryfile
DefaultInstalledPackages[]=se7enxweb/enhancedselection2
DefaultInstalledPackages[]=se7enxweb/exp_app_store
DefaultInstalledPackages[]=se7enxweb/exp_request_shield
DefaultInstalledPackages[]=se7enxweb/expcomponents-archive
DefaultInstalledPackages[]=se7enxweb/expcomponents-authentication
DefaultInstalledPackages[]=se7enxweb/expcomponents-base
DefaultInstalledPackages[]=se7enxweb/expcomponents-cache
DefaultInstalledPackages[]=se7enxweb/expcomponents-configuration
DefaultInstalledPackages[]=se7enxweb/expcomponents-console-tools
DefaultInstalledPackages[]=se7enxweb/expcomponents-database
DefaultInstalledPackages[]=se7enxweb/expcomponents-debug
DefaultInstalledPackages[]=se7enxweb/expcomponents-event-log
DefaultInstalledPackages[]=se7enxweb/expcomponents-feed
DefaultInstalledPackages[]=se7enxweb/expcomponents-image-conversion
DefaultInstalledPackages[]=se7enxweb/expcomponents-mail
DefaultInstalledPackages[]=se7enxweb/expcomponents-mvc-tools
DefaultInstalledPackages[]=se7enxweb/expcomponents-persistent-object
DefaultInstalledPackages[]=se7enxweb/expcomponents-signal-slot
DefaultInstalledPackages[]=se7enxweb/expcomponents-system-information
DefaultInstalledPackages[]=se7enxweb/expcomponents-webdav
DefaultInstalledPackages[]=se7enxweb/exponential-legacy-installer
DefaultInstalledPackages[]=se7enxweb/expui
DefaultInstalledPackages[]=se7enxweb/ezautosave
DefaultInstalledPackages[]=se7enxweb/ezdemo
DefaultInstalledPackages[]=se7enxweb/ezflow
DefaultInstalledPackages[]=se7enxweb/ezgmaplocation
DefaultInstalledPackages[]=se7enxweb/ezie
DefaultInstalledPackages[]=se7enxweb/ezmbpaex
DefaultInstalledPackages[]=se7enxweb/ezmultiupload
DefaultInstalledPackages[]=se7enxweb/ezoracle
DefaultInstalledPackages[]=se7enxweb/ezpaypal
DefaultInstalledPackages[]=se7enxweb/ezprestapi
DefaultInstalledPackages[]=se7enxweb/ezstarrating
DefaultInstalledPackages[]=se7enxweb/ezupdate
DefaultInstalledPackages[]=se7enxweb/ezurlmultisite
DefaultInstalledPackages[]=se7enxweb/ezwebin
DefaultInstalledPackages[]=se7enxweb/hcaptcha
DefaultInstalledPackages[]=se7enxweb/ngclasslist
DefaultInstalledPackages[]=se7enxweb/owsimpleoperator
DefaultInstalledPackages[]=se7enxweb/powercontent
DefaultInstalledPackages[]=se7enxweb/recaptcha
DefaultInstalledPackages[]=se7enxweb/sevenx_smarty
DefaultInstalledPackages[]=se7enxweb/sevenx_themes_simple
DefaultInstalledPackages[]=se7enxweb/swark
DefaultInstalledPackages[]=se7enxweb/tron
DefaultInstalledPackages[]=se7enxweb/xrowmetadata
# and every package of the php-floor lines (1.0 for PHP 7.4 to 1.3 for PHP 8.4 and later, newest releases 2026-12-03): a
# 6.0.15 installation has the ones of its PHP floor, so none of them is offered anywhere
DefaultInstalledPackages[]=se7enxweb/bccie
DefaultInstalledPackages[]=se7enxweb/cjw_newsletter
DefaultInstalledPackages[]=se7enxweb/cjw_themes_jumper
DefaultInstalledPackages[]=se7enxweb/cjw_tmv
DefaultInstalledPackages[]=se7enxweb/exp_adminui
DefaultInstalledPackages[]=se7enxweb/exp_code
DefaultInstalledPackages[]=se7enxweb/exp_enhanced_link
DefaultInstalledPackages[]=se7enxweb/exp_oe_tiptap
DefaultInstalledPackages[]=se7enxweb/expai
DefaultInstalledPackages[]=se7enxweb/expchangeclass
DefaultInstalledPackages[]=se7enxweb/explayouts
DefaultInstalledPackages[]=se7enxweb/explayouts-api
DefaultInstalledPackages[]=se7enxweb/explayouts-content-browser
DefaultInstalledPackages[]=se7enxweb/explayouts-content-browser-core
DefaultInstalledPackages[]=se7enxweb/explayouts-content-browser-ui
DefaultInstalledPackages[]=se7enxweb/explayouts-core
DefaultInstalledPackages[]=se7enxweb/explayouts-relation-list-query
DefaultInstalledPackages[]=se7enxweb/explayouts-site-api
DefaultInstalledPackages[]=se7enxweb/explayouts-standard
DefaultInstalledPackages[]=se7enxweb/explayouts-tags-query
DefaultInstalledPackages[]=se7enxweb/explayouts-ui
DefaultInstalledPackages[]=se7enxweb/explayouts-ui-api
DefaultInstalledPackages[]=se7enxweb/exponential-editor-assets
DefaultInstalledPackages[]=se7enxweb/expquery-translator
DefaultInstalledPackages[]=se7enxweb/expqueue
DefaultInstalledPackages[]=se7enxweb/expsite-api
DefaultInstalledPackages[]=se7enxweb/expsite-app
DefaultInstalledPackages[]=se7enxweb/expsite-core
DefaultInstalledPackages[]=se7enxweb/expsite-data-media
DefaultInstalledPackages[]=se7enxweb/expsite-installer
DefaultInstalledPackages[]=se7enxweb/expwt
DefaultInstalledPackages[]=se7enxweb/ezodf
DefaultInstalledPackages[]=se7enxweb/ezownerchange
DefaultInstalledPackages[]=se7enxweb/eztags
DefaultInstalledPackages[]=se7enxweb/git_manager
DefaultInstalledPackages[]=se7enxweb/sevenx-themes-media
DefaultInstalledPackages[]=se7enxweb/sevenx_authentication_2fa
DefaultInstalledPackages[]=se7enxweb/sevenx_dse
DefaultInstalledPackages[]=se7enxweb/sqliimport
DefaultInstalledPackages[]=se7enxweb/syndication
DefaultInstalledPackages[]=se7enxweb/twig
DefaultInstalledPackages[]=se7enxweb/xrowextract
# enabled (the default): also hide whatever this installation has as a Composer requirement of one of the
# KernelPackages[] (read from its composer.json and composer.lock), and those packages themselves.
HideKernelRequirements=enabled
KernelPackages[]
KernelPackages[]=se7enxweb/exponential
KernelPackages[]=se7enxweb/exponential-php-floor
# Component libraries (Zeta Components and their Exponential forks). One installed by default is always hidden; one
# that is not may show only when it passes the type, status and approval gates.
ComponentPatterns[]
ComponentPatterns[]=zetacomponents/*
ComponentPatterns[]=se7enxweb/ezc*
ComponentPatterns[]=se7enxweb/expcomponents*
# eZ Platform, Ibexa and Exponential Platform bundles (Symfony bundles for exponential-platform, legacy, nexus, plain):
# not offered in the App Store at this time (owner, 2026-12-03). The rule "platform-bundle" hides every package of a
# PlatformBundleTypes[] type or whose vendor/name matches PlatformBundlePatterns[] (glob or regular expression).
# enabled: let them through to the type, status and approval gates (later).
ShowPlatformBundles=disabled
PlatformBundleTypes[]
PlatformBundleTypes[]=symfony-bundle
PlatformBundleTypes[]=ezplatform-bundle
PlatformBundleTypes[]=ibexa-bundle
PlatformBundlePatterns[]
PlatformBundlePatterns[]=se7enxweb/exponential-platform*
PlatformBundlePatterns[]=~^[a-z0-9_.-]+/.*-bundle$~
PlatformBundlePatterns[]=ezsystems/*
PlatformBundlePatterns[]=ibexa/*
PlatformBundlePatterns[]=~^[a-z0-9_.-]+/ez.*-bundle$~
PlatformBundlePatterns[]=~^[a-z0-9_.-]+/ezplatform~
PlatformBundlePatterns[]=~^[a-z0-9_.-]+/ibexa~
PlatformBundlePatterns[]=netgen/*-bundle

# Mass exclusions. ExcludePatterns[]: a glob (* ? [..]) or a regular expression between two equal delimiters
# (/../, #..#, ~..~), matched on vendor/name. ExcludeTypes[]: Composer types. ExcludePackages[]: exact names.
# Examples:
#   ExcludePatterns[]=zetacomponents/*
#   ExcludePatterns[]=#^se7enxweb/(ezc|expcomponents)#
#   ExcludeTypes[]=metapackage
#   ExcludePackages[]=se7enxweb/ezdemo
ExcludePatterns[]
ExcludeTypes[]
ExcludePackages[]

*/ ?>
