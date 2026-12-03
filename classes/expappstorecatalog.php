<?php
/**
 * File containing the expAppStoreCatalog class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_store
 */

/**
 * What the store's pages show, put together from the sources and the library: Discover's sections, the
 * categories, and each app marked with what this site has installed.
 */
class expAppStoreCatalog
{
    /** @var array|null name => library row */
    protected static $installed = null;

    /**
     * name => library row of this site (cached for the request).
     */
    public static function installed()
    {
        if ( self::$installed === null )
        {
            $library = new expAppStoreLibrary();
            self::$installed = $library->cachedRows();
        }
        return self::$installed;
    }

    /**
     * An app summary with installed (the version this site has, '' when none), extension and active.
     */
    public static function mark( array $app )
    {
        $installed = self::installed();
        $row = isset( $installed[$app['name']] ) ? $installed[$app['name']] : null;
        // the catalogue's summaries name no release; the update check (its cached answer) knows the newest one of
        // what this site has
        if ( ( !isset( $app['latest'] ) || $app['latest'] === '' ) && $row )
        {
            $checked = self::checked();
            if ( isset( $checked[$app['name']]['latest'] ) )
            {
                $app['latest'] = (string)$checked[$app['name']]['latest'];
            }
        }
        $app['installed'] = $row ? $row['version'] : '';
        $app['installed_method'] = $row ? $row['method'] : '';
        $app['active'] = $row ? $row['active'] : false;
        $app['has_update'] = $row && isset( $app['latest'] ) && expAppStore::isNewer( $app['latest'], $row['version'] );
        return $app;
    }

    public static function markAll( array $apps )
    {
        return array_values( array_map( array( __CLASS__, 'mark' ), $apps ) );
    }

    /**
     * Discover: featured (the [Featured] Apps[] the catalogue has), popular (most downloaded), and one row per
     * category with apps, each at most $perRow apps.
     *
     * @return array hash featured, popular, categories (list of hash id, label, apps), total, stale
     */
    public static function discover( $perRow = 12 )
    {
        $catalogue = self::visible();
        $stale = expAppStoreHttp::$stale;
        $apps = array_values( array_filter( $catalogue, function ( $app ) { return !$app['abandoned']; } ) );
        usort( $apps, function ( $a, $b ) { return $b['downloads'] - $a['downloads']; } );

        $featured = array();
        foreach ( (array)expAppStore::setting( 'Featured', 'Apps', array() ) as $name )
        {
            if ( isset( $catalogue[$name] ) )
            {
                $featured[] = $catalogue[$name];
            }
        }
        $rows = array();
        foreach ( expAppStore::categories() as $id => $label )
        {
            $in = array_values( array_filter( $apps, function ( $app ) use ( $id ) { return $app['category'] === (string)$id; } ) );
            if ( $in )
            {
                $rows[] = array( 'id' => (string)$id, 'label' => $label, 'count' => count( $in ), 'apps' => self::markAll( array_slice( $in, 0, $perRow ) ) );
            }
        }
        return array(
            'featured'   => self::markAll( $featured ),
            'popular'    => self::markAll( array_slice( $apps, 0, $perRow ) ),
            'categories' => $rows,
            'total'      => count( $apps ),
            'stale'      => $stale,
            'errors'     => expAppStoreSources::$errors,
        );
    }

    /**
     * The categories with their number of apps: list of hash id, label, count, top (the most downloaded app).
     */
    public static function categories()
    {
        $counts = array();
        foreach ( self::visible() as $app )
        {
            if ( $app['abandoned'] )
            {
                continue;
            }
            if ( !isset( $counts[$app['category']] ) || $counts[$app['category']]['top']['downloads'] < $app['downloads'] )
            {
                $counts[$app['category']]['top'] = $app;
            }
            $counts[$app['category']]['count'] = isset( $counts[$app['category']]['count'] ) ? $counts[$app['category']]['count'] + 1 : 1;
        }
        $list = array();
        foreach ( expAppStore::categories() as $id => $label )
        {
            if ( isset( $counts[$id] ) )
            {
                $list[] = array( 'id' => (string)$id, 'label' => $label, 'count' => $counts[$id]['count'], 'top' => $counts[$id]['top'],
                                 'tint' => expAppStore::tint( $id ) );
            }
        }
        return $list;
    }

