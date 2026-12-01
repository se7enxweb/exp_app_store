{* App cards in a wrapping grid (a category, the search results). Parameters: apps. *}
<ul class="a4-appstore-grid">
    {foreach $apps as $app}{include uri='design:appstore/parts/app_card.tpl' app=$app}{/foreach}
</ul>
