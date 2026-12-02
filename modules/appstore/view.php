<?php
/**
 * One App Store page: appstore/<page>.tpl inside the store's frame (appstore/page.tpl). Every page reads its data
 * here, from the sources (Packagist.org ...), the library (what this site has installed) and the runs. The address
 * part (mode)/static or (mode)/dynamic overrides appstore.ini [AppStore] Mode for one request.
 *
 * No function or class is declared here, so the script can run many times in one PHP process (Velocity).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_store
 */

require_once __DIR__ . '/../../classes/classes.php';
// a persistent worker (Velocity) keeps the classes' memos from request to request: each request starts afresh
if ( method_exists( 'expAppStoreHttp', 'resetMemo' ) ) // a worker started before this version has the older class
{
    expAppStoreHttp::resetMemo();
}
expAppStoreSources::reset();
expAppStoreCatalog::reset();
expAppStore::setMode( null );

$Module = $Params['Module'];
$page = (string)$Params['Page'];
if ( $page === '' )
{
    $page = 'discover';
}
if ( $page !== 'search' && !in_array( $page, expAppStore::pages(), true ) )
{
    return $Module->handleError( eZError::KERNEL_NOT_AVAILABLE, 'kernel' );
}
$asked = isset( $Params['Mode'] ) ? (string)$Params['Mode'] : '';
$modeParam = '';
if ( in_array( $asked, array( 'static', 'dynamic' ), true ) )
{
    expAppStore::setMode( $asked );
    $modeParam = '/(mode)/' . $asked;
}
$mode = expAppStore::mode();
$perPage = max( 6, (int)expAppStore::setting( 'AppStore', 'PerPage', 24 ) );
$offset = isset( $Params['Offset'] ) ? max( 0, (int)$Params['Offset'] ) : 0;
$vendor = isset( $Params['Vendor'] ) ? strtolower( (string)$Params['Vendor'] ) : '';
$package = isset( $Params['Package'] ) ? strtolower( (string)$Params['Package'] ) : '';
$appName = $vendor !== '' && $package !== '' ? $vendor . '/' . $package : '';
$data = array();
$error = '';

