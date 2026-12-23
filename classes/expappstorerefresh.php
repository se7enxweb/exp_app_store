<?php
/**
 * File containing the expAppStoreRefresh class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_store
 */

/**
 * The refresh the systemd timer runs (share/systemd/exp-appstore-refresh.timer, bin/php/appstore.php refresh): every
 * source's catalogue, the newest release of every installed app, the detail and release notes of the featured and
 * installed apps, asked again so the pages read fresh answers from the cache and never wait for the network.
 */
class expAppStoreRefresh
{
    /**
     * @param callable|null $say gets a line per step
     * @return array catalogue (apps), checked (installed packages), details (app pages), errors
     */
    public static function run( $say = null )
    {
        $report = array( 'catalogue' => 0, 'checked' => 0, 'details' => 0, 'errors' => array() );
        $tell = function ( $line ) use ( $say ) { if ( $say ) call_user_func( $say, $line ); };

        foreach ( expAppStoreSources::all() as $id => $source )
        {
            $apps = $source->catalogue( true );
            $report['catalogue'] += count( $apps );
            $tell( sprintf( 'source %s: %d apps%s', $id, count( $apps ), expAppStoreHttp::$error ? ' (' . expAppStoreHttp::$error . ')' : '' ) );
            if ( !$apps && expAppStoreHttp::$error )
            {
                $report['errors'][] = $id . ': ' . expAppStoreHttp::$error;
            }
        }
        foreach ( expAppStoreSources::$errors as $error )
        {
            $report['errors'][] = $error;
        }

        $library = new expAppStoreLibrary();
        $result = expAppStoreUpdates::check( $library->rows(), null, true );
        $report['checked'] = count( $result['rows'] );
        $tell( sprintf( 'installed: %d checked, %d update(s)', $report['checked'], $result['counts']['update'] ) );

        $names = array_merge( (array)expAppStore::setting( 'Featured', 'Apps', array() ), array_keys( $result['rows'] ) );
        $catalogue = expAppStoreSources::catalogue();
        // every app the store lists (the display rules on): its page's answers fetched now, so no visitor waits for a
        // source on the first view of an app page
        if ( class_exists( 'expAppStoreDisplayRules' ) && expAppStoreDisplayRules::enabled() )
        {
            expAppStoreCatalog::reset();
            $names = array_merge( $names, array_keys( expAppStoreDisplayRules::filter( $catalogue ) ) );
        }
        $github = array();
        foreach ( array_unique( $names ) as $name )
        {
            if ( !isset( $catalogue[$name] ) )
            {
                continue;
            }
            $app = expAppStoreSources::app( $name, '', true );
            if ( $app )
            {
                $report['details']++;
                if ( $app['latest'] !== '' && expAppStoreGitHub::releasesUrl( $app['repository'] ) !== '' )
                {
                    $github[] = $app['repository'];
                }
            }
        }
        $tell( sprintf( 'app pages: %d', $report['details'] ) );
        $report['releases'] = self::releases( array_values( array_unique( $github ) ) );
        $tell( sprintf( 'GitHub releases: %d asked, %d left for the next refresh%s', $report['releases']['asked'], $report['releases']['left'],
                        $report['releases']['limited'] ? ' (' . $report['releases']['limited'] . ')' : '' ) );
        // what the stores sell of every listed app, and of every approved one (a paid app no source lists): an app
        // page shows the stores' offers, and a page request never waits for a store when an answer is kept
        if ( class_exists( 'expAppStoreMarket' ) && expAppStoreMarket::enabled() )
        {
            $market = array_unique( array_merge( $names, class_exists( 'expAppStoreDisplayRules' ) ? expAppStoreDisplayRules::approved() : array() ) );
            $sold = 0;
            foreach ( $market as $name )
            {
                $sold += expAppStoreMarket::offers( $name ) ? 1 : 0;
            }
            $tell( sprintf( 'store offers: %d apps asked, %d sold by a store', count( $market ), $sold ) );
        }
        expAppStore::writeJson( expAppStore::runDir() . '/refresh.json', array( 'time' => time(), 'report' => $report ) );
        // the pages' caches, built now so the first page after a refresh does not build them
        expAppStoreSources::reset();
        expAppStoreSources::catalogue();
        expAppStoreUpdates::cached( new expAppStoreLibrary() );
        // the approved apps no source's catalogue holds (another vendor, a paid app a store sells), fetched now
        $extras = expAppStoreCatalog::approvedExtras( expAppStoreSources::catalogue(), true );
        $tell( sprintf( 'approved apps outside the catalogue: %d', count( $extras ) ) );
        // the site's hand-written entries ([Curated], when the siteaccess of this run has them), read once here
        if ( class_exists( 'expAppStoreCurated' ) && class_exists( 'eZContentObjectTreeNode' ) && expAppStoreCurated::enabled() )
        {
            expAppStoreCurated::reset();
            $tell( sprintf( 'curated entries: %d', count( expAppStoreCurated::all() ) ) );
        }
        return $report;
    }

    /**
     * The GitHub releases of the repositories, the oldest answer (or the one never read) first, until GitHub's rate
     * limit is met: without a token it allows 60 requests an hour, fewer than the store lists apps, so every refresh
     * goes on where the last one stopped, and a limit met is never kept as "no releases".
     *
     * @return array asked, left (not asked: the limit holds), limited (the error of the limit, '' when not met)
     */
    public static function releases( array $repositories )
    {
        $order = array();
        foreach ( $repositories as $index => $repository )
        {
            $order[] = array( expAppStoreHttp::cachedAt( expAppStoreGitHub::releasesUrl( $repository ) ), $index, $repository );
        }
        sort( $order );
        $result = array( 'asked' => 0, 'left' => 0, 'limited' => '' );
        foreach ( $order as $entry )
        {
            if ( $result['limited'] !== '' )
            {
                $result['left']++;
                continue;
            }
            expAppStoreGitHub::releases( $entry[2], true );
            if ( expAppStoreHttp::$limited )
            {
                $result['limited'] = (string)expAppStoreHttp::$error;
                $result['left']++;
                continue;
            }
            $result['asked']++;
        }
        return $result;
    }

    /**
     * Copies the cache into share/snapshot of the extension, the offline data of static mode. Returns the count.
     */
    public static function snapshot()
    {
        $dir = expAppStore::snapshotDir();
        if ( !is_dir( $dir ) )
        {
            mkdir( $dir, 0775, true );
        }
        // the catalogue (vendor lists and their search pages) and the featured apps' pages: what Discover, the
        // categories and the featured apps need, small enough to ship with the extension
        $featured = array_map( 'preg_quote', (array)expAppStore::setting( 'Featured', 'Apps', array() ) );
        $keep = '#/packages/list\.json\?vendor=|/search\.json\?q=[a-z0-9_.-]+&per_page=100&page='
              . ( $featured ? '|/packages/(' . implode( '|', $featured ) . ')\.json$|/p2/(' . implode( '|', $featured ) . ')\.json$' : '' ) . '#';
        $count = 0;
        foreach ( glob( expAppStore::cacheDir() . '/*/*.json' ) ?: array() as $file )
        {
            $data = expAppStore::readJson( $file );
            if ( $data && isset( $data['data'], $data['url'] ) && preg_match( $keep, $data['url'] ) )
            {
                expAppStore::writeJson( $dir . '/' . basename( $file ), array( 'url' => $data['url'], 'data' => $data['data'] ) );
                $count++;
            }
        }
        return $count;
    }
}
