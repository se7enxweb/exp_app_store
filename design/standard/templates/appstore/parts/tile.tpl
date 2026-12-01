{* An app's icon: its initials on a tile of one of the eight chart colours (the same colour for a name everywhere).
   Parameters: name (vendor/name), title, tint (1-8), size ('' or 'is-large'). *}
{def $as_words = $title|explode( ' ' )
     $as_initials = $as_words[0]|extract_left( 1 )|upcase}
{if $as_words|count|gt( 1 )}{set $as_initials = concat( $as_initials, $as_words[1]|extract_left( 1 )|upcase )}{/if}
<span class="a4-appstore-tile is-tint-{$tint|wash}{if is_set( $size )} {$size|wash}{/if}" aria-hidden="true">{$as_initials|wash}</span>
{undef $as_words $as_initials}