switch ( $page )
{
    case 'discover':
        $data = expAppStoreCatalog::discover( 12 );
        break;

    case 'search':
        $query = isset( $Params['Query'] ) ? trim( urldecode( (string)$Params['Query'] ) ) : '';
        $scope = isset( $Params['Scope'] ) && $Params['Scope'] === 'all' ? 'all' : 'exponential';
        $result = array( 'results' => array(), 'total' => 0, 'page' => 1, 'pages' => 1, 'error' => null );
        if ( $query !== '' )
        {
            $result = expAppStoreSources::search( $query, (int)floor( $offset / $perPage ) + 1, $perPage, '',
                $scope === 'all' ? '' : 'ezpublish-legacy-extension' );
        }
        $result['results'] = expAppStoreCatalog::markAll( $result['results'] );
        $data = array( 'query' => $query, 'query_url' => rawurlencode( $query ), 'scope' => $scope, 'result' => $result );
        $error = (string)$result['error'];
        break;

    case 'app-detail':
        if ( !expAppStore::isPackageName( $appName ) )
        {
            return $Module->handleError( eZError::KERNEL_NOT_AVAILABLE, 'kernel' );
        }
        $app = expAppStoreSources::app( $appName );
        if ( !$app )
        {
            $error = expAppStoreHttp::$error ? expAppStoreHttp::$error : 'No source has ' . $appName;
            $data = array( 'name' => $appName, 'app' => null );
            break;
        }
        $app = expAppStoreCatalog::mark( $app );
        $installed = expAppStoreCatalog::installed();
        $row = expAppStoreInstaller::installedRow( $appName, $app );
        $releases = array_slice( expAppStoreGitHub::releases( $app['repository'] ), 0, 6 );
        $data = array(
            'app'       => $app,
            'row'       => $row,
            'releases'  => $releases,
            'versions'  => array_slice( $app['stable_versions'], 0, 20 ),
            'runs'      => expAppStoreRun::fetchList( 10, $appName ),
            'methods'   => (array)expAppStore::setting( 'Install', 'Methods', array( 'composer' ) ),
            'default_method' => $row && $row['method'] === 'git' ? 'git' : (string)expAppStore::setting( 'Install', 'DefaultMethod', 'composer' ),
            'nodes'     => array_keys( expAppStoreNodes::load()['hosts'] ),
            'local_changes' => (string)expAppStore::setting( 'Install', 'LocalChanges', 'refuse' ),
            'github'    => expAppStoreGitHub::slug( $app['repository'] ),
            'categories' => expAppStore::categories(),
            'blocked'   => expAppStoreRun::blockedReason(),
            'runner'    => expAppStoreRun::runner(),
        );
        break;

    case 'remove':
        // the confirmation of a removal: what goes, how, on which nodes, and why it cannot when it cannot
        $extensionParam = isset( $Params['Extension'] ) ? (string)$Params['Extension'] : '';
        $removeName = $appName !== '' ? $appName : ( preg_match( '/^[A-Za-z0-9_][A-Za-z0-9_.-]{0,63}$/', $extensionParam ) ? 'extension:' . $extensionParam : '' );
        if ( $removeName === '' )
        {
            return $Module->handleError( eZError::KERNEL_NOT_AVAILABLE, 'kernel' );
        }
        $installed = expAppStoreCatalog::installed();
        $row = isset( $installed[$removeName] ) ? $installed[$removeName] : null;
        if ( !$row && $extensionParam !== '' )
        {
            foreach ( $installed as $candidate )
            {
                if ( $candidate['extension'] === $extensionParam )
                {
                    $row = $candidate;
                    break;
                }
            }
        }
        $refusal = $row ? expAppStoreInstaller::removeRefusal( $row, eZExtension::activeExtensions() ) : $removeName . ' is not installed';
        $data = array(
            'name'    => $row ? $row['name'] : $removeName,
            'row'     => $row,
            'refusal' => $refusal,
            'nodes'   => array_keys( expAppStoreNodes::load()['hosts'] ),
            'runs'    => expAppStoreRun::fetchList( 5, $row ? $row['name'] : $removeName ),
            'blocked' => expAppStoreRun::blockedReason(),
            'self_url' => '/appstore/view/remove/' . ( $appName !== '' ? '(vendor)/' . $vendor . '/(package)/' . $package : '(extension)/' . $extensionParam ),
            'app_url' => $row && expAppStore::isPackageName( $row['name'] )
                ? 'appstore/view/app-detail/(vendor)/' . strtok( $row['name'], '/' ) . '/(package)/' . substr( $row['name'], strpos( $row['name'], '/' ) + 1 ) : '',
        );
        break;

    case 'library':
        $library = new expAppStoreLibrary();
        $rows = $library->cachedRows();
        $filter = isset( $Params['Filter'] ) ? (string)$Params['Filter'] : 'apps';
        $filters = array( 'apps', 'extensions', 'active', 'inactive', 'git', 'libraries', 'all' );
        if ( !in_array( $filter, $filters, true ) )
        {
            $filter = 'apps';
        }
        $shown = array_values( array_filter( $rows, function ( $row ) use ( $filter )
        {
            switch ( $filter )
            {
                case 'apps':       return $row['extension'] !== '' || $row['direct'];
                case 'extensions': return $row['extension'] !== '';
                case 'active':     return $row['active'];
                case 'inactive':   return $row['extension'] !== '' && !$row['active'];
                case 'git':        return $row['method'] === 'git' || $row['git'];
                case 'libraries':  return $row['extension'] === '';
                default:           return true;
            }
        } ) );
        $data = array( 'rows' => $shown, 'summary' => expAppStoreLibrary::summary( $rows ), 'filter' => $filter, 'filters' => $filters );
        $data['cache_key'] = sha1( $library->stateKey() . '|' . $filter . '|' . (int)expAppStore::canInstall() . '|' . eZLocale::instance()->localeFullCode() );
        break;

    case 'updates':
        $library = new expAppStoreLibrary();
        $data = expAppStoreUpdates::cached( $library );
        $data['stale'] = expAppStoreHttp::$stale;
        $data['runs'] = expAppStoreRun::fetchList( 5 );
        $data['blocked'] = expAppStoreRun::blockedReason();
        $data['cache_key'] = sha1( $library->stateKey() . '|' . @filemtime( expAppStore::runDir() . '/refresh.json' ) . '|' . $data['blocked'] . '|' . (int)expAppStore::canInstall() . '|' . eZLocale::instance()->localeFullCode() );
        break;

    case 'downloads':
        $data = expAppStoreCatalog::downloads( 50 );
        break;

    case 'categories':
        $category = isset( $Params['Category'] ) ? (string)$Params['Category'] : '';
        $labels = expAppStore::categories();
        if ( $category !== '' && isset( $labels[$category] ) )
        {
            $data = expAppStoreCatalog::category( $category, (int)floor( $offset / $perPage ) + 1, $perPage );
            $data['category'] = $category;
            $data['label'] = $labels[$category];
        }
        else
        {
            $data = array( 'category' => '', 'list' => expAppStoreCatalog::categories() );
        }
        break;

    case 'sources':
        $list = array();
        foreach ( expAppStoreSources::all() as $id => $source )
        {
            $list[] = array( 'id' => $id, 'name' => $source->name(), 'type' => $source->type(), 'url' => $source->url(),
                             'vendors' => $source->vendors(), 'types' => $source->types(), 'class' => get_class( $source ) );
        }
        $cacheFiles = glob( expAppStore::cacheDir() . '/*/*.json' ) ?: array();
        $newest = 0;
        foreach ( $cacheFiles as $file )
        {
            $newest = max( $newest, (int)filemtime( $file ) );
        }
        $data = array(
            'sources'  => $list,
            'errors'   => expAppStoreSources::$errors,
            'types'    => (array)expAppStore::setting( 'SourceTypes', 'Types', array() ),
            'cache'    => array( 'dir' => expAppStore::cacheDir(), 'files' => count( $cacheFiles ), 'newest' => $newest ),
            'ttl'      => (array)expAppStore::setting( 'Cache', 'TTL', array() ),
            'refresh'  => expAppStore::readJson( expAppStore::runDir() . '/refresh.json' ),
            'github_token' => (string)expAppStore::setting( 'GitHub', 'TokenSecret', '' ) !== '',
        );
        break;

    case 'history':
        $data = array( 'runs' => expAppStoreRun::fetchList( 100, $appName ), 'package' => $appName );
        break;

    case 'history-detail':
        $run = isset( $Params['Run'] ) ? expAppStoreRun::fetch( (string)$Params['Run'] ) : null;
        if ( !$run )
        {
            return $Module->handleError( eZError::KERNEL_NOT_AVAILABLE, 'kernel' );
        }
        $log = $run->log();
        $data = array( 'run' => $run->data, 'log' => $log, 'log_length' => strlen( $log ),
                       'blocked' => expAppStoreRun::blockedReason(),
                       'can_roll_back' => $run->data['action'] !== 'rollback' && $run->data['status'] === 'finished' && $run->data['rolled_back_by'] === '',
                       'running' => in_array( $run->data['status'], array( 'queued', 'running' ), true ) );
        break;

    case 'develop':
        $data = array( 'vendors' => array(), 'types' => (array)expAppStore::setting( 'Categories', 'TypeCategory', array() ) );
        foreach ( expAppStoreSources::all() as $source )
        {
            $data['vendors'] = array_merge( $data['vendors'], $source->vendors() );
        }
        break;

    case 'information':
        $extensionInfo = function ( $name )
        {
            $dir = eZExtension::baseDirectory() . '/' . $name;
            return array( 'present' => is_dir( $dir ), 'version' => is_dir( $dir ) ? expAppStoreLibrary::extensionVersion( $dir ) : '',
                          'active' => in_array( $name, eZExtension::activeExtensions(), true ) );
        };
        $nodes = expAppStoreNodes::load();
        $data = array(
            'version'    => expAppStoreLibrary::extensionVersion( expAppStore::extensionDir() ),
            'mode'       => $mode,
            'runner'     => expAppStoreRun::runner(),
            'blocked'    => expAppStoreRun::blockedReason(),
            'nodes'      => $nodes,
            'tools'      => array(
                'ezupdate'    => $extensionInfo( 'ezupdate' ) + array( 'ready' => class_exists( 'eZUpdateSnapshot' ) ),
                'git_manager' => $extensionInfo( 'git_manager' ) + array( 'ready' => class_exists( 'GitManagerWorkingCopy' ) ),
                'expqueue'    => $extensionInfo( 'expqueue' ) + array( 'ready' => class_exists( 'expQueue' ) ),
            ),
            'cluster_kernel' => class_exists( 'expClusterRemote' ),
            'methods'    => (array)expAppStore::setting( 'Install', 'Methods', array() ),
            'default_method' => (string)expAppStore::setting( 'Install', 'DefaultMethod', 'composer' ),
            'local_changes' => (string)expAppStore::setting( 'Install', 'LocalChanges', 'refuse' ),
            'deploy'     => (string)expAppStore::setting( 'Install', 'Deploy', 'enabled' ),
            'can_install' => expAppStore::canInstall(),
        );
        break;
}

