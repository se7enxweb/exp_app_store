<?php
/**
 * File containing the expAppStoreApply class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_store
 */

/**
 * The step of a run on one node, in that node's installation (bin/php/appstore.php apply): install, update or roll
 * back one app with the tools of the installation:
 *
 *   composer  ezupdate (eZUpdateSnapshot): a snapshot of composer.json and composer.lock under the run's id, the
 *             local changes policy, composer require <package>:<version> --no-update, then a guarded update of that
 *             package and its dependencies only (refused when it would touch another installed package), the
 *             snapshot put back when anything fails; a rollback puts the snapshot back the same guarded way, never
 *             with composer install;
 *   git       git_manager (GitManagerWorkingCopy): extension/<name> cloned at the release tag, or updated to it with
 *             the local changes policy, recorded under the run's id; a rollback checks out what was there before
 *             (or moves a fresh clone aside).
 *
 * An extension that is installed is switched on (settings/override/site.ini.append.php, as Setup > Extensions does);
 * a rollback of that install switches it off again. Then the autoloads are regenerated. The node keeps what it did
 * in <var>/appstore/node/<run>.json, which its rollback reads.
 */
class expAppStoreApply
{
    /** @var callable prints a line */
    protected $out;

    public function __construct( $out )
    {
        $this->out = $out;
    }

    protected function say( $text )
    {
        call_user_func( $this->out, (string)$text );
    }

    public static function recordFile( $id )
    {
        return expAppStore::runDir() . '/node/' . $id . '.json';
    }

    /**
     * @param array $spec the run's specification (expAppStoreRun), with id
     * @return bool success
     */
    public function apply( array $spec )
    {
        $id = isset( $spec['id'] ) ? (string)$spec['id'] : '';
        if ( !expAppStoreRun::isId( $id ) )
        {
            $this->say( 'FAIL no run id' );
            return false;
        }
        if ( $spec['action'] === 'rollback' )
        {
            return $this->rollback( $id, (string)$spec['of'] );
        }
        $checked = expAppStoreRun::validate( $spec );
        if ( !is_array( $checked ) )
        {
            $this->say( 'FAIL ' . $checked );
            return false;
        }
        $spec = $checked + array( 'id' => $id );
        $spec['id'] = $id;
        $before = $this->installed( $spec['package'], $spec['extension'] );
        $record = array( 'id' => $id, 'action' => $spec['action'], 'package' => $spec['package'], 'method' => $spec['method'],
                         'version' => $spec['version'], 'before' => $before, 'after' => null, 'activated' => '', 'ok' => false, 'time' => time(),
                         'node' => php_uname( 'n' ) );
        $this->say( 'Node ' . php_uname( 'n' ) . ', ' . expAppStore::root() );
        $this->say( 'Installed before: ' . ( $before ? $before['version'] : 'nothing' ) );

        $ok = $spec['method'] === 'git' ? $this->viaGit( $spec ) : $this->viaComposer( $spec );
        if ( $ok && $spec['method'] === 'git' )
        {
            // the clone's own composer.json may name another package (an upstream fork): remember whose it is
            expAppStoreLibrary::rememberGitPackage( $spec['extension'], $spec['package'] );
            $record['extension'] = $spec['extension'];
        }
        if ( $ok )
        {
            $after = $this->installed( $spec['package'], $spec['extension'] );
            $record['after'] = $after;
            $extension = $after && $after['extension'] !== '' ? $after['extension'] : ( $spec['method'] === 'git' ? $spec['extension'] : '' );
            if ( $extension !== '' && !in_array( $extension, $this->activeExtensions(), true ) )
            {
                if ( $this->switchExtension( $extension, true ) )
                {
                    $record['activated'] = $extension;
                }
            }
            $ok = $this->autoloads();
            $this->say( 'Installed now: ' . ( $after ? $after['version'] : '?' ) );
        }
        $record['ok'] = $ok;
        expAppStore::writeJson( self::recordFile( $id ), $record );
        $this->say( ( $ok ? 'PASS ' : 'FAIL ' ) . expAppStoreNodes::label( $spec ) . ' on ' . php_uname( 'n' ) );
        return $ok;
    }