    /**
     * The apps of one category, most downloaded first, one page.
     *
     * @return array hash apps, total, page, pages
     */
    public static function category( $id, $page = 1, $perPage = 24 )
    {
        $apps = array_values( array_filter( self::visible(), function ( $app ) use ( $id ) { return !$app['abandoned'] && $app['category'] === $id; } ) );
        usort( $apps, function ( $a, $b ) { return $b['downloads'] - $a['downloads']; } );
        $page = max( 1, (int)$page );
        return array( 'apps' => self::markAll( array_slice( $apps, ( $page - 1 ) * $perPage, $perPage ) ), 'total' => count( $apps ),
                      'page' => $page, 'pages' => max( 1, (int)ceil( count( $apps ) / $perPage ) ) );
    }

    /**
     * Downloads: the catalogue's apps with their download counts, most downloaded first ($limit 0: all of them).
     */
    public static function downloads( $limit = 50 )
    {
        $apps = array_values( self::visible() );
        usort( $apps, function ( $a, $b ) { return $b['downloads'] - $a['downloads']; } );
        if ( $limit > 0 )
        {
            $apps = array_slice( $apps, 0, $limit );
        }
        $total = 0;
        foreach ( self::visible() as $app )
        {
            $total += $app['downloads'];
        }
        return array( 'apps' => self::markAll( $apps ), 'total_downloads' => $total, 'count' => count( self::visible() ) );
    }

    /** @var array|null name => row of the update check's cached answer */
    protected static $checked = null;

    /**
     * name => row of the update check's last answer (updates.json; nothing is fetched), for the newest release.
     */
    public static function checked()
    {
        if ( self::$checked === null )
        {
            $cached = expAppStore::readJson( expAppStore::runDir() . '/updates.json' );
            self::$checked = $cached && isset( $cached['result']['rows'] ) && is_array( $cached['result']['rows'] ) ? $cached['result']['rows'] : array();
        }
        return self::$checked;
    }

    /** @var array|null the catalogue after the display rules, for this request */
    protected static $visible = null;

    /**
     * The catalogue of every source after the display rules (appstore.ini [DisplayRules]): what Discover,
     * Categories, Downloads and Search may show, keyed by name, each app with its status.
     */
    public static function visible()
    {
        if ( self::$visible === null )
        {
            self::$visible = expAppStoreDisplayRules::filter( expAppStoreSources::catalogue() );
        }
        return self::$visible;
    }

    /**
     * Whether an app may be shown on the store's lists and its page; an app this site has installed is always
     * reachable from Library and Updates.
     */
    public static function isVisible( array $app )
    {
        return expAppStoreDisplayRules::isShown( $app );
    }

    /**
     * A search over the visible catalogue (the display rules on): the words in the name, title or description,
     * most downloaded first, one page.
     *
     * @return array hash results, total, page, pages, error, source, source_name
     */
    public static function search( $query, $page = 1, $perPage = 24 )
    {
        $words = preg_split( '/\s+/', strtolower( trim( (string)$query ) ), -1, PREG_SPLIT_NO_EMPTY );
        $hits = array_values( array_filter( self::visible(), function ( $app ) use ( $words )
        {
            $text = strtolower( $app['name'] . ' ' . $app['title'] . ' ' . $app['description'] . ' ' . implode( ' ', (array)$app['keywords'] ) );
            foreach ( $words as $word )
            {
                if ( strpos( $text, $word ) === false )
                {
                    return false;
                }
            }
            return true;
        } ) );
        usort( $hits, function ( $a, $b ) { return $b['downloads'] - $a['downloads']; } );
        $page = max( 1, (int)$page );
        $perPage = max( 1, (int)$perPage );
        return array( 'results' => array_slice( $hits, ( $page - 1 ) * $perPage, $perPage ), 'total' => count( $hits ), 'page' => $page,
                      'pages' => max( 1, (int)ceil( count( $hits ) / $perPage ) ), 'error' => null, 'source' => '',
                      'source_name' => 'the App Store' );
    }

    /** Forgets the installed rows (after a run in the same request) */
    public static function reset()
    {
        self::$installed = null;
        self::$checked = null;
        self::$visible = null;
        if ( class_exists( 'expAppStoreDisplayRules' ) )
        {
            expAppStoreDisplayRules::reset();
        }
    }
}