$tpl = eZTemplate::factory();
$tpl->setVariable( 'page', $page );
$tpl->setVariable( 'data', $data );
$tpl->setVariable( 'error', $error );
$tpl->setVariable( 'mode', $mode );
$tpl->setVariable( 'mode_param', $modeParam );
$tpl->setVariable( 'other_mode', $mode === 'static' ? 'dynamic' : 'static' );
$tpl->setVariable( 'can_install', expAppStore::canInstall() );
$tpl->setVariable( 'per_page', $perPage );
$tpl->setVariable( 'offset', $offset );
$tpl->setVariable( 'stale', expAppStoreHttp::$stale );
$tpl->setVariable( 'categories', expAppStore::categories() );
$tpl->setVariable( 'pages', expAppStore::pages() );
$http = eZHTTPTool::instance();
$tpl->setVariable( 'flash_error', $http->hasSessionVariable( 'AppStoreError' ) ? (string)$http->sessionVariable( 'AppStoreError' ) : '' );
$http->removeSessionVariable( 'AppStoreError' );

$titles = array( 'discover' => 'Discover', 'search' => 'Search', 'app-detail' => 'App', 'library' => 'Library', 'updates' => 'Updates',
                 'downloads' => 'Downloads', 'categories' => 'Categories', 'sources' => 'Sources', 'history' => 'History',
                 'history-detail' => 'Run', 'develop' => 'Develop', 'information' => 'Information', 'remove' => 'Remove' );
$Result = array();
$Result['content'] = $tpl->fetch( 'design:appstore/page.tpl' );
$Result['path'] = array(
    array( 'url' => 'appstore/view/discover', 'text' => ezpI18n::tr( 'extension/exp_app_store', 'App Store' ) ),
    array( 'url' => false, 'text' => $page === 'app-detail' && $appName !== '' ? $appName : ezpI18n::tr( 'extension/exp_app_store', $titles[$page] ) ),
);
$Result['navigation_part'] = 'expappstorenavigationpart';
// No admin sidebar: the App Store brings its own navigation. The scripts the templates require (ezscript_require:
// javascript/appstore.js) are kept in the module's persistent variable, which the pagelayout's ezscript_load prints:
// a persistent variable set here without them dropped the store's script, so its shelf arrows, confirmations, run
// progress and the left column tab did nothing.
$persistent = class_exists( 'ezjscPackerTemplateFunctions' ) ? ezjscPackerTemplateFunctions::getPersistentVariable() : null;
$Result['content_info'] = array( 'persistent_variable' => array_merge( is_array( $persistent ) ? $persistent : array(),
                                                                       array( 'left_menu' => false, 'extra_menu' => false ) ) );