    /**
     * composer require <package>:<version> --no-update, then a guarded update of that package and its dependencies
     * only (eZUpdateSnapshot::guardedUpdate(): a dry run first; when it would touch any other installed package, the
     * run stops and composer.json and composer.lock go back). Never a composer install or a full update: on a live
     * site the other packages stay exactly as they are. Before: the snapshot of the run and the local changes policy.
     */
    protected function viaComposer( array $spec )
    {
        if ( !class_exists( 'eZUpdateSnapshot' ) || !method_exists( 'eZUpdateSnapshot', 'guardedUpdate' ) )
        {
            $this->say( 'FAIL installing with Composer needs ezupdate 1.1.30 or later (eZUpdateSnapshot::guardedUpdate)' );
            return false;
        }
        $manager = eZUpdateManager::getInstance();
        if ( !eZUpdateManager::isPackageName( $spec['package'] ) || !eZUpdateManager::isConstraint( $spec['version'] ) )
        {
            $this->say( 'FAIL not a package or version Composer takes' );
            return false;
        }
        $root = expAppStore::root();
        $before = eZUpdateSnapshot::lockVersions( $root . '/composer.lock' );
        $taken = eZUpdateSnapshot::take( $spec['id'], 'App Store: ' . expAppStoreNodes::label( $spec ), $root );
        if ( !is_array( $taken ) )
        {
            $this->say( 'FAIL ' . $taken );
            return false;
        }
        $this->say( 'Snapshot ' . $spec['id'] . ': composer.json and composer.lock as they were before this run.' );
        $write = function ( $chunk ) { $this->say( rtrim( $chunk, "\n" ) ); };

        $this->say( '$ composer require ' . $spec['package'] . ':' . $spec['version'] . ' --no-update' );
        $require = $manager->run( array( 'require', $spec['package'] . ':' . $spec['version'], '--no-update', '--no-ansi' ), null, $write );
        if ( $require['exit'] !== 0 )
        {
            $this->putBack( $spec['id'] );
            $this->say( 'FAIL composer require --no-update (exit ' . $require['exit'] . ')' );
            return false;
        }
        // packages whose lock fell behind what composer.json requires already come along, to the newest version their
        // constraint allows (owner decision): otherwise the targeted update cannot resolve; nothing else may move
        $list = array( $spec['package'] );
        foreach ( expAppStoreConstraint::staleLocked( $root ) as $name => $info )
        {
            if ( $name !== $spec['package'] )
            {
                $list[] = $name;
                $this->say( 'Also brings up to composer.json: ' . $name . ' ' . $info[0] . ' -> the newest version of ' . $info[1] . ' (the lock is behind composer.json)' );
            }
        }
        // local changes matter only in the packages this run changes: the other packages of a live site may be working
        // copies with changes of their own, which the run leaves alone
        $dry = $manager->run( array_merge( array( 'update' ), $list, array( '--with-dependencies', '--dry-run', '--no-ansi', '--no-progress' ) ) );
        $touched = array_intersect_key( eZUpdateSnapshot::parseOperations( $dry['output'] ), $before );
        if ( !$this->localChangesOf( array_keys( $touched ), $spec ) )
        {
            $this->putBack( $spec['id'] );
            return false;
        }
        $this->say( '$ composer update ' . implode( ' ', $list ) . ' --with-dependencies (a dry run first)' );
        $result = eZUpdateSnapshot::guardedUpdate( $list, array_diff_key( $before, array_flip( $list ) ), $write );
        if ( $result['foreign'] )
        {
            $this->putBack( $spec['id'] );
            $this->say( 'FAIL this would also change installed packages besides ' . $spec['package'] . ': ' . implode( ', ', $result['foreign'] )
                . '. vendor/ or the lock differ from what is installed, or a dependency would move. Nothing was changed; '
                . 'update those packages on purpose first (a full composer update, with a backup), then install again.' );
            return false;
        }
        if ( $result['exit'] !== 0 )
        {
            $this->say( 'FAIL composer update ' . $spec['package'] . ' (exit ' . $result['exit'] . ')' );
            $this->putBack( $spec['id'] );
            return false;
        }
        return true;
    }

