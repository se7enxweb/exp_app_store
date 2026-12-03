# Display rules: which apps the App Store shows

German: [ger-de/DISPLAY_RULES.md](ger-de/DISPLAY_RULES.md)

The App Store reads its apps from sources: Packagist.org, the Exponential registry (packages.exponential.earth), a
private Composer repository. A source can hold any kind of package. The display rules in `appstore.ini
[DisplayRules]` decide which of them a visitor sees. They apply in the same way on every surface that runs this
extension: appstore.se7enx.com, appstore.exponential.earth, and the App Store in each site's administration.

## What the rules cover

Every list of apps that the site does not already have passes through the rules, whatever source the apps come from:

- Discover (Featured, Most downloaded, and the category shelves), Categories, Downloads;
- Search. While the rules are on, a search covers the store's catalogue after the rules, and the "All of Packagist"
  scope is not offered;
- an app's own page. An app the rules hide has no page (404), unless this site has it installed;
- the curated entries of a store site (`[Curated]`). An entry shows only when its package passes the rules.

Library and Updates list what this site already has installed. They are never filtered. They show each app's
official status, and a deprecated app is marked "Deprecated, replaced by ...".

## The three labels

Every package states its official status:

| Status | Meaning | On the store's lists |
| --- | --- | --- |
| **Supported** | Maintained by 7x or the Exponential Foundation as part of the platform, released for the current release line | shown |
| **Approved** | Reviewed and accepted for the store, maintained by its author | shown |
| **Deprecated** | No longer recommended; usually replaced by another package | never shown; marked in Library and Updates |

A package states its status in its metadata. Use all three places, so that the status is readable from the package,
from Packagist and from an installed copy:

- `composer.json`:
  ```json
  "extra": { "exponential": { "status": "supported" } }
  ```
  A deprecated package adds `"replaced-by": "vendor/name"`.
- `ezinfo.php`: `'Official status' => "Supported"` and, for a deprecated one, `'Replaced by' => "vendor/name"`.
- `extension.xml`: `<status>Supported</status>` inside `<metadata>`.

The App Store takes the first status it finds:

1. `PackageStatus[<vendor/name>]`, the store's own list (it overrides what a package says about itself);
2. the package's metadata as the source serves it (`extra.exponential.status`);
3. the copy this site has installed (`ezinfo.php`, `extension.xml`, `composer.json`);
4. `ApprovedImpliesStatus` (default `approved`) for a package on `ApprovedPackages[]` that states none.

## The rules, in order

The first rule that hides an app is the reason given for it.

| # | Rule | Settings | Hides |
| --- | --- | --- | --- |
| 1 | exclude-package | `ExcludePackages[]` | these exact names |
| 2 | default-installed | `DefaultInstalledPackages[]`, `HideKernelRequirements`, `KernelPackages[]`, `ExclusionMode`, `ComponentPatterns[]` | packages every installation already has |
| 3 | exclude-pattern | `ExcludePatterns[]` | names that match a glob or a regular expression |
| 4 | exclude-type | `ExcludeTypes[]` | these Composer types |
| 5 | type | `AllowLegacyType` | every type except `exponential-extension` (and `ezpublish-legacy-extension` when `AllowLegacyType=enabled`) |
| 6 | status | `AllowedStatuses[]`, `PackageStatus[]`, `ReplacedBy[]`, `ApprovedImpliesStatus` | a status other than Supported or Approved, or no status at all. Deprecated always |
| 7 | approval | `RequireApproval`, `ApprovedPackages[]` | with `RequireApproval=enabled`, everything not on the allow list |

`Enabled=disabled` switches every rule off. The store then shows every app of its sources, as it did before 1.1.1.

### The allow list

`RequireApproval=enabled` is the default. Only the packages on `ApprovedPackages[]` are shown. The list is reviewed by
the owner. A package on the list still has to pass rules 1 to 6: being approved does not show a library, a
deprecated package, or a package that every site already has.

### Packages installed by default

These packages already come with every installation, so the store does not offer them:

