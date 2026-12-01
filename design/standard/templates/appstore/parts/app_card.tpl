{* One app as a card (Discover's shelves, a category, the search results): icon, title, vendor, the description,
   downloads and what this site has of it. The whole card is the link to the app's page.
   Parameters: app. *}
{def $as_parts = $app.name|explode( '/' )}
<li class="a4-appstore-card">
    <a class="a4-card a4-appstore-card-link" href={concat( 'appstore/view/app-detail/(vendor)/', $as_parts[0], '/(package)/', $as_parts[1] )|ezurl}>
        {include uri='design:appstore/parts/tile.tpl' name=$app.name title=$app.title tint=$app.tint}
        <span class="a4-appstore-card-title">{$app.title|wash}</span>
        <span class="a4-appstore-card-vendor a4-muted">{$as_parts[0]|wash}</span>
        <span class="a4-appstore-card-desc">{$app.description|shorten( 110 )|wash}</span>
        <span class="a4-appstore-card-foot">
            <span class="a4-muted" title="{'Downloads'|i18n( 'extension/exp_app_store' )}"><span class="a4-icon a4-bi-download" aria-hidden="true"></span> <span>{$app.downloads_text|wash}</span></span>
            {include uri='design:appstore/parts/state.tpl' app=$app}
        </span>
    </a>
</li>
{undef $as_parts}
