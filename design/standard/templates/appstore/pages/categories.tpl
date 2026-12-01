{* Categories: every category with its count, or one category's apps. $data: list, or apps, total, label, category. *}
{if $data.category}
<nav class="a4-crumbs" aria-label="{'Where you are'|i18n( 'extension/exp_app_store' )}"><a href={'appstore/view/categories'|ezurl}>{'Categories'|i18n( 'extension/exp_app_store' )}</a> <span class="a4-icon a4-bi-chevron-right is-small" aria-hidden="true"></span> <span aria-current="page">{$data.label|wash}</span></nav>
<header class="a4-pagehead a4-appstore-head">
    <div class="a4-pagehead-main"><h1 class="a4-pagehead-title">{$data.label|wash}</h1>
        <p class="a4-pagehead-sub">{'%count apps'|i18n( 'extension/exp_app_store', '', hash( '%count', $data.total ) )}</p></div>
</header>
{include uri='design:appstore/parts/grid.tpl' apps=$data.apps}
{include uri='design:appstore/parts/pager.tpl' base=concat( 'appstore/view/categories/(category)/', $data.category ) offset=$offset per_page=$per_page total=$data.total}
{else}
<header class="a4-pagehead a4-appstore-head">
    <div class="a4-pagehead-main"><h1 class="a4-pagehead-title">{'Categories'|i18n( 'extension/exp_app_store' )}</h1>
        <p class="a4-pagehead-sub">{'Apps by what they do.'|i18n( 'extension/exp_app_store' )}</p></div>
</header>
<ul class="a4-appstore-categories">
    {foreach $data.list as $as_category}
    <li><a class="a4-appstore-category is-tint-{$as_category.tint}" href={concat( 'appstore/view/categories/(category)/', $as_category.id )|ezurl}>
        <span class="a4-appstore-category-title">{$as_category.label|wash}</span>
        <span class="a4-appstore-category-count">{'%count apps'|i18n( 'extension/exp_app_store', '', hash( '%count', $as_category.count ) )}</span>
        <span class="a4-appstore-category-top">{'Most downloaded:'|i18n( 'extension/exp_app_store' )} {$as_category.top.title|wash}</span>
    </a></li>
    {/foreach}
</ul>
{/if}
