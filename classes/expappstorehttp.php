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
 *
 * A source that limits how often it may be asked (api.github.com: 60 requests an hour without a token) answers 403 or
 * 429 when the limit is reached. That answer says nothing about the address, so it is never cached as a refusal: the
 * older answer is kept, and the host is not asked again in this process until its limit resets. A cached answer with
 * an ETag is asked again conditionally (If-None-Match); with a token ([GitHub] TokenSecret) GitHub does not count
 * a 304 against the limit.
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

    /** @var int the HTTP status of the last answer (0: no answer, or the test transport) */
    public static $status = 0;

    /** @var array the response headers of the last answer, lower-case name => value */
    public static $headers = array();

    /** @var bool whether the last call met the rate limit of its host (asked, or skipped because the limit holds) */
    public static $limited = false;

    /** @var array host => time its rate limit resets, for the hosts that answered "rate limit exceeded" */
    protected static $limitedHosts = array();

    /** @var array cache key => decoded answer, for this request (a page asks for the same answer many times) */
    protected static $memo = array();

    /** @var array cache key => array( status, error ) of a cached refusal, for this request */
    protected static $memoRefusal = array();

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
        self::$status = 0;
        self::$limited = false;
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

        if ( !$refresh && array_key_exists( $key, self::$memo ) )
        {
            if ( isset( self::$memoRefusal[$key] ) )
            {
                list( self::$status, self::$error ) = self::$memoRefusal[$key];
            }
            return self::$memo[$key];
        }
        $file = expAppStore::cacheDir() . '/' . substr( $key, 0, 2 ) . '/' . $key . '.json';
        $cached = expAppStore::readJson( $file );
        // a refusal cached before 1.1.11 carries no 'refusal' mark: it may have been a rate limit (GitHub's 403), so it
        // counts as never fetched
        if ( $cached !== null && !isset( $cached['data'] ) && isset( $cached['status'] ) && empty( $cached['refusal'] ) )
        {
            $cached = null;
        }
        if ( !$refresh && $cached !== null && isset( $cached['time'] ) && time() - (int)$cached['time'] < expAppStore::ttl( $kind ) )
        {
            return self::fromCache( $key, $url, $cached );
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
                return self::fromCache( $key, $url, $cached );
            }
        }

        // a host whose rate limit holds is not asked again before it resets: the older answer, if there is one
        $host = (string)parse_url( (string)$url, PHP_URL_HOST );
        if ( isset( self::$limitedHosts[$host] ) && self::$limitedHosts[$host] > time() )
        {
            self::$limited = true;
            self::$error = self::limitError( $host );
            return self::keepOlder( $key, $cached );
        }
        // asked again with the ETag of the cached answer: 304 keeps it (with a token GitHub does not count a 304)
        $etag = $cached !== null && isset( $cached['data'], $cached['etag'] ) ? (string)$cached['etag'] : '';
        $body = self::get( $url, $etag !== '' ? array_merge( $headers, array( 'If-None-Match: ' . $etag ) ) : $headers );
        if ( $body === false && self::$status === 304 && $etag !== '' )
        {
            self::$error = null;
            $cached['time'] = time();
            expAppStore::writeJson( $file, $cached );
            return self::$memo[$key] = $cached['data'];
        }
        if ( $body === false && self::isRateLimited( self::$status, self::$headers ) )
        {
            $reset = isset( self::$headers['x-ratelimit-reset'] ) ? (int)self::$headers['x-ratelimit-reset'] : 0;
            if ( isset( self::$headers['retry-after'] ) )
            {
                $reset = max( $reset, time() + (int)self::$headers['retry-after'] );
            }
            self::$limitedHosts[$host] = $reset > time() ? $reset : time() + 600;
            self::$limited = true;
            self::$error = self::limitError( $host );
            return self::keepOlder( $key, $cached );
        }
        $data = $body === false ? null : json_decode( $body, true );
        if ( $body !== false && !is_array( $data ) )
        {
            self::$error = 'Not a JSON answer: ' . $url;
        }
        if ( is_array( $data ) )
        {
            $entry = array( 'url' => $url, 'time' => time(), 'data' => $data );
            if ( isset( self::$headers['etag'] ) && self::$headers['etag'] !== '' )
            {
                $entry['etag'] = self::$headers['etag'];
            }
            expAppStore::writeJson( $file, $entry );
            unset( self::$memoRefusal[$key] );
            return self::$memo[$key] = $data;
        }
        // a source that says the address does not exist or is not for us (a private package without a key: 401 or 403;
        // a package it does not have: 404, 410) is asked again only after the TTL: an app page of such a package
        // waited for those requests on every view
        if ( $body === false && in_array( self::$status, array( 401, 403, 404, 410 ), true ) )
        {
            expAppStore::writeJson( $file, array( 'url' => $url, 'time' => time(), 'data' => null, 'status' => self::$status, 'refusal' => true ) );
            self::$memoRefusal[$key] = array( self::$status, self::$error );
            return self::$memo[$key] = null;
        }
        return self::keepOlder( $key, $cached );
    }

    /** A cached entry: its answer, or for a cached refusal null with $status and $error saying so */
    protected static function fromCache( $key, $url, array $cached )
    {
        if ( !isset( $cached['data'] ) && isset( $cached['status'] ) )
        {
            self::$status = (int)$cached['status'];
            self::$error = 'HTTP ' . self::$status . ' from ' . $url . ' (cached)';
            self::$memoRefusal[$key] = array( self::$status, self::$error );
        }
        return self::$memo[$key] = isset( $cached['data'] ) ? $cached['data'] : null;
    }

    /** The older answer after a failure (marked stale), null when there is none; $error stays set */
    protected static function keepOlder( $key, $cached )
    {
        if ( $cached !== null && isset( $cached['data'] ) )
        {
            self::$stale = true;
            return $cached['data'];
        }
        return null;
    }

    /**
     * Whether an answer is a rate limit, not a refusal: 429, or 403 with the limit used up (X-RateLimit-Remaining: 0),
     * a Retry-After, or GitHub's "rate limit exceeded" message.
     */
    public static function isRateLimited( $status, array $headers )
    {
        if ( (int)$status === 429 )
        {
            return true;
        }
        if ( (int)$status !== 403 )
        {
            return false;
        }
        return ( isset( $headers['x-ratelimit-remaining'] ) && trim( (string)$headers['x-ratelimit-remaining'] ) === '0' )
            || isset( $headers['retry-after'] )
            || ( isset( $headers['x-body'] ) && stripos( (string)$headers['x-body'], 'rate limit' ) !== false );
    }

    /** The time the rate limit of a host resets, 0 when it holds none */
    public static function limitedUntil( $host )
    {
        return isset( self::$limitedHosts[$host] ) && self::$limitedHosts[$host] > time() ? self::$limitedHosts[$host] : 0;
    }

    protected static function limitError( $host )
    {
        return 'Rate limited by ' . $host . ' until ' . gmdate( 'H:i', self::limitedUntil( $host ) ) . ' UTC';
    }

    /** The time the cached answer of an address was fetched, 0 when there is none (or only a refusal) */
    public static function cachedAt( $url )
    {
        $key = self::key( $url );
        $cached = expAppStore::readJson( expAppStore::cacheDir() . '/' . substr( $key, 0, 2 ) . '/' . $key . '.json' );
        return $cached !== null && isset( $cached['data'], $cached['time'] ) ? (int)$cached['time'] : 0;
    }

    /** Forgets the answers of this request (a persistent worker, Velocity, serves many requests in one process) */
    public static function resetMemo()
    {
        self::$memo = array();
        self::$memoRefusal = array();
    }

    /** Forgets the rate limits met (the tests) */
    public static function resetLimits()
    {
        self::$limitedHosts = array();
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
        self::$headers = array();
        if ( self::$transport !== null )
        {
            $body = call_user_func( self::$transport, $url, $headers );
            // or array( status, body, headers ): an answer with its response headers
            if ( is_array( $body ) )
            {
                self::$headers = array_change_key_case( isset( $body[2] ) ? (array)$body[2] : array(), CASE_LOWER );
                $status = (int)$body[0];
                $body = isset( $body[1] ) ? (string)$body[1] : '';
                if ( $status < 200 || $status >= 300 )
                {
                    self::$status = $status;
                    self::$headers['x-body'] = substr( $body, 0, 500 );
                    self::$error = 'HTTP ' . $status . ' from ' . $url;
                    return false;
                }
                return $body;
            }
            // a test transport answers a status code (an int) for an answer that is not 2xx
            if ( is_int( $body ) )
            {
                self::$status = $body;
                self::$error = 'HTTP ' . $body . ' from ' . $url;
                return false;
            }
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
            CURLOPT_HEADERFUNCTION  => function ( $curl, $line )
            {
                $parts = explode( ':', $line, 2 );
                if ( count( $parts ) === 2 )
                {
                    self::$headers[strtolower( trim( $parts[0] ) )] = trim( $parts[1] );
                }
                elseif ( strpos( $line, 'HTTP/' ) === 0 )
                {
                    self::$headers = array(); // a redirect: the headers of the final answer only
                }
                return strlen( $line );
            },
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
        self::$status = $status;
        $error = curl_error( $curl );
        if ( PHP_VERSION_ID < 80000 )
        {
            curl_close( $curl ); // a no-op since PHP 8.0, deprecated in 8.5
        }
        if ( !$ok || $status < 200 || $status >= 300 )
        {
            self::$headers['x-body'] = substr( $body, 0, 500 );
            self::$error = $error !== '' ? $error : 'HTTP ' . $status . ' from ' . $url;
            return false;
        }
        return $body;
    }
}
