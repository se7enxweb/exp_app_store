<?php
/**
 * File containing the expAppStoreInstaller class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_store
 */

/**
 * Turns what the admin asked for ("install this app", "update it") into a run's specification: the exact release
 * (the newest stable one when none was chosen), the method, and for git the repository and the directory under
 * extension/, from the source's data on the app.
 */
class expAppStoreInstaller
{
    /**
     * @return array|string the specification, or why it cannot run
     */
    public static function complete( array $spec )
    {
        $spec += array( 'action' => 'install', 'package' => '', 'version' => '', 'method' => '', 'repository' => '', 'extension' => '',
                        'key_secret' => '', 'local_changes' => '', 'adopt' => '', 'adopt_version' => '' );
        if ( !expAppStore::isPackageName( $spec['package'] ) )
        {
            return 'Not a package name: ' . $spec['package'];
        }
        $app = expAppStoreSources::app( $spec['package'] );
        if ( !$app )
        {
            return 'No source has ' . $spec['package'];
        }
        $row = self::installedRow( $spec['package'], $app );
        if ( $spec['action'] === 'install' && $row )
        {
            return $spec['package'] . ' is installed already (' . $row['version'] . '); update it instead';
        }
        if ( $spec['action'] === 'update' && !$row )
        {
            return $spec['package'] . ' is not installed; install it first';
        }
        if ( $spec['version'] === '' )
        {
            $spec['version'] = $app['latest'];
            if ( $spec['version'] === '' )
            {
                return $spec['package'] . ' has no stable release to install';
            }
        }
        $known = array_map( function ( $v ) { return $v['version']; }, $app['versions'] );
        if ( !in_array( $spec['version'], $known, true ) )
        {
            return $spec['package'] . ' has no release ' . $spec['version'];
        }
        // an older release is allowed (a downgrade), the release installed now is not
        if ( $spec['action'] === 'update' && $row && expAppStore::normalize( $spec['version'] ) === expAppStore::normalize( $row['version'] ) )
        {
            return $spec['package'] . ' ' . $row['version'] . ' is installed already';
        }
        if ( $spec['method'] === '' )
        {
            // an app that is a git working copy stays one; else the site's default
            $spec['method'] = $row && $row['method'] === 'git' ? 'git' : (string)expAppStore::setting( 'Install', 'DefaultMethod', 'composer' );
        }
        if ( $spec['method'] === 'composer' && $row && $row['method'] === 'files' && $row['extension'] !== '' )
        {
            // installed as plain files (no Composer, no git): this run adopts it into Composer
            $spec['adopt'] = $row['extension'];
            $spec['adopt_version'] = expAppStore::isVersion( (string)$row['version'] ) ? (string)$row['version'] : '';
        }
        if ( $spec['method'] === 'git' )
        {
            if ( $spec['repository'] === '' )
            {
                $spec['repository'] = $row && !empty( $row['git']['remote'] ) ? $row['git']['remote'] : $app['repository'];
            }
            if ( $spec['extension'] === '' )
            {
                $spec['extension'] = $row && $row['extension'] !== '' ? $row['extension']
                    : ( $app['installer_name'] !== '' ? $app['installer_name'] : substr( $spec['package'], strpos( $spec['package'], '/' ) + 1 ) );
            }
        }
        return $spec;
    }

    /**
     * What the site has of an app: its library row by package name, else the row of a plain extension directory with
     * the app's installer name (an extension copied by hand whose composer.json names no package, or another one).
     */
    public static function installedRow( $package, array $app )
    {
        $installed = expAppStoreCatalog::installed();
        if ( isset( $installed[$package] ) )
        {
            return $installed[$package];
        }
        $dir = $app['installer_name'] !== '' ? $app['installer_name'] : substr( $package, strpos( $package, '/' ) + 1 );
        foreach ( $installed as $row )
        {
            if ( $row['extension'] === $dir && $row['method'] === 'files' )
            {
                return $row;
            }
        }
        return null;
    }
}
