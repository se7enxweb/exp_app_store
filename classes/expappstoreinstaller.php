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
                        'key_secret' => '', 'local_changes' => '' );
        if ( !expAppStore::isPackageName( $spec['package'] ) )
        {
            return 'Not a package name: ' . $spec['package'];
        }
        $installed = expAppStoreCatalog::installed();
        $row = isset( $installed[$spec['package']] ) ? $installed[$spec['package']] : null;
        if ( $spec['action'] === 'install' && $row )
        {
            return $spec['package'] . ' is installed already (' . $row['version'] . '); update it instead';
        }
        if ( $spec['action'] === 'update' && !$row )
        {
            return $spec['package'] . ' is not installed; install it first';
        }
        $app = expAppStoreSources::app( $spec['package'] );
        if ( !$app )
        {
            return 'No source has ' . $spec['package'];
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
}
