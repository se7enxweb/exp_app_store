{* A package name as the link to its app page (a name without vendor, extension:<dir>, is plain text).
   Parameters: name, title. *}
{if $name|contains( '/' )}{def $as_parts = $name|explode( '/' )}<a href={concat( 'appstore/view/app-detail/(vendor)/', $as_parts[0], '/(package)/', $as_parts[1] )|ezurl}>{$title|wash}</a>{undef $as_parts}{else}{$title|wash}{/if}
