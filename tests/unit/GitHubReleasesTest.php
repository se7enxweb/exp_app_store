<?php
/**
 * The release notes of an app page: GitHub's rate limit (403 with X-RateLimit-Remaining: 0, or 429) is not a refusal,
 * so it is never cached as "the repository has no releases"; the older answer is kept, the host is not asked again
 * until the limit resets, and the refresh asks the oldest answers first and stops at the limit.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class GitHubReleasesTest extends PHPUnit\Framework\TestCase
{
    private $dir;
    private $calls = array();

    const REPO = 'https://github.com/se7enxweb/expmcp.git';

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/appstore-github-test-' . bin2hex( random_bytes( 4 ) );
        mkdir( $this->dir, 0700, true );
        expAppStore::$settings = expAppStoreTestSettings( array(
            'Cache' => array( 'Directory' => $this->dir, 'TTL' => array( 'releases' => 3600 ) ),
            'GitHub' => array( 'API' => 'https://api.github.com', 'TokenSecret' => '' ),
        ) );
        expAppStoreHttp::resetMemo();
        expAppStoreHttp::resetLimits();
        $this->calls = array();
    }

    protected function tearDown(): void
    {
        expAppStoreHttp::$transport = null;
        expAppStoreHttp::resetLimits();
        expAppStore::$settings = null;
        exec( 'rm -rf ' . escapeshellarg( $this->dir ) );
    }

    private function releasesJson( array $tags )
    {
        $rows = array();
        foreach ( $tags as $tag )
        {
            $rows[] = array( 'tag_name' => $tag, 'name' => $tag, 'body' => 'notes', 'draft' => false, 'prerelease' => false,
                             'html_url' => 'https://github.com/se7enxweb/expmcp/releases/tag/' . $tag, 'published_at' => '2026-12-23T00:00:00Z' );
        }
        return json_encode( $rows );
    }

    private function rateLimited()
    {
        return array( 403, '{"message":"API rate limit exceeded for 203.0.113.1."}',
                      array( 'X-RateLimit-Remaining' => '0', 'X-RateLimit-Reset' => (string)( time() + 1800 ) ) );
    }

    public function testTheRateLimitIsNotARefusal()
    {
        $this->assertTrue( expAppStoreHttp::isRateLimited( 403, array( 'x-ratelimit-remaining' => '0' ) ) );
        $this->assertTrue( expAppStoreHttp::isRateLimited( 429, array() ) );
        $this->assertTrue( expAppStoreHttp::isRateLimited( 403, array( 'x-body' => '{"message":"API rate limit exceeded"}' ) ) );
        $this->assertFalse( expAppStoreHttp::isRateLimited( 403, array( 'x-ratelimit-remaining' => '12' ) ) );
        $this->assertFalse( expAppStoreHttp::isRateLimited( 404, array() ) );
    }

    public function testARateLimitedAnswerSaysCouldNotRead()
    {
        expAppStoreHttp::$transport = function ( $url ) { $this->calls[] = $url; return $this->rateLimited(); };
        $this->assertSame( array(), expAppStoreGitHub::releases( self::REPO, true ) );
        $this->assertStringContainsString( 'Rate limited by api.github.com', expAppStoreGitHub::$error );
        $this->assertTrue( expAppStoreHttp::$limited );

        // nothing was cached as a refusal, and the host is not asked again while the limit holds
        $this->assertSame( 0, expAppStoreHttp::cachedAt( expAppStoreGitHub::releasesUrl( self::REPO ) ) );
        expAppStoreGitHub::releases( 'https://github.com/se7enxweb/other.git', true );
        $this->assertCount( 1, $this->calls );
        $this->assertNotSame( '', expAppStoreGitHub::$error );

        // once the limit is gone the releases are read
        expAppStoreHttp::resetLimits();
        expAppStoreHttp::$transport = function ( $url ) { return $this->releasesJson( array( 'v8.2.2', 'v8.2.1' ) ); };
        $releases = expAppStoreGitHub::releases( self::REPO, true );
        $this->assertSame( '', expAppStoreGitHub::$error );
        $this->assertSame( 'v8.2.2', $releases[0]['tag'] );
    }

    public function testARateLimitKeepsTheOlderAnswer()
    {
        expAppStoreHttp::$transport = function ( $url ) { return $this->releasesJson( array( 'v8.2.2' ) ); };
        expAppStoreGitHub::releases( self::REPO, true );
        expAppStoreHttp::resetMemo();
        expAppStoreHttp::$transport = function ( $url ) { return $this->rateLimited(); };
        $releases = expAppStoreGitHub::releases( self::REPO, true );
        $this->assertSame( 'v8.2.2', $releases[0]['tag'] );
        $this->assertSame( '', expAppStoreGitHub::$error );
        $this->assertTrue( expAppStoreHttp::$stale );
    }

    public function testARepositoryWithoutReleasesIsNoError()
    {
        expAppStoreHttp::$transport = function ( $url ) { return '[]'; };
        $this->assertSame( array(), expAppStoreGitHub::releases( self::REPO, true ) );
        $this->assertSame( '', expAppStoreGitHub::$error );
    }

    public function testACachedRefusalStaysAnErrorOnEveryRead()
    {
        expAppStoreHttp::$transport = function ( $url ) { return 404; };
        expAppStoreGitHub::releases( self::REPO );
        $this->assertNotSame( '', expAppStoreGitHub::$error );
        // the same request (memo) and the next one (cache file) still say it could not be read
        expAppStoreGitHub::releases( self::REPO );
        $this->assertStringContainsString( 'HTTP 404', expAppStoreGitHub::$error );
        expAppStoreHttp::resetMemo();
        expAppStoreGitHub::releases( self::REPO );
        $this->assertStringContainsString( 'HTTP 404', expAppStoreGitHub::$error );
    }

    public function testARefusalCachedByAnOlderVersionIsAskedAgain()
    {
        // 1.1.10 cached GitHub's rate limit (403) as a refusal for the TTL: such an entry has no 'refusal' mark
        $url = expAppStoreGitHub::releasesUrl( self::REPO );
        $key = expAppStoreHttp::key( $url );
        expAppStore::writeJson( $this->dir . '/' . substr( $key, 0, 2 ) . '/' . $key . '.json',
                                array( 'url' => $url, 'time' => time(), 'data' => null, 'status' => 403 ) );
        expAppStoreHttp::$transport = function ( $url ) { $this->calls[] = $url; return $this->releasesJson( array( 'v8.2.2' ) ); };
        $releases = expAppStoreGitHub::releases( self::REPO );
        $this->assertCount( 1, $this->calls );
        $this->assertSame( 'v8.2.2', $releases[0]['tag'] );
    }

    public function testAnUnchangedAnswerIsAskedWithItsEtag()
    {
        expAppStoreHttp::$transport = function ( $url ) { return array( 200, $this->releasesJson( array( 'v8.2.2' ) ), array( 'ETag' => 'W/"abc"' ) ); };
        expAppStoreGitHub::releases( self::REPO, true );
        expAppStoreHttp::resetMemo();
        $sent = array();
        expAppStoreHttp::$transport = function ( $url, $headers ) use ( &$sent ) { $sent = $headers; return 304; };
        $releases = expAppStoreGitHub::releases( self::REPO, true );
        $this->assertContains( 'If-None-Match: W/"abc"', $sent );
        $this->assertSame( 'v8.2.2', $releases[0]['tag'] );
        $this->assertSame( '', expAppStoreGitHub::$error );
    }

    public function testTheRefreshAsksTheOldestFirstAndStopsAtTheLimit()
    {
        $repos = array( 'https://github.com/se7enxweb/a.git', 'https://github.com/se7enxweb/b.git', 'https://github.com/se7enxweb/c.git' );
        // a and c were read before, a longer ago; b never
        foreach ( array( 0 => time() - 500, 2 => time() - 100 ) as $index => $time )
        {
            $url = expAppStoreGitHub::releasesUrl( $repos[$index] );
            $key = expAppStoreHttp::key( $url );
            expAppStore::writeJson( $this->dir . '/' . substr( $key, 0, 2 ) . '/' . $key . '.json', array( 'url' => $url, 'time' => $time, 'data' => array() ) );
        }
        $budget = 2;
        expAppStoreHttp::$transport = function ( $url ) use ( &$budget )
        {
            $this->calls[] = $url;
            return $budget-- > 0 ? '[]' : $this->rateLimited();
        };
        $result = expAppStoreRefresh::releases( $repos );
        $this->assertSame( array( 'b', 'a', 'c' ), array_map( function ( $url ) { return explode( '/', $url )[5]; }, $this->calls ) );
        $this->assertSame( 2, $result['asked'] );
        $this->assertSame( 1, $result['left'] );
        $this->assertStringContainsString( 'Rate limited', $result['limited'] );
    }
}
