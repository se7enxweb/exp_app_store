<?php
/**
 * The App Store's search form posts here (SearchText, SearchScope); the view redirects to the search page with the
 * words as a view parameter, appstore/view/search/(q)/<words>[/(scope)/all], so a search has an address.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_store
 */

$Module = $Params['Module'];
$http = eZHTTPTool::instance();
$text = $http->hasPostVariable( 'SearchText' ) ? trim( (string)$http->postVariable( 'SearchText' ) ) : '';
$text = trim( preg_replace( '/[^\p{L}\p{N} ._\/-]+/u', ' ', mb_substr( $text, 0, 100 ) ) );
$scope = $http->hasPostVariable( 'SearchScope' ) && $http->postVariable( 'SearchScope' ) === 'all' ? '/(scope)/all' : '';
if ( $text === '' )
{
    return $Module->redirectTo( '/appstore/view/discover' );
}
return $Module->redirectTo( '/appstore/view/search/(q)/' . rawurlencode( $text ) . $scope );
