{* A package name as the link to its app page: vendor/name opens app-detail/(vendor)/<v>/(package)/<p>, an extension
   installed as plain files (extension:<dir>) opens app-detail/(extension)/<dir>; the page tells when no source
   knows it. Parameters: name, title, class (optional). *}
{if $name|contains( '/' )}{def $as_parts = $name|explode( '/' )}<a{if is_set( $class )} class="{$class|wash}"{/if} href={concat( 'appstore/view/app-detail/(vendor)/', $as_parts[0], '/(package)/', $as_parts[1] )|ezurl}>{$title|wash}</a>{undef $as_parts}{elseif $name|begins_with( 'extension:' )}<a{if is_set( $class )} class="{$class|wash}"{/if} href={concat( 'appstore/view/app-detail/(extension)/', $name|extract( 10 ) )|ezurl}>{$title|wash}</a>{else}{$title|wash}{/if}
