<?php
/**
 * File containing the expAppStoreRun class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_store
 */

/**
 * One install, update or rollback of one app, on every node of the site: what to do, who asked, the state, the
 * result of each node and the log. Stored as <var>/appstore/runs/<id>.json with <id>.log beside it; the History
 * pages and the progress of a run read them.
 *
 * The specification:
 *   action         install, update or rollback
 *   package        vendor/name
 *   version        the exact release (install, update)
 *   method         composer or git
 *   extension      the directory under extension/ (git)
 *   repository     the repository address (git)
 *   key_secret     the name of a secret with an SSH key or token for a private repository (git), never its value
 *   local_changes  refuse or stash
 *   of             the run a rollback undoes
 *
 * execute() runs the node step on each node in the order of cluster.ini, then the deploy of that node. When a node
 * fails, the node step there has already put that node back (a composer snapshot, a git checkout); the nodes done
 * before are rolled back by the same run, so the site never stays half updated.
 */
class expAppStoreRun
{
    const ID_PATTERN = '/^[0-9]{8}-[0-9]{6}-[a-f0-9]{8}$/';

    const ACTIONS = array( 'install', 'update', 'rollback' );

    /** @var array */
    public $data;

    protected function __construct( array $data )
    {
        $this->data = $data;
    }

    public static function directory()
    {
        return expAppStore::runDir() . '/runs';
    }

    public static function isId( $id )
    {
        return is_string( $id ) && preg_match( self::ID_PATTERN, $id ) === 1;
    }

    public static function newId()
    {
        return date( 'Ymd-His' ) . '-' . bin2hex( random_bytes( 4 ) );
    }

    /**
     * Checks a specification and fills in its defaults.
     *
     * @return array|string the specification, or why it cannot run
     */
    public static function validate( array $spec )
    {
        $spec += array( 'action' => '', 'package' => '', 'version' => '', 'method' => '', 'extension' => '', 'repository' => '',
                        'key_secret' => '', 'local_changes' => '', 'of' => '' );
        if ( !in_array( $spec['action'], self::ACTIONS, true ) )
        {
            return 'Unknown action: ' . $spec['action'];
        }
        if ( $spec['action'] === 'rollback' )
        {
            $of = self::fetch( $spec['of'] );
            if ( !$of )
            {
                return 'No run ' . $spec['of'] . ' to roll back';
            }
            if ( $of->data['action'] === 'rollback' )
            {
                return 'A rollback is not rolled back; install the version you want instead';
            }
            foreach ( array( 'package', 'method', 'extension', 'repository', 'key_secret' ) as $key )
            {
                $spec[$key] = $of->data['spec'][$key];
            }
            $spec['version'] = $of->data['spec']['version'];
            return $spec;
        }
        if ( !expAppStore::isPackageName( $spec['package'] ) )
        {
            return 'Not a package name: ' . $spec['package'];
        }
        if ( !expAppStore::isVersion( $spec['version'] ) )
        {
            return 'Not a release version: ' . $spec['version'];
        }
        $methods = (array)expAppStore::setting( 'Install', 'Methods', array( 'composer', 'git' ) );
        if ( $spec['method'] === '' )
        {
            $spec['method'] = (string)expAppStore::setting( 'Install', 'DefaultMethod', 'composer' );
        }
        if ( !in_array( $spec['method'], $methods, true ) )
        {
            return 'Not an install method of this site: ' . $spec['method'];
        }
        if ( $spec['local_changes'] === '' )
        {
            $spec['local_changes'] = (string)expAppStore::setting( 'Install', 'LocalChanges', 'refuse' );
        }
        if ( !in_array( $spec['local_changes'], array( 'refuse', 'stash' ), true ) )
        {
            return 'Local changes: refuse or stash';
        }
        if ( $spec['method'] === 'git' )
        {
            if ( $spec['extension'] === '' )
            {
                $spec['extension'] = substr( $spec['package'], strpos( $spec['package'], '/' ) + 1 );
            }
            if ( !preg_match( '/^[A-Za-z0-9_][A-Za-z0-9_.-]{0,63}$/', $spec['extension'] ) )
            {
                return 'Not an extension directory name: ' . $spec['extension'];
            }
            if ( !preg_match( '#^(https://|ssh://|[A-Za-z0-9._-]+@)[^\s]+$#', $spec['repository'] ) )
            {
                return 'Installing with git needs the repository address (https or ssh)';
            }
            if ( $spec['key_secret'] === '' )
            {
                $spec['key_secret'] = self::keySecretFor( $spec['repository'] );
            }
            if ( $spec['key_secret'] !== '' && !preg_match( '/^[A-Za-z0-9_.:-]{1,128}$/', $spec['key_secret'] ) )
            {
                return 'Not a secret name: ' . $spec['key_secret'];
            }
        }
        return $spec;
    }

