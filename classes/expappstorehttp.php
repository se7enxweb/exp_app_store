<?php
/**
 * File containing the expAppStoreHttp class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_store
 */

/**
 * GET of a JSON document, cached. Every answer of a source passes here:
 *
 * - dynamic mode: the cache file when it is younger than its TTL, else the network; when the network fails, the
 *   older cache file (marked stale), so a page never breaks because Packagist.org is slow;
 * - static mode: the offline snapshot only (share/snapshot/<key>.json), never the network.
 *
 * Only https addresses are fetched; redirects are not followed to another scheme; the answer is limited in size.
 */
class expAppStoreHttp
{
    /** The largest answer read, in bytes */
    const MAX_BYTES = 16777216;

    /** @var string|null the error of the last call */
    public static $error = null;

    /** @var bool whether the last answer came from an expired cache file */
    public static $stale = false;

    /** @var callable|null a replacement for the network, for the tests: function( $url, $headers ) => string|false */
    public static $transport = null;

    /** @var array cache key => decoded answer, for this request (a page asks for the same answer many times) */
    protected static $memo = array();

    /**
     * @param string $url https address
     * @param string $kind the TTL kind ([Cache] TTL[<kind>])
     * @param array $headers extra request headers, "Name: value"
     * @param bool $refresh true: ask the network even when the cache is fresh (the refresh timer)
     * @return array|null the decoded JSON, null when there is none
     */
    public static function json( $url, $kind, array $headers = array(), $refresh = false )
    {
        self::$error = null;
        self::$stale = false;
        $key = self::key( $url );

        if ( expAppStore::mode() === 'static' )
        {
            $data = expAppStore::readJson( expAppStore::snapshotDir() . '/' . $key . '.json' );
            if ( $data === null )
            {
                self::$error = 'Not in the offline snapshot: ' . $url;
                return null;
            }
            return isset( $data['data'] ) ? $data['data'] : null;
        }

        if ( !$refresh && isset( self::$memo[$key] ) )
        {
            return self::$memo[$key];
        }
        $file = expAppStore::cacheDir() . '/' . substr( $key, 0, 2 ) . '/' . $key . '.json';
        $cached = expAppStore::readJson( $file );
        if ( !$refresh && $cached !== null && isset( $cached['time'] ) && time() - (int)$cached['time'] < expAppStore::ttl( $kind ) )
        {
            return self::$memo[$key] = $cached['data'];
        }
        // A page request never waits for a source when an answer is cached, however old: the refresh timer renews
        // it ([Cache] RequestFetch: missing = only what was never fetched, such as a new search; never; always)
        if ( !$refresh && self::$transport === null && PHP_SAPI !== 'cli' )
        {
            $policy = (string)expAppStore::setting( 'Cache', 'RequestFetch', 'missing' );
            if ( $policy !== 'always' && ( $cached !== null || $policy === 'never' ) )
            {
                if ( $cached === null )
                {
                    self::$error = 'Not fetched yet (the refresh timer fetches it): ' . $url;
                    return null;
                }
                self::$stale = time() - (int)$cached['time'] >= expAppStore::ttl( $kind ) * 4;
                return self::$memo[$key] = $cached['data'];
            }
        }

        $body = self::get( $url, $headers );
        $data = $body === false ? null : json_decode( $body, true );
        if ( $body !== false && !is_array( $data ) )
        {
            self::$error = 'Not a JSON answer: ' . $url;
        }
        if ( is_array( $data ) )
        {
            expAppStore::writeJson( $file, array( 'url' => $url, 'time' => time(), 'data' => $data ) );
            return self::$memo[$key] = $data;
        }
        if ( $cached !== null && isset( $cached['data'] ) )
        {
            self::$stale = true;
            return $cached['data'];
        }
        return null;
    }

    /** Forgets the answers of this request (a persistent worker, Velocity, serves many requests in one process) */
    public static function resetMemo()
    {
        self::$memo = array();
    }

    /** The cache key of an address */
    public static function key( $url )
    {
        return sha1( (string)$url );
    }

    /**
     * The body of an https address, or false (self::$error says why).
     */
    public static function get( $url, array $headers = array() )
    {
        if ( !preg_match( '#^https://[A-Za-z0-9.-]+(:\d+)?/#', (string)$url ) )
        {
            self::$error = 'Only https addresses are read: ' . $url;
            return false;
        }
        if ( self::$transport !== null )
        {
            $body = call_user_func( self::$transport, $url, $headers );
            if ( $body === false )
            {
                self::$error = 'No answer from ' . $url;
            }
            return $body;
        }
        if ( !function_exists( 'curl_init' ) )
        {
            self::$error = 'PHP has no curl extension';
            return false;
        }
        $body = '';
        $curl = curl_init( $url );
        curl_setopt_array( $curl, array(
            CURLOPT_RETURNTRANSFER  => false,
            CURLOPT_FOLLOWLOCATION  => true,
            CURLOPT_MAXREDIRS       => 3,
            CURLOPT_PROTOCOLS       => CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_CONNECTTIMEOUT  => 6,
            CURLOPT_TIMEOUT         => max( 2, (int)expAppStore::setting( 'Cache', 'Timeout', 12 ) ),
            CURLOPT_ENCODING        => '',
            CURLOPT_USERAGENT       => 'Exponential-AppStore/1.0 (+https://github.com/se7enxweb/exp_app_store)',
            CURLOPT_HTTPHEADER      => array_merge( array( 'Accept: application/json' ), $headers ),
            CURLOPT_WRITEFUNCTION   => function ( $curl, $chunk ) use ( &$body )
            {
                if ( strlen( $body ) + strlen( $chunk ) > self::MAX_BYTES )
                {
                    return 0;
                }
                $body .= $chunk;
                return strlen( $chunk );
            },
        ) );
        $ok = curl_exec( $curl );
        $status = (int)curl_getinfo( $curl, CURLINFO_RESPONSE_CODE );
        $error = curl_error( $curl );
        if ( PHP_VERSION_ID < 80000 )
        {
            curl_close( $curl ); // a no-op since PHP 8.0, deprecated in 8.5
        }
        if ( !$ok || $status < 200 || $status >= 300 )
        {
            self::$error = $error !== '' ? $error : 'HTTP ' . $status . ' from ' . $url;
            return false;
        }
        return $body;
    }
}
