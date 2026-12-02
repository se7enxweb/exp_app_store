<?php
/**
 * Removal and adoption without a node: the run's specification of a removal, what refuses a removal (kept apps,
 * dependents), and how an adopted folder's difference with its release is split (edits, missing files, binaries).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class RemoveAndAdoptTest extends PHPUnit\Framework\TestCase
{
    /** @var string */
    protected $root;

    protected function setUp(): void
    {
        expAppStore::$settings = expAppStoreTestSettings( array( 'Install' => array( 'KeepInstalled' => array( 'acme/store', 'storetools' ) ) ) );
        $this->root = sys_get_temp_dir() . '/appstore-remove-test-' . bin2hex( random_bytes( 4 ) );
        mkdir( $this->root . '/extension/shield', 0777, true );
        mkdir( $this->root . '/extension/portal', 0777, true );
        mkdir( $this->root . '/vendor/composer', 0777, true );
        file_put_contents( $this->root . '/extension/portal/extension.xml',
            '<?xml version="1.0"?><extension><dependencies><requires><extension name="shield"/></requires></dependencies></extension>' );
        file_put_contents( $this->root . '/vendor/composer/installed.json', json_encode( array( 'packages' => array(
            array( 'name' => 'acme/shield', 'require' => array( 'php' => '>=7.4' ) ),
            array( 'name' => 'acme/portal', 'require' => array( 'acme/shield' => '^1.0' ) ),
        ) ) ) );
    }

    protected function tearDown(): void
    {
        expAppStore::$settings = null;
        // the test's own temporary tree
        $items = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $this->root, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
        foreach ( $items as $item )
        {
            $item->isDir() ? rmdir( $item->getPathname() ) : unlink( $item->getPathname() );
        }
        rmdir( $this->root );
    }

    protected function row( $name, $extension, $method = 'composer' )
    {
        return array( 'name' => $name, 'extension' => $extension, 'method' => $method, 'version' => '1.0.0', 'active' => true );
    }

    public function testRemoveSpecification()
    {
        $spec = expAppStoreRun::validate( array( 'action' => 'remove', 'package' => 'acme/shield', 'method' => 'composer', 'version' => 'v1.0.0' ) );
        $this->assertIsArray( $spec );
        $this->assertSame( 'remove acme/shield v1.0.0 (composer)', expAppStoreNodes::label( $spec ) );
        $plain = expAppStoreRun::validate( array( 'action' => 'remove', 'package' => 'extension:handmade', 'method' => 'files' ) );
        $this->assertIsArray( $plain );
        $this->assertSame( 'handmade', $plain['extension'], 'a plain extension: its directory from the name' );
        $this->assertIsString( expAppStoreRun::validate( array( 'action' => 'remove', 'package' => 'extension:../kernel', 'method' => 'files' ) ) );
        $this->assertIsString( expAppStoreRun::validate( array( 'action' => 'remove', 'package' => 'acme/shield', 'method' => 'git' ) ),
            'a git install is removed by its folder, which it must name' );
        $this->assertIsString( expAppStoreRun::validate( array( 'action' => 'remove', 'package' => 'acme/shield', 'method' => 'xne' ) ) );
    }

    public function testDependentsAndKeptApps()
    {
        $needs = expAppStoreInstaller::dependents( $this->row( 'acme/shield', 'shield' ), array( 'shield', 'portal' ), $this->root );
        $this->assertSame( array( 'extension portal (requires shield)', 'package acme/portal' ), $needs );
        $this->assertSame( array( 'package acme/portal' ), expAppStoreInstaller::dependents( $this->row( 'acme/shield', 'shield' ), array( 'shield' ), $this->root ),
            'an extension that is switched off needs nothing' );
        $this->assertStringContainsString( 'needed by', expAppStoreInstaller::removeRefusal( $this->row( 'acme/shield', 'shield' ), array( 'portal' ), $this->root ) );
        $this->assertSame( '', expAppStoreInstaller::removeRefusal( $this->row( 'acme/portal', 'portal' ), array( 'shield', 'portal' ), $this->root ) );
        $this->assertStringContainsString( 'KeepInstalled', expAppStoreInstaller::removeRefusal( $this->row( 'acme/store', '' ), array(), $this->root ) );
        $this->assertStringContainsString( 'KeepInstalled', expAppStoreInstaller::removeRefusal( $this->row( 'extension:storetools', 'storetools', 'files' ), array(), $this->root ) );
    }

    public function testSplitPatchNeverDeletes()
    {
        $b = $this->root . '/b';
        mkdir( $b );
        file_put_contents( $b . '/settings.ini', "edited\n" );
        file_put_contents( $b . '/logo.png', "\x89PNG" );
        $diff = "diff -ruN '--exclude=.git' a/settings.ini b/settings.ini\n--- a/settings.ini\n+++ b/settings.ini\n@@ -1 +1 @@\n-release\n+edited\n"
              . "diff -ruN '--exclude=.git' a/extension.xml b/extension.xml\n--- a/extension.xml\n+++ b/extension.xml\n@@ -1 +0,0 @@\n-<extension/>\n"
              . "diff -ruN '--exclude=.git' a/logo.png b/logo.png\nBinary files a/logo.png and b/logo.png differ\n";
        $split = expAppStoreApply::splitPatch( $diff, $b );
        $this->assertSame( array( 'extension.xml' ), $split['missing'], 'a file the folder lacks is reported, never deleted' );
        $this->assertSame( array( 'logo.png' ), $split['binary'] );
        $this->assertStringContainsString( '+edited', $split['patch'] );
        $this->assertStringNotContainsString( 'extension.xml', $split['patch'] );
        $this->assertSame( 0, expAppStoreApply::countFiles( $this->root . '/extension/shield' ), 'an empty folder' );
        $this->assertSame( 1, expAppStoreApply::countFiles( $this->root . '/extension/portal' ) );
    }
}