    /** The secret of [Install] KeySecret[<host>] for a repository's host, '' when none */
    public static function keySecretFor( $repository )
    {
        $host = '';
        if ( preg_match( '#^(?:https://|ssh://(?:[^@/]+@)?|[A-Za-z0-9._-]+@)([A-Za-z0-9.-]+)#', (string)$repository, $m ) )
        {
            $host = strtolower( $m[1] );
        }
        $secrets = (array)expAppStore::setting( 'Install', 'KeySecret', array() );
        return $host !== '' && isset( $secrets[$host] ) ? (string)$secrets[$host] : '';
    }

    /**
     * Writes a new run, queued.
     *
     * @return expAppStoreRun|string the run, or why it cannot run
     */
    public static function create( array $spec, $userLogin = '' )
    {
        $spec = self::validate( $spec );
        if ( !is_array( $spec ) )
        {
            return $spec;
        }
        $nodes = expAppStoreNodes::load();
        if ( $nodes['errors'] )
        {
            return "settings/cluster.ini has errors:\n" . implode( "\n", $nodes['errors'] );
        }
        $id = self::newId();
        $spec['id'] = $id;
        $run = new self( array(
            'id'       => $id,
            'action'   => $spec['action'],
            'package'  => $spec['package'],
            'version'  => $spec['version'],
            'method'   => $spec['method'],
            'spec'     => $spec,
            'label'    => expAppStoreNodes::label( $spec ),
            'nodes'    => array_keys( $nodes['hosts'] ),
            'cluster'  => $nodes['cluster'],
            'status'   => 'queued',
            'runner'   => '',
            'queue_job' => '',
            'user'     => $userLogin !== '' ? $userLogin : self::currentLogin(),
            'created'  => time(),
            'started'  => null,
            'finished' => null,
            'results'  => array(),
            'progress' => array( 'done' => 0, 'total' => count( $nodes['hosts'] ), 'message' => 'Queued' ),
            'rolled_back_by' => '',
        ) );
        $run->store();
        file_put_contents( self::logFile( $id ), '' );
        self::prune();
        return $run;
    }

    public static function fetch( $id )
    {
        if ( !self::isId( $id ) )
        {
            return null;
        }
        $data = expAppStore::readJson( self::directory() . '/' . $id . '.json' );
        return $data ? new self( $data ) : null;
    }

    /**
     * The runs, newest first; $package: only those of one package.
     *
     * @return array list of run data
     */
    public static function fetchList( $limit = 50, $package = '' )
    {
        $files = glob( self::directory() . '/*.json' ) ?: array();
        rsort( $files );
        $runs = array();
        foreach ( $files as $file )
        {
            $data = expAppStore::readJson( $file );
            if ( $data && ( $package === '' || $data['package'] === $package ) )
            {
                $runs[] = $data;
                if ( count( $runs ) >= $limit )
                {
                    break;
                }
            }
        }
        return $runs;
    }

    public static function logFile( $id )
    {
        return self::directory() . '/' . $id . '.log';
    }

    public function log()
    {
        return is_file( self::logFile( $this->data['id'] ) ) ? (string)file_get_contents( self::logFile( $this->data['id'] ) ) : '';
    }

    public function store()
    {
        return expAppStore::writeJson( self::directory() . '/' . $this->data['id'] . '.json', $this->data );
    }

    public function write( $text )
    {
        file_put_contents( self::logFile( $this->data['id'] ), $text, FILE_APPEND );
    }