- `DefaultInstalledPackages[]`: maintained per release line. For Exponential 6.0 this is the kernel's own
  se7enxweb requirements (the `require` of `se7enxweb/exponential`'s composer.json, 48 packages);
- with `HideKernelRequirements=enabled` (the default), also everything that this installation's `composer.json` and
  `composer.lock` list as a requirement of one of the `KernelPackages[]` (`se7enxweb/exponential` and
  `se7enxweb/exponential-php-floor`), and those packages themselves. This picks up the packages of the PHP floor that
  the installation actually uses.

`ExclusionMode` decides how this list combines with the allow list:

- `separate` (the default): a rule of its own, checked before the allow list. A default-installed package is hidden
  even when `ApprovedPackages[]` names it, and also when `RequireApproval=disabled`.
- `combined`: the list only acts through the allow list, so the effective allow list is `ApprovedPackages[]` minus
  the default-installed packages. With `RequireApproval=disabled`, it hides nothing.

The php-floor packages per PHP floor (php-floor 1.3.16, 2026-12-03):

| php-floor line | PHP | se7enxweb packages it adds |
| --- | --- | --- |
| 1.0 | 7.4 | 8 (bccie, cjw_newsletter, expwt, ezodf, eztags, git_manager, syndication, twig) |
| 1.1 | 8.0 | 43 |
| 1.2 | 8.1 to 8.3 | 42 |
| 1.3 | 8.4 and later | 42 |

The kernel documentation lists them by name (`doc/eng-us/supported-extensions.md` in the kernel). To regenerate the
lists, read the kernel's composer.json together with the newest release of each php-floor line on Packagist.

### Component packages (Zeta Components and expcomponents)

`ComponentPatterns[]` names the component libraries: `zetacomponents/*`, `se7enxweb/ezc*` and
`se7enxweb/expcomponents*`. A component package that is installed by default is always hidden, in both exclusion
modes. One that is not installed by default is treated like any other package. It can only show if it passes the
type, status and approval gates, so a plain library (type `library`) never shows.

### Mass exclusions

- `ExcludePatterns[]`: a glob (`*`, `?`, `[..]`) such as `zetacomponents/*`, or a regular expression between two
  equal delimiters (`/../`, `#..#`, `~..~`, flags allowed) such as `#^se7enxweb/(ezc|expcomponents)#`. The match is
  made on `vendor/name`. A regular expression that does not compile never matches, and the Display rules panel lists
  it.
- `ExcludeTypes[]`: Composer types, for example `metapackage`.
- `ExcludePackages[]`: exact names. Checked first, so it wins over everything else, the allow list included.

## Seeing the rules in the administration

App Store > Information > **Display rules** (read only) shows:

- how many apps the sources hold, how many are shown and how many are hidden;
- each rule with its settings, the value in force, and how many apps it hides (an app hidden by several rules counts
  for the first one);
- a lookup, "Why is a package shown or hidden?". Enter `vendor/name` to get the decision, the official status and
  where it came from, and the result of every rule in order. The address of the answer is
  `appstore/view/information/(vendor)/<vendor>/(package)/<name>`.

## The safe default shipped with 1.1.1

The official status list (which packages are Supported, Approved or Deprecated) is a draft waiting for the owner's
approval. Until it is approved, the extension ships with `RequireApproval=enabled` and the draft's "small fixed list"
as the allow list. **The owner still has to confirm this list.**

| Package | Label |
| --- | --- |
| se7enxweb/sevenx_payment_stripe | Supported |
| se7enxweb/sevenx_paypal | Supported |
| se7enxweb/ezauthorize | Approved |
| se7enxweb/sevenx_valkey_cache | Supported |
| se7enxweb/sevenx_valkey | Supported |
| se7enxweb/ticketsystem | Supported |
| se7enxweb/ezpm | Supported |
| se7enxweb/adminaid | Approved |
| se7enxweb/bcurlaliaswithdash | Approved |
| se7enxweb/cjw-bootstrap5 | Supported |

All ten are of type exponential-extension, are not installed by default by the kernel, and are on no exclude list.
Until each one states its own status, `PackageStatus[]` carries its label. The store infrastructure (exp_app_store,
exp_app_market, exp_package_registry) is not offered in the store. A package that an installation requires through
its own kernel composer.json is hidden there by `HideKernelRequirements`. When the owner changes the list, the new list
replaces `ApprovedPackages[]` (in the site's or the siteaccess's appstore.ini override, or in the next release).

## Settings reference

All of them are in `appstore.ini [DisplayRules]`. The shipped file explains each one in place.

| Setting | Default | |
| --- | --- | --- |
| `Enabled` | enabled | the rules at all |
| `RequireApproval` | enabled | only `ApprovedPackages[]` |
| `ApprovedPackages[]` | the ten above (pending the owner) | the allow list |
| `AllowLegacyType` | disabled | let `ezpublish-legacy-extension` through the type gate |
| `AllowedStatuses[]` | supported, approved | deprecated can never be allowed |
| `PackageStatus[<name>]` | the labels of the ten, exp_app_store and exp_app_market | the store's own status list |
| `ReplacedBy[<name>]` | - | what replaces a deprecated package |
| `ApprovedImpliesStatus` | approved | the status of an approved package that states none; empty: it must state one |
| `ExclusionMode` | separate | separate or combined |
| `DefaultInstalledPackages[]` | the kernel's 48 se7enxweb requirements | per release line |
| `HideKernelRequirements` | enabled | also read composer.json and composer.lock |
| `KernelPackages[]` | se7enxweb/exponential, se7enxweb/exponential-php-floor | whose requirements count |
| `ComponentPatterns[]` | zetacomponents/\*, se7enxweb/ezc\*, se7enxweb/expcomponents\* | component libraries |
| `ExcludePatterns[]` | - | glob or regular expression |
| `ExcludeTypes[]` | - | Composer types |
| `ExcludePackages[]` | - | exact names |

To change a setting for one store site only, override it in that siteaccess's `appstore.ini.append.php`. Then clear the INI and
template caches.
