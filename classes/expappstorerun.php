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
     *   service   the App Store runner service (share/systemd/exp-appstore-runner@.path and .service): the request
     *             leaves a trigger file in <root>/var/appstore-queue, systemd starts appstore.php run-pending as root on
     *             this node, which runs the steps as each host's user and reaches the other nodes over root's ssh, the
     *             way exp:cluster:run does. The web request needs neither sudo nor ssh keys.
     *   expqueue  a job of the queue (its worker runs as the site user: right for a site whose nodes need no other
     *             user and no ssh)
     *   sync      within the request or the command line
     *   auto      the service when it is installed, else expqueue when a worker runs and the nodes need no privileges,
     *             else within the request when they need none; else none: the run is refused with the reason
     *
     * @return string service, expqueue, sync or blocked
     */
    public static function runner( array $nodes = null )
    {
        $setting = (string)expAppStore::setting( 'Install', 'Runner', 'auto' );
        if ( in_array( $setting, array( 'service', 'sync' ), true ) )
        {
            return $setting;
        }
        $nodes = $nodes !== null ? $nodes : expAppStoreNodes::load();
        $need = expAppStoreNodes::privilegeNeed( $nodes );
        $queue = class_exists( 'expQueue' ) && in_array( 'expqueue', eZExtension::activeExtensions(), true );
        if ( $setting === 'expqueue' )
        {
            return $queue ? 'expqueue' : 'blocked';
        }
        if ( self::serviceInstalled() )
        {
            return 'service';
        }
        if ( $need !== '' )
        {
            return 'blocked';
        }
        if ( $queue && class_exists( 'expQueueWorker' ) )
        {
            try
            {
                if ( expQueueWorker::live() )
                {
                    return 'expqueue';
                }
            }
            catch ( Exception $e )
            {
            }
        }
        return 'sync';
    }

    /** Why runs are blocked here, for the pages ('' when they are not) */
    public static function blockedReason()
    {
        $nodes = expAppStoreNodes::load();
        if ( self::runner( $nodes ) !== 'blocked' )
        {
            return '';
        }
        $need = expAppStoreNodes::privilegeNeed( $nodes );
        return ( $need !== '' ? 'Runs need privileges this web server does not have: ' . $need . '. ' : 'The job queue is not active. ' )
            . 'Install the App Store runner service on this node (extension/exp_app_store/doc/INSTALLING_APPS.md, "The runner service"), '
            . 'or run installs from the command line as root: php extension/exp_app_store/bin/php/appstore.php install <vendor/name>.';
    }

    /** The trigger files of the runner service */
    public static function queueDir()
    {
        return expAppStore::root() . '/var/appstore-queue';
    }

    /** Whether the runner service answered lately (it writes queue/.service on each start and every install of it) */
    public static function serviceInstalled()
    {
        return is_file( self::queueDir() . '/.service' );
    }

    /**
     * Starts the run: the runner service, a job of expqueue, or here (the request waits for it).
     */
    public function start()
    {
        $runner = self::runner();
        $this->data['runner'] = $runner;
        if ( $runner === 'blocked' )
        {
            $this->data['status'] = 'failed';
            $this->data['finished'] = time();
            $this->data['progress']['message'] = 'Not started';
            $this->write( "Not started: " . self::blockedReason() . "\n" );
            $this->store();
            return false;
        }
        if ( $runner === 'service' )
        {
            $dir = self::queueDir();
            if ( ( is_dir( $dir ) || @mkdir( $dir, 0775, true ) ) && file_put_contents( $dir . '/' . $this->data['id'] . '.run', $this->data['id'] . "\n" ) !== false )
            {
                @chmod( $dir . '/' . $this->data['id'] . '.run', 0664 );
                $this->data['progress']['message'] = 'Waiting for the App Store runner service';
                $this->store();
                $this->write( "Queued for the App Store runner service.\n" );
                return true;
            }
            $this->write( 'Could not write the trigger file in ' . $dir . "\n" );
            $this->data['status'] = 'failed';
            $this->store();
            return false;
        }
        if ( $runner === 'expqueue' )
        {
            try
            {
                $job = expQueue::enqueue( 'appstore.run', array( 'run' => $this->data['id'] ), array( 'idempotency_key' => 'appstore:' . $this->data['id'] ) );
                $this->data['queue_job'] = (string)$job->attribute( 'uuid' );
                $this->data['progress']['message'] = 'Waiting for a queue worker';
                $this->store();
                return true;
            }
            catch ( Exception $e )
            {
                $this->write( 'The job queue refused the run (' . $e->getMessage() . "); running it now instead.\n" );
                $this->data['runner'] = 'sync';
            }
        }
        $this->store();
        @set_time_limit( 0 );
        @ignore_user_abort( true );
        return $this->execute();
    }

    /**
     * The runner service's work (appstore.php run-pending, as root): every queued run with a trigger file, oldest
     * first, each trigger removed before its run starts. Returns the number of runs done.
     */
    public static function runPending( $say = null )
    {
        $dir = self::queueDir();
        if ( !is_dir( $dir ) )
        {
            @mkdir( $dir, 0775, true );
        }
        file_put_contents( $dir . '/.service', json_encode( array( 'time' => time(), 'user' => expAppStoreNodes::currentUser(), 'host' => php_uname( 'n' ) ) ) );
        $done = 0;
        for ( $round = 0; $round < 50; $round++ )
        {
            $files = glob( $dir . '/*.run' ) ?: array();
            if ( !$files )
            {
                break;
            }
            sort( $files );
            foreach ( $files as $file )
            {
                $id = basename( $file, '.run' );
                @unlink( $file );
                $run = self::fetch( $id );
                if ( !$run || $run->data['status'] !== 'queued' )
                {
                    continue;
                }
                if ( $say )
                {
                    call_user_func( $say, 'Run ' . $id . ': ' . $run->data['label'] );
                }
                $run->execute();
                $done++;
            }
        }
        return $done;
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