    /**
     * The local changes policy for the installed packages a run changes: a package installed as a git working copy
     * with local changes stops the run (refuse) or gets them stashed (stash). Packages the run does not change are not
     * looked at. Returns whether the run may go on.
     */
    protected function localChangesOf( array $packages, array $spec )
    {
        if ( !$packages )
        {
            $this->say( 'Local changes: the run changes no installed package.' );
            return true;
        }
        $installed = expAppStore::readJson( expAppStore::root() . '/vendor/composer/installed.json' );
        $list = isset( $installed['packages'] ) ? $installed['packages'] : ( is_array( $installed ) ? $installed : array() );
        foreach ( $list as $package )
        {
            if ( !isset( $package['name'], $package['install-path'] ) || !in_array( strtolower( $package['name'] ), $packages, true )
                 || !class_exists( 'GitManagerWorkingCopy' ) )
            {
                continue;
            }
            $path = realpath( expAppStore::root() . '/vendor/composer/' . $package['install-path'] );
            $copy = new GitManagerWorkingCopy( (string)$path, $this->out );
            if ( $path === false || !$copy->isWorkingCopy() )
            {
                continue;
            }
            $changes = $copy->localChanges();
            if ( !$changes )
            {
                continue;
            }
            if ( $spec['local_changes'] !== 'stash' )
            {
                $this->say( 'FAIL ' . $package['name'] . ' (' . $path . ') has ' . count( $changes ) . ' local change(s) this run would overwrite; commit or stash them, or run with local changes stashed:' );
                $this->say( implode( "\n", array_slice( $changes, 0, 20 ) ) );
                return false;
            }
            $stash = $copy->stash( 'App Store: before run ' . $spec['id'] );
            if ( $stash === false )
            {
                $this->say( 'FAIL ' . $copy->error );
                return false;
            }
            $this->say( 'Stashed the local changes of ' . $package['name'] . ' as ' . $stash );
        }
        $this->say( 'Local changes: none in the ' . count( $packages ) . ' installed package(s) this run changes.' );
        return true;
    }

    /**
     * After a failed Composer step: composer.json and composer.lock of the run's snapshot, and a guarded update of
     * the packages that differ (none when Composer changed nothing yet).
     */
    protected function putBack( $id )
    {
        $this->say( 'Putting snapshot ' . $id . ' back.' );
        $back = eZUpdateSnapshot::restoreTargeted( $id, function ( $chunk ) { $this->say( rtrim( $chunk, "\n" ) ); } );
        if ( $back['exit'] !== 0 )
        {
            $this->say( 'FAIL putting the snapshot back failed too' . ( $back['foreign'] ? ' (it would touch ' . implode( ', ', $back['foreign'] ) . ')' : '' )
                . '; composer.json and composer.lock are the snapshot\'s, vendor/ needs a look' );
            return false;
        }
        return true;
    }
    protected function viaGit( array $spec )
    {
        if ( !class_exists( 'GitManagerWorkingCopy' ) )
        {
            $this->say( 'FAIL installing with git needs git_manager 2.0.31 or later (GitManagerWorkingCopy)' );
            return false;
        }
        $path = expAppStore::root() . '/extension/' . $spec['extension'];
        $copy = new GitManagerWorkingCopy( $path, $this->out );
        if ( !file_exists( $path ) )
        {
            $head = $copy->cloneAt( $spec['repository'], $spec['version'], $spec['key_secret'], $spec['id'] );
        }
        elseif ( $copy->isWorkingCopy() )
        {
            $head = $copy->update( $spec['version'], $spec['id'], $spec['local_changes'], $spec['key_secret'] );
        }
        else
        {
            $this->say( 'FAIL extension/' . $spec['extension'] . ' exists and is not a git working copy (installed by Composer or by hand); update it with the Composer method' );
            return false;
        }
        if ( $head === false )
        {
            $this->say( 'FAIL ' . $copy->error );
            return false;
        }
        return true;
    }

