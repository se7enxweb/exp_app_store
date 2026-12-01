{* Downloads: the catalogue by downloads. $data: apps, total_downloads, count. *}
<header class="a4-pagehead a4-appstore-head">
    <div class="a4-pagehead-main">
        <h1 class="a4-pagehead-title">{'Downloads'|i18n( 'extension/exp_app_store' )}</h1>
        <p class="a4-pagehead-sub">{'The catalogue\'s %count apps were downloaded %total times (Packagist.org counts).'|i18n( 'extension/exp_app_store', '', hash( '%count', $data.count, '%total', $data.total_downloads|l10n( 'number' ) ) )|wash}</p>
    </div>
</header>
<div class="a4-table-wrap">
<table class="a4-table a4-appstore-table">
    <thead><tr><th scope="col">#</th><th scope="col">{'App'|i18n( 'extension/exp_app_store' )}</th><th scope="col" class="a4-num">{'Downloads'|i18n( 'extension/exp_app_store' )}</th><th scope="col">{'Here'|i18n( 'extension/exp_app_store' )}</th></tr></thead>
    <tbody>
    {foreach $data.apps as $as_index => $as_app}
    <tr><td class="a4-num">{$as_index|inc}</td>
        <td><span class="a4-appstore-cell-app">{include uri='design:appstore/parts/tile.tpl' name=$as_app.name title=$as_app.title tint=$as_app.tint}
            <span><strong>{include uri='design:appstore/parts/app_link.tpl' name=$as_app.name title=$as_app.title}</strong><br /><span class="a4-muted">{$as_app.description|shorten( 90 )|wash}</span></span></span></td>
        <td class="a4-num">{$as_app.downloads|l10n( 'number' )|wash}</td>
        <td>{include uri='design:appstore/parts/state.tpl' app=$as_app}</td></tr>
    {/foreach}
    </tbody>
</table>
</div>
