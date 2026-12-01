{* History: the runs (installs, updates, rollbacks), newest first. $data: runs, package. *}
<header class="a4-pagehead a4-appstore-head">
    <div class="a4-pagehead-main">
        <h1 class="a4-pagehead-title">{'History'|i18n( 'extension/exp_app_store' )}</h1>
        <p class="a4-pagehead-sub">{'Every install, update and rollback of the App Store on this site, with its log.'|i18n( 'extension/exp_app_store' )}</p>
    </div>
</header>
{if $data.runs|count}
<div class="a4-table-wrap">
<table class="a4-table a4-appstore-table">
    <thead><tr><th scope="col">{'When'|i18n( 'extension/exp_app_store' )}</th><th scope="col">{'What'|i18n( 'extension/exp_app_store' )}</th><th scope="col">{'Nodes'|i18n( 'extension/exp_app_store' )}</th><th scope="col">{'Who'|i18n( 'extension/exp_app_store' )}</th><th scope="col">{'State'|i18n( 'extension/exp_app_store' )}</th></tr></thead>
    <tbody>
    {foreach $data.runs as $as_run}
    <tr><td>{$as_run.created|l10n( 'shortdatetime' )}</td>
        <td><a href={concat( 'appstore/view/history-detail/(run)/', $as_run.id )|ezurl}>{$as_run.label|wash}</a></td>
        <td>{$as_run.nodes|implode( ', ' )|wash}</td><td>{$as_run.user|wash}</td>
        <td>{include uri='design:appstore/parts/run_status.tpl' run=$as_run}</td></tr>
    {/foreach}
    </tbody>
</table>
</div>
{else}
<div class="a4-empty">{'Nothing was installed from the App Store yet.'|i18n( 'extension/exp_app_store' )}</div>
{/if}