    /**
     * Runs it: on each node the App Store step and the deploy, one node after the other; when a node fails, the
     * nodes done before are rolled back. $progress( done, total, message ) is told after each node.
     *
     * @return bool success
     */
    public function execute( $progress = null )
    {
        if ( $this->data['status'] !== 'queued' )
        {
            return $this->data['status'] === 'finished';
        }
        $lock = fopen( self::directory() . '/.lock', 'c' );
        if ( !$lock || !flock( $lock, LOCK_EX | LOCK_NB ) )
        {
            $this->write( "Another App Store run is in progress; this one waits in the queue.\n" );
            return false;
        }
        $this->data['status'] = 'running';
        $this->data['started'] = time();
        $this->data['pid'] = getmypid();
        $this->store();

        $nodes = expAppStoreNodes::load();
        $names = array_values( array_intersect( $this->data['nodes'], array_keys( $nodes['hosts'] ) ) );
        $spec = $this->data['spec'];
        $this->write( '== ' . $this->data['label'] . ' on ' . count( $names ) . ' node(s): ' . implode( ', ', $names ) . ' ==' . "\n" );
        $done = array();
        $ok = true;
        foreach ( $names as $i => $name )
        {
            $this->setProgress( $i, count( $names ), 'Node ' . $name . ': ' . $this->data['label'], $progress );
            $this->write( "\n-- node " . $name . " --\n" );
            $result = expAppStoreNodes::runOn( $nodes, $name, expAppStoreNodes::steps( $nodes['hosts'][$name], $spec ) );
            $this->writeResult( $name, $result );
            $this->data['results'][$name] = self::shortResult( $result );
            $this->store();
            if ( !$result['ok'] )
            {
                $ok = false;
                break;
            }
            $done[] = $name;
        }

        if ( !$ok && $done && $spec['action'] !== 'rollback' )
        {
            $this->write( "\n== A node failed: rolling back the node(s) done before: " . implode( ', ', $done ) . " ==\n" );
            $back = $spec;
            $back['action'] = 'rollback';
            $back['of'] = $this->data['id'];
            foreach ( array_reverse( $done ) as $name )
            {
                $this->write( "\n-- node " . $name . " (rollback) --\n" );
                $result = expAppStoreNodes::runOn( $nodes, $name, expAppStoreNodes::steps( $nodes['hosts'][$name], $back ) );
                $this->writeResult( $name, $result );
                $this->data['results'][$name]['rolled_back'] = $result['ok'];
            }
        }

        $this->data['status'] = $ok ? 'finished' : 'failed';
        $this->data['finished'] = time();
        $this->setProgress( count( $names ), count( $names ), $ok ? 'Finished' : 'Failed', $progress );
        if ( $ok && $spec['action'] === 'rollback' )
        {
            $of = self::fetch( $spec['of'] );
            if ( $of )
            {
                $of->data['rolled_back_by'] = $this->data['id'];
                $of->store();
            }
        }
        if ( $ok && expAppStoreNodes::currentUser() !== 'root' )
        {
            foreach ( $nodes['hosts'] as $name => $host )
            {
                if ( $host['engine'] === 'velocity' )
                {
                    $this->write( "\nNote: " . $name . ' serves the site with Velocity, whose workers keep the classes they started with: an administrator restarts it now (vcc restart <site> or exp:velocity restart) so the new code is used.' . "\n" );
                }
            }
        }
        $this->write( "\n" . ( $ok ? 'PASS' : 'FAIL' ) . ' ' . $this->data['label'] . ' (' . ( $this->data['finished'] - $this->data['started'] ) . " s)\n" );
        $this->store();
        flock( $lock, LOCK_UN );
        fclose( $lock );
        return $ok;
    }

    protected function setProgress( $done, $total, $message, $progress )
    {
        $this->data['progress'] = array( 'done' => $done, 'total' => $total, 'message' => $message );
        $this->store();
        if ( $progress )
        {
            call_user_func( $progress, $done, $total, $message );
        }
    }

    protected function writeResult( $name, array $result )
    {
        foreach ( $result['steps'] as $step )
        {
            $this->write( '$ ' . $step['label'] . "\n" );
            $out = trim( $step['stdout'] . ( trim( $step['stderr'] ) !== '' ? "\n" . $step['stderr'] : '' ) );
            if ( $out !== '' )
            {
                $this->write( $out . "\n" );
            }
            $this->write( ( $step['exit'] === 0 ? 'PASS' : 'FAIL (exit ' . $step['exit'] . ')' ) . ' ' . $step['label'] . ' on ' . $name
                . sprintf( ', %.1f s', $step['ms'] / 1000 ) . "\n" );
        }
        if ( !$result['steps'] )
        {
            $this->write( 'FAIL ' . $name . ': nothing ran (exit ' . $result['exit'] . ")\n" );
        }
    }

    protected static function shortResult( array $result )
    {
        $steps = array();
        foreach ( $result['steps'] as $step )
        {
            $steps[] = array( 'label' => $step['label'], 'exit' => $step['exit'], 'ms' => $step['ms'] );
        }
        return array( 'ok' => $result['ok'], 'exit' => $result['exit'], 'ms' => $result['ms'], 'steps' => $steps );
    }

