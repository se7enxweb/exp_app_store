{* Library: what this site has installed, from composer.lock, installed.json and the extension directories.
   $data: rows, summary, filter, filters. *}
<header class="a4-pagehead a4-appstore-head">
    <div class="a4-pagehead-main">
        <h1 class="a4-pagehead-title">{'Library'|i18n( 'extension/exp_app_store' )}</h1>
        <p class="a4-pagehead-sub">{'What this site has installed: Composer packages and extensions, read from composer.lock and the extension directories.'|i18n( 'extension/exp_app_store' )}</p>
    </div>
</header>
<ul class="a4-figures a4-appstore-figures">
    <li class="a4-figure"><strong>{$data.summary.total}</strong> <span>{'installed'|i18n( 'extension/exp_app_store' )}</span></li>
    <li class="a4-figure"><strong>{$data.summary.extensions}</strong> <span>{'extensions'|i18n( 'extension/exp_app_store' )}</span></li>
    <li class="a4-figure"><strong>{$data.summary.active}</strong> <span>{'active'|i18n( 'extension/exp_app_store' )}</span></li>
    <li class="a4-figure"><strong>{$data.summary.libraries}</strong> <span>{'libraries'|i18n( 'extension/exp_app_store' )}</span></li>
    <li class="a4-figure"><strong>{$data.summary.git}</strong> <span>{'git working copies'|i18n( 'extension/exp_app_store' )}</span></li>
</ul>
<nav aria-label="{'Show'|i18n( 'extension/exp_app_store' )}">
<ul class="a4-tabs">
    {foreach $data.filters as $as_filter}
    <li><a href={concat( 'appstore/view/library/(filter)/', $as_filter, $sort.param )|ezurl}{if $as_filter|eq( $data.filter )} class="is-current" aria-current="page"{/if}>{$as_filter|i18n( 'extension/exp_app_store' )|wash}</a></li>
    {/foreach}
</ul>
</nav>
{* the table, kept until the library changes (its state key) or the filter does *}
{cache-block keys=array( 'appstore-library', $data.cache_key, $sort.sort, $sort.order ) ignore_content_expiry}
<div class="a4-table-wrap">
<table class="a4-table a4-appstore-table">
    <thead><tr>
        {include uri='design:appstore/parts/th.tpl' key='app' label='App'|i18n( 'extension/exp_app_store' ) sort=$sort}
        {include uri='design:appstore/parts/th.tpl' key='version' label='Version'|i18n( 'extension/exp_app_store' ) sort=$sort}
        {include uri='design:appstore/parts/th.tpl' key='released' label='Released'|i18n( 'extension/exp_app_store' ) sort=$sort}
        {include uri='design:appstore/parts/th.tpl' key='method' label='Installed with'|i18n( 'extension/exp_app_store' ) sort=$sort}
        {include uri='design:appstore/parts/th.tpl' key='extension' label='Extension'|i18n( 'extension/exp_app_store' ) sort=$sort}
        {include uri='design:appstore/parts/th.tpl' key='required' label='Required by the site'|i18n( 'extension/exp_app_store' ) sort=$sort}
        {if $can_install}<th scope="col"><span class="a4-sr-only">{'Remove'|i18n( 'extension/exp_app_store' )}</span></th>{/if}
    </tr></thead>
    <tbody>
    {foreach $data.rows as $as_row}
    <tr>
        <td><span class="a4-appstore-cell-app">{include uri='design:appstore/parts/tile.tpl' name=$as_row.name title=$as_row.title tint=$as_row.tint}
            <span><strong>{include uri='design:appstore/parts/app_link.tpl' name=$as_row.name title=$as_row.title}</strong><br /><span class="a4-muted">{$as_row.name|wash}</span></span></span></td>
        <td><code class="a4-appstore-mono">{$as_row.version|wash}</code>{if $as_row.git}{if $as_row.git.tag}{elseif $as_row.git.branch} <span class="a4-tag">{$as_row.git.branch|wash}</span>{/if}{/if}</td>
        <td>{if $as_row.time}{$as_row.time|l10n( 'shortdate' )}{else}<span class="a4-muted">–</span>{/if}</td>
        <td>{if $as_row.method|eq( 'files' )}<span class="a4-badge is-warn">{'installed as files'|i18n( 'extension/exp_app_store' )}</span>{else}{$as_row.method|wash}{/if}</td>
        <td>{if $as_row.extension}{$as_row.extension|wash} {if $as_row.active}<span class="a4-badge is-ok">{'active'|i18n( 'extension/exp_app_store' )}</span>{else}<span class="a4-badge">{'off'|i18n( 'extension/exp_app_store' )}</span>{/if}{else}<span class="a4-muted">–</span>{/if}</td>
        <td>{if $as_row.direct}<code class="a4-appstore-mono">{$as_row.constraint|wash}</code>{else}<span class="a4-muted">{'dependency'|i18n( 'extension/exp_app_store' )}</span>{/if}</td>
        {if $can_install}<td>{if or( $as_row.direct, $as_row.method|ne( 'composer' ) )}{if $as_row.name|begins_with( 'extension:' )}<a class="a4-btn a4-btn-small a4-btn-outline-danger" href={concat( 'appstore/view/remove/(extension)/', $as_row.extension )|ezurl}>{'Remove'|i18n( 'extension/exp_app_store' )}</a>{else}{def $as_split = $as_row.name|explode( '/' )}<a class="a4-btn a4-btn-small a4-btn-outline-danger" href={concat( 'appstore/view/remove/(vendor)/', $as_split[0], '/(package)/', $as_split[1] )|ezurl}>{'Remove'|i18n( 'extension/exp_app_store' )}</a>{undef $as_split}{/if}{/if}</td>{/if}
    </tr>
    {/foreach}
    </tbody>
</table>
</div>
{/cache-block}
{if $data.rows|count|eq( 0 )}<div class="a4-empty">{'Nothing here.'|i18n( 'extension/exp_app_store' )}</div>{/if}