    /**
     * Undoes run $of on this node, from its node record.
     */
    protected function rollback( $id, $of )
    {
        $record = expAppStore::readJson( self::recordFile( $of ) );
        if ( !$record )
        {
            $this->say( 'Nothing to roll back here: run ' . $of . ' left no record on this node (it did not get this far).' );
            return true;
        }
        if ( !empty( $record['rolled_back'] ) )
        {
            $this->say( 'Run ' . $of . ' was rolled back on this node already.' );
            return true;
        }
        $this->say( 'Rolling back run ' . $of . ' (' . $record['action'] . ' ' . $record['package'] . ' ' . $record['version'] . ', ' . $record['method'] . ') on ' . php_uname( 'n' ) );
        $ok = false;
        if ( $record['method'] === 'git' )
        {
            if ( !class_exists( 'GitManagerWorkingCopy' ) )
            {
                $this->say( 'FAIL the rollback needs git_manager (GitManagerWorkingCopy)' );
                return false;
            }
            if ( GitManagerWorkingCopy::readRecord( $of ) === null )
            {
                $this->say( 'git_manager has no record of run ' . $of . ' here: nothing changed in git.' );
                $ok = true;
            }
            else
            {
                $result = GitManagerWorkingCopy::rollback( $of, $this->out );
                $ok = $result['ok'];
                if ( $ok && isset( $result['record']['kind'] ) && $result['record']['kind'] === 'clone' )
                {
                    expAppStoreLibrary::rememberGitPackage( basename( $result['record']['path'] ), null );
                }
                if ( !$ok )
                {
                    $this->say( 'FAIL ' . $result['error'] );
                }
            }
        }
        else
        {
            if ( !class_exists( 'eZUpdateSnapshot' ) || !eZUpdateSnapshot::fetch( $of ) )
            {
                $this->say( 'FAIL no ezupdate snapshot ' . $of . ' on this node' );
                return false;
            }
            // the snapshot's composer.json and composer.lock, and a guarded update of the packages that differ:
            // never composer install, which would touch every other package of a live site
            $ok = $this->putBack( $of );
        }
        if ( $ok && $record['activated'] !== '' && empty( $record['before'] ) )
        {
            $this->switchExtension( $record['activated'], false );
        }
        if ( $ok )
        {
            $ok = $this->autoloads();
        }
        if ( $ok )
        {
            $record['rolled_back'] = $id;
            expAppStore::writeJson( self::recordFile( $of ), $record );
            $now = $this->installed( $record['package'], isset( $record['before']['extension'] ) ? $record['before']['extension'] : '' );
            $this->say( 'Installed now: ' . ( $now ? $now['version'] : 'nothing' ) );
        }
        expAppStore::writeJson( self::recordFile( $id ), array( 'id' => $id, 'action' => 'rollback', 'of' => $of, 'ok' => $ok, 'time' => time(),
                                                                 'package' => $record['package'], 'method' => $record['method'] ) );
        $this->say( ( $ok ? 'PASS' : 'FAIL' ) . ' rollback of run ' . $of . ' on ' . php_uname( 'n' ) );
        return $ok;
    }

    /**
     * The library row of a package (or of extension/<name>), null when it is not installed.
     */
    protected function installed( $package, $extension = '' )
    {
        $library = new expAppStoreLibrary( null, $this->activeExtensions() );
        foreach ( $library->rows() as $name => $row )
        {
            if ( $name === $package || ( $extension !== '' && $row['extension'] === $extension ) )
            {
                return $row;
            }
        }
        return null;
    }

    protected function activeExtensions()
    {
        if ( class_exists( 'ezpActiveExtensions' ) )
        {
            return ezpActiveExtensions::current();
        }
        return class_exists( 'eZExtension' ) ? eZExtension::activeExtensions() : array();
    }

    /**
     * Switches an extension on (appended to ActiveExtensions) or off, in settings/override/site.ini.append.php,
     * with the kernel's ezpActiveExtensions (the file is checked after the write and put back when it differs).
     */
    protected function switchExtension( $extension, $on )
    {
        if ( !class_exists( 'ezpActiveExtensions' ) )
        {
            $this->say( 'This kernel cannot switch extensions on from here: switch ' . $extension . ' ' . ( $on ? 'on' : 'off' ) . ' in Setup > Extensions.' );
            return false;
        }
        $list = ezpActiveExtensions::current();
        $list = $on ? array_values( array_unique( array_merge( $list, array( $extension ) ) ) ) : array_values( array_diff( $list, array( $extension ) ) );
        $writer = new ezpActiveExtensions();
        if ( !$writer->write( $list ) )
        {
            $this->say( 'Could not switch ' . $extension . ' ' . ( $on ? 'on' : 'off' ) . ': ' . $writer->error );
            return false;
        }
        $this->say( 'Extension ' . $extension . ' switched ' . ( $on ? 'on' : 'off' ) . ' (settings/override/site.ini.append.php).' );
        return true;
    }

    /**
     * bin/php/ezpgenerateautoloads.php --extension, so the classes of the new code are found.
     */
    protected function autoloads()
    {
        $root = expAppStore::root();
        $php = expAppStoreNodes::phpBinary();
        $command = array( $php, 'bin/php/ezpgenerateautoloads.php', '--extension' );
        $pipes = array();
        $process = proc_open( $command, array( 0 => array( 'pipe', 'r' ), 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) ), $pipes, $root );
        if ( !is_resource( $process ) )
        {
            $this->say( 'FAIL the autoload generator could not start' );
            return false;
        }
        fclose( $pipes[0] );
        $out = stream_get_contents( $pipes[1] ) . stream_get_contents( $pipes[2] );
        fclose( $pipes[1] );
        fclose( $pipes[2] );
        $exit = proc_close( $process );
        $this->say( '$ php bin/php/ezpgenerateautoloads.php --extension' );
        $this->say( trim( preg_replace( '/\x1b\[[0-9;]*m/', '', (string)$out ) ) );
        return $exit === 0 || $exit === -1;
    }
}