    /**
     * How a run is started ([Install] Runner):
     *   expqueue  a job of the queue (appstore.run): its worker (or its cron part) runs it as the site user, which
     *             reaches the other nodes with its own ssh key (settings/cluster.ini Ssh=, its ~/.ssh/config)
     *   sync      within the request, or on the command line
     *   auto      on the command line: sync; from the admin: sync when every node is this machine and needs no other
     *             user, else expqueue when it is active, else none (the run is refused with the reason)
     *
     * A run never uses sudo for the user it runs as already, and never tries sudo from a web request.
     *
     * @return string expqueue, sync or blocked
     */
    public static function runner( array $nodes = null )
    {
        $setting = (string)expAppStore::setting( 'Install', 'Runner', 'auto' );
        $queue = class_exists( 'expQueue' ) && in_array( 'expqueue', eZExtension::activeExtensions(), true );
        if ( $setting === 'sync' || ( $setting === 'auto' && PHP_SAPI === 'cli' ) )
        {
            return 'sync';
        }
        if ( $setting === 'expqueue' )
        {
            return $queue ? 'expqueue' : 'blocked';
        }
        $nodes = $nodes !== null ? $nodes : expAppStoreNodes::load();
        if ( expAppStoreNodes::privilegeNeed( $nodes ) === '' && !expAppStoreNodes::remoteNodes( $nodes ) )
        {
            return 'sync';
        }
        return $queue ? 'expqueue' : 'blocked';
    }

    /** Why runs are blocked here, for the pages ('' when they are not) */
    public static function blockedReason()
    {
        $nodes = expAppStoreNodes::load();
        $runner = self::runner( $nodes );
        $need = expAppStoreNodes::privilegeNeed( $nodes );
        if ( $runner === 'blocked' )
        {
            return 'Runs of this site go to its other nodes, which a web request does not reach, and the job queue (expqueue) is not active. '
                . 'Activate expqueue (its worker runs installs as the site user), or install from the command line: '
                . 'php extension/exp_app_store/bin/php/appstore.php install <vendor/name>.';
        }
        if ( $need !== '' )
        {
            return 'A run would need sudo here: ' . $need . '. The site user does not get sudo; set that node\'s User= to the site user '
                . '(settings/cluster.ini), so each node runs its steps as the user that may write its files.';
        }
        return '';
    }

    /**
     * Starts the run: a job of expqueue, or here (the request waits for it).
     */
    public function start()
    {
        $runner = self::runner();
        $this->data['runner'] = $runner;
        $reason = self::blockedReason();
        if ( $runner === 'blocked' || $reason !== '' )
        {
            $this->data['status'] = 'failed';
            $this->data['finished'] = time();
            $this->data['progress']['message'] = 'Not started';
            $this->write( "Not started: " . $reason . "\n" );
            $this->store();
            return false;
        }
        if ( $runner === 'expqueue' )
        {
            try
            {
                $job = expQueue::enqueue( 'appstore.run', array( 'run' => $this->data['id'] ), array( 'idempotency_key' => 'appstore:' . $this->data['id'] ) );
                $this->data['queue_job'] = (string)$job->attribute( 'uuid' );
                $this->data['progress']['message'] = 'Waiting for the job queue (expqueue)';
                $this->store();
                $this->write( "Queued as a job of expqueue.\n" );
                return true;
            }
            catch ( Exception $e )
            {
                $this->write( 'The job queue refused the run: ' . $e->getMessage() . "\n" );
                $this->data['status'] = 'failed';
                $this->store();
                return false;
            }
        }
        $this->store();
        @set_time_limit( 0 );
        @ignore_user_abort( true );
        return $this->execute();
    }

    protected static function currentLogin()
    {
        if ( PHP_SAPI === 'cli' )
        {
            $info = function_exists( 'posix_getpwuid' ) ? posix_getpwuid( posix_geteuid() ) : false;
            return 'cli:' . ( $info ? $info['name'] : get_current_user() );
        }
        $user = eZUser::currentUser();
        return $user ? (string)$user->attribute( 'login' ) : '';
    }

    protected static function prune()
    {
        $keep = max( 10, (int)expAppStore::setting( 'Install', 'KeepRuns', 200 ) );
        $files = glob( self::directory() . '/*.json' ) ?: array();
        rsort( $files );
        foreach ( array_slice( $files, $keep ) as $file )
        {
            @unlink( $file );
            @unlink( substr( $file, 0, -5 ) . '.log' );
        }
    }
}
