{* Develop: how an extension gets into the App Store. $data: vendors, types. *}
<header class="a4-pagehead a4-appstore-head">
    <div class="a4-pagehead-main">
        <h1 class="a4-pagehead-title">{'Develop'|i18n( 'extension/exp_app_store' )}</h1>
        <p class="a4-pagehead-sub">{'Publish an extension so every Exponential site finds it here.'|i18n( 'extension/exp_app_store' )}</p>
    </div>
</header>
<ol class="a4-steps a4-appstore-steps">
    <li><strong>{'A Composer package'|i18n( 'extension/exp_app_store' )}</strong>
        <p>{'Give the extension a composer.json of the type exponential-extension, with its directory name in extra:'|i18n( 'extension/exp_app_store' )}</p>
        <pre class="a4-pre">{literal}{
    "name": "acme/acme_gallery",
    "type": "exponential-extension",
    "license": "GPL-2.0-or-later",
    "require": { "php": ">=7.4", "se7enxweb/exponential-legacy-installer": "^2.2.6" },
    "extra": { "exponential-extension-name": "acme_gallery" }
}{/literal}</pre>
        <p>{'The installer 2.2.6 and later places this type in extension/. Extensions of the original type ezpublish-legacy-extension keep working and are listed the same.'|i18n( 'extension/exp_app_store' )}</p></li>
    <li><strong>{'Its version in the extension'|i18n( 'extension/exp_app_store' )}</strong>
        <p>{'ezinfo.php (Version) and extension.xml (metadata version) state the release, so the Library shows it for copies installed with git or by hand too.'|i18n( 'extension/exp_app_store' )}</p></li>
    <li><strong>{'Releases as tags'|i18n( 'extension/exp_app_store' )}</strong>
        <p>{'Tag each release (v1.0.0) and publish a GitHub release with notes: the App Store shows them under "What is new". A tag is permanent; fix a mistake with the next release.'|i18n( 'extension/exp_app_store' )}</p></li>
    <li><strong>{'Submit it to Packagist.org'|i18n( 'extension/exp_app_store' )}</strong>
        <p>{'With the GitHub hook, every tag appears in the App Store within the cache time of the sites. This site\'s catalogue lists the vendors:'|i18n( 'extension/exp_app_store' )} {$data.vendors|implode( ', ' )|wash}.</p></li>
    <li><strong>{'Or a private repository'|i18n( 'extension/exp_app_store' )}</strong>
        <p>{'A Composer repository (Satis, Private Packagist) is a source of the type composer in appstore.ini; keys and tokens stay in the secret store (Setup > Secrets).'|i18n( 'extension/exp_app_store' )}</p></li>
</ol>
<div class="a4-notice is-info">{'Coming: packages.exponential.earth, the registry of Exponential apps, with paid apps, licences and reviews.'|i18n( 'extension/exp_app_store' )}</div>
