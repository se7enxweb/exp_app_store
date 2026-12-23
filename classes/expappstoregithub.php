<?php
/**
 * File containing the expAppStoreGitHub class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_store
 */

/**
 * The release notes of a package whose repository is on github.com: the GitHub release of a tag, or the newest
 * releases of the repository. Unauthenticated by default (60 requests an hour, answers cached); appstore.ini
 * [GitHub] TokenSecret names a secret of the kernel's secret store for the higher limit.
 */
class expAppStoreGitHub
{
    /**
     * @var string why the last releases() could not read the releases (a rate limit, a refusal, no answer); '' when
     * it read them, even an empty list. An app page says "could not be read" for this, never "has no releases".
     */
    public static $error = '';

    /**
     * owner/repo of a github.com repository address, '' for any other address.
     */
    public static function slug( $repository )
    {
        if ( preg_match( '#^(?:https://|git@|ssh://git@)github\.com[/:]([A-Za-z0-9_.-]+)/([A-Za-z0-9_.-]+?)(?:\.git)?/?$#', trim( (string)$repository ), $m ) )
        {
            return $m[1] . '/' . $m[2];
        }
        return '';
    }

    protected static function headers()
    {
        $headers = array( 'Accept: application/vnd.github+json', 'X-GitHub-Api-Version: 2022-11-28' );
        $secret = (string)expAppStore::setting( 'GitHub', 'TokenSecret', '' );
        if ( $secret !== '' && class_exists( 'expSecrets' ) )
        {
            $token = expSecrets::get( $secret );
            if ( $token !== null && $token !== '' )
            {
                $headers[] = 'Authorization: Bearer ' . $token;
            }
        }
        return $headers;
    }

    protected static function api()
    {
        return rtrim( (string)expAppStore::setting( 'GitHub', 'API', 'https://api.github.com' ), '/' );
    }

    /** The API address of the releases of a repository, '' for a repository that is not on github.com */
    public static function releasesUrl( $repository )
    {
        $slug = self::slug( $repository );
        return $slug === '' ? '' : self::api() . '/repos/' . $slug . '/releases?per_page=20';
    }

    /**
     * The newest releases of a repository: list of hash tag, title, body, url, time, prerelease. An empty list with
     * self::$error set when GitHub could not be read.
     */
    public static function releases( $repository, $refresh = false )
    {
        self::$error = '';
        $url = self::releasesUrl( $repository );
        if ( $url === '' )
        {
            return array();
        }
        $data = expAppStoreHttp::json( $url, 'releases', self::headers(), $refresh );
        if ( !is_array( $data ) )
        {
            self::$error = expAppStoreHttp::$error !== null && expAppStoreHttp::$error !== '' ? (string)expAppStoreHttp::$error : 'No answer from GitHub';
        }
        $releases = array();
        foreach ( is_array( $data ) ? $data : array() as $row )
        {
            if ( !is_array( $row ) || !empty( $row['draft'] ) || !isset( $row['tag_name'] ) )
            {
                continue;
            }
            $releases[] = array(
                'tag'        => (string)$row['tag_name'],
                'title'      => isset( $row['name'] ) && $row['name'] !== '' ? (string)$row['name'] : (string)$row['tag_name'],
                'body'       => isset( $row['body'] ) ? (string)$row['body'] : '',
                'url'        => isset( $row['html_url'] ) ? (string)$row['html_url'] : '',
                'time'       => isset( $row['published_at'] ) ? (int)strtotime( (string)$row['published_at'] ) : 0,
                'prerelease' => !empty( $row['prerelease'] ),
            );
        }
        return $releases;
    }

    /**
     * The release of one tag (v1.2.3 and 1.2.3 both match), null when there is none.
     */
    public static function releaseNotes( $repository, $version, $refresh = false )
    {
        $want = expAppStore::normalize( $version );
        foreach ( self::releases( $repository, $refresh ) as $release )
        {
            if ( expAppStore::normalize( $release['tag'] ) === $want )
            {
                return $release;
            }
        }
        return null;
    }
}
