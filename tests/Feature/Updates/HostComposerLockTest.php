<?php

declare( strict_types=1 );

use ArtisanPackUI\CMSFramework\Modules\Core\Updates\Exceptions\UpdateException;
use ArtisanPackUI\CMSFramework\Modules\Core\Updates\Managers\ApplicationUpdateManager;
use ArtisanPackUI\CMSFramework\Modules\Core\Updates\Support\HostComposerLock;
use ArtisanPackUI\CMSFramework\Modules\Core\Updates\Support\UpdateStateStore;
use ArtisanPackUI\CMSFramework\Modules\Core\Updates\UpdateChecker;
use ArtisanPackUI\CMSFramework\Modules\Core\Updates\ValueObjects\UpdateInfo;
use ArtisanPackUI\CMSFramework\Modules\Plugins\Exceptions\ComposerDependencyNotSatisfiedException;
use ArtisanPackUI\CMSFramework\Modules\Plugins\Support\ProcessComposerPackageInstaller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/**
 * Whether the shared lock is free right now.
 */
function hostComposerLockIsFree(): bool
{
    $lock   = new HostComposerLock;
    $handle = $lock->open();
    $free   = $lock->lock( $handle );

    $lock->release( $handle );

    return $free;
}

/**
 * Hold the shared lock as another process would. A separate handle is a
 * separate holder, even in one process.
 *
 * @return resource
 */
function holdHostComposerLock()
{
    $lock   = new HostComposerLock;
    $handle = $lock->open();

    expect( $lock->lock( $handle ) )->toBeTrue();

    return $handle;
}

/**
 * Install one package for a plugin.
 */
function installPluginPackage(): void
{
    ( new ProcessComposerPackageInstaller )->install( 'convertkit', [ 'artisanpack-ui/convertkit' => '^1.2' ] );
}

/**
 * Record an update in progress under the given PID.
 */
function recordUpdateInProgress( int $pid ): void
{
    file_put_contents( ( new UpdateStateStore )->path(), json_encode( [ 'status' => 'in_progress', 'pid' => $pid ] ) );
}

/**
 * A manager with an update available that restores for real and hands
 * control to the test where Composer and Artisan would run.
 */
function hostLockManager( ?Closure $duringUpdate = null, ?Closure $duringComposer = null ): ApplicationUpdateManager
{
    $manager = new class extends ApplicationUpdateManager {
        public ?Closure $duringUpdate = null;

        public ?Closure $duringComposer = null;

        public int $composerRuns = 0;

        public bool $ranSteps = false;

        protected function assertComposerCanRun(): void
        {
        }

        protected function verifyComposerBinaryAvailable(): void
        {
        }

        protected function runComposerInstall(): void
        {
            $this->composerRuns++;

            if ( null !== $this->duringComposer ) {
                ( $this->duringComposer )( $this );
            }
        }

        protected function clearCaches(): void
        {
        }

        protected function enableMaintenanceMode(): void
        {
        }

        protected function disableMaintenanceMode(): void
        {
        }

        protected function runUpdateSteps( string $targetVersion, UpdateInfo $updateInfo ): bool
        {
            $this->ranSteps = true;

            if ( null !== $this->duringUpdate ) {
                ( $this->duringUpdate )( $this );

                return true;
            }

            return parent::runUpdateSteps( $targetVersion, $updateInfo );
        }
    };

    $manager->duringUpdate   = $duringUpdate;
    $manager->duringComposer = $duringComposer;

    $checker = Mockery::mock( UpdateChecker::class );
    $checker->shouldReceive( 'checkForUpdate' )->andReturn( new UpdateInfo(
        currentVersion: '1.0.0',
        latestVersion: '2.0.0',
        downloadUrl: 'https://example.test/app-2.0.0.zip',
    ) );
    $checker->shouldReceive( 'downloadUpdate' )->andReturnUsing( fn (): string => test()->root . '/release.zip' );

    $manager->setUpdateChecker( $checker );

    return $manager;
}

beforeEach( function (): void {
    $this->originalBase = base_path();
    $this->root         = (string) realpath( sys_get_temp_dir() ) . '/cmsfw-lock-' . bin2hex( random_bytes( 6 ) );

    mkdir( $this->root . '/target/app', 0755, true );
    mkdir( $this->root . '/backups', 0755, true );

    app()->setBasePath( $this->root . '/target' );

    file_put_contents( base_path( 'app/Model.php' ), 'old' );
    file_put_contents( base_path( 'composer.json' ), '{"name":"old"}' );

    foreach ( [
        'release.zip'               => [ 'app/Model.php' => 'new', 'composer.json' => '{"name":"new"}' ],
        'backups/backup-1.0.0.zip'  => [ 'app/Model.php' => 'from backup' ],
    ] as $name => $files ) {
        $zip = new ZipArchive;
        $zip->open( $this->root . '/' . $name, ZipArchive::CREATE );

        foreach ( $files as $path => $contents ) {
            $zip->addFromString( $path, $contents );
        }

        $zip->close();
    }

    config( [
        'app.version'                           => '1.0.0',
        'cms.updates.exclude_from_update'       => [ '.env', 'storage', 'vendor' ],
        'cms.updates.backup_path'               => $this->root . '/backups',
        'cms.updates.state_path'                => $this->root . '/state.json',
        'cms.updates.verify_checksum'           => false,
        'cms.updates.verify_composer_lock_sync' => false,
    ] );

    $this->backup = $this->root . '/backups/backup-1.0.0.zip';
    $this->held   = null;

    Process::fake( [ '*' => Process::result( '', 'stop here', 1 ) ] );
} );

afterEach( function (): void {
    ( new HostComposerLock )->release( $this->held );

    app()->setBasePath( $this->originalBase );
    File::deleteDirectory( $this->root );
} );

describe( 'a plugin package install (#489)', function (): void {
    it( 'is refused while an update runs', function (): void {
        $manager = hostLockManager( duringUpdate: fn () => expect( fn () => installPluginPackage() )
            ->toThrow( ComposerDependencyNotSatisfiedException::class, 'is already running' ) );

        expect( $manager->performUpdate() )->toBeTrue();

        Process::assertNothingRan();
    } );

    it( 'is refused while a manual rollback runs', function (): void {
        $manager = hostLockManager( duringComposer: fn () => expect( fn () => installPluginPackage() )
            ->toThrow( ComposerDependencyNotSatisfiedException::class, 'is already running' ) );

        $manager->rollback( $this->backup );

        expect( $manager->composerRuns )->toBe( 1 );
        Process::assertDidntRun( fn ( $process ): bool => str_contains( $process->command, ' require ' ) );
    } );

    it( 'is refused while another plugin package install runs', function (): void {
        $refused = false;

        Process::fake( function () use ( &$refused ) {
            try {
                installPluginPackage();
            } catch ( ComposerDependencyNotSatisfiedException $e ) {
                $refused = str_contains( $e->getMessage(), 'is already running' );
            }

            return Process::result( '', 'stop here', 1 );
        } );

        expect( fn () => installPluginPackage() )->toThrow( ComposerDependencyNotSatisfiedException::class, 'stop here' );
        expect( $refused )->toBeTrue();
    } );

    it( 'is refused when an update without the file lock recorded a live PID', function (): void {
        recordUpdateInProgress( posix_getppid() );

        expect( fn () => installPluginPackage() )
            ->toThrow( ComposerDependencyNotSatisfiedException::class, 'update:status' );

        Process::assertNothingRan();
        expect( hostComposerLockIsFree() )->toBeTrue();
    } );

    it( 'is refused when the lock file cannot be opened', function (): void {
        touch( ( new HostComposerLock )->path() );
        chmod( ( new HostComposerLock )->path(), 0000 );

        try {
            installPluginPackage();
            $this->fail( 'The install must be refused.' );
        } catch ( ComposerDependencyNotSatisfiedException $e ) {
            expect( $e->getMessage() )->toContain( 'could not be opened' )->not->toContain( $this->root );
        }

        Process::assertNothingRan();
    } )->skip( fn (): bool => 0 === posix_geteuid(), 'Root can open any file.' );

    it( 'runs when the lock is free, and releases it on failure', function (): void {
        expect( fn () => installPluginPackage() )
            ->toThrow( ComposerDependencyNotSatisfiedException::class, 'stop here' );

        expect( hostComposerLockIsFree() )->toBeTrue();
    } );
} );

describe( 'an update (#489)', function (): void {
    it( 'is refused before step 1 while a plugin package install runs', function (): void {
        $manager = hostLockManager();

        Process::fake( function () use ( $manager ) {
            expect( fn () => $manager->performUpdate() )
                ->toThrow( UpdateException::class, 'plugin package install is already running' );

            return Process::result( '', 'stop here', 1 );
        } );

        expect( fn () => installPluginPackage() )->toThrow( ComposerDependencyNotSatisfiedException::class, 'stop here' );
        expect( $manager->ranSteps )->toBeFalse();
        expect( $manager->updateState() )->toBeNull();
    } );

    it( 'is refused while a manual rollback runs', function (): void {
        $other   = hostLockManager();
        $manager = hostLockManager( duringComposer: fn () => expect( fn () => $other->performUpdate() )
            ->toThrow( UpdateException::class, 'is already running' ) );

        $manager->rollback( $this->backup );

        expect( $manager->composerRuns )->toBe( 1 );
        expect( $other->ranSteps )->toBeFalse();
    } );

    it( 'keeps the lock when the cache is flushed', function (): void {
        $manager = hostLockManager( duringUpdate: function (): void {
            Cache::flush();

            expect( hostComposerLockIsFree() )->toBeFalse();
        } );

        expect( $manager->performUpdate() )->toBeTrue();
        expect( hostComposerLockIsFree() )->toBeTrue();
    } );

    it( 'still rolls back automatically, under the lock it already holds', function (): void {
        $manager = hostLockManager( duringComposer: function ( $manager ): void {
            expect( hostComposerLockIsFree() )->toBeFalse();

            if ( 1 === $manager->composerRuns ) {
                expect( file_get_contents( base_path( 'app/Model.php' ) ) )->toBe( 'new' );

                throw new RuntimeException( 'composer failed' );
            }
        } );

        expect( fn () => $manager->performUpdate() )->toThrow( RuntimeException::class, 'composer failed' );

        expect( $manager->composerRuns )->toBe( 2 );
        expect( file_get_contents( base_path( 'app/Model.php' ) ) )->toBe( 'old' );
        expect( file_get_contents( base_path( 'composer.json' ) ) )->toBe( '{"name":"old"}' );
        expect( $manager->updateState()['rolled_back'] )->toBeTrue();
        expect( hostComposerLockIsFree() )->toBeTrue();
    } );
} );

describe( 'a manual rollback (#489)', function (): void {
    it( 'is refused while an update runs, and leaves its record alone', function (): void {
        $other   = hostLockManager();
        $manager = hostLockManager( duringUpdate: function () use ( $other ): void {
            recordUpdateInProgress( getmypid() );
            $before = file_get_contents( ( new UpdateStateStore )->path() );

            expect( fn () => $other->rollback( $this->backup ) )->toThrow( UpdateException::class, 'is already running' );
            expect( file_get_contents( ( new UpdateStateStore )->path() ) )->toBe( $before );
        } );

        expect( $manager->performUpdate() )->toBeTrue();
        expect( file_get_contents( base_path( 'app/Model.php' ) ) )->toBe( 'old' );
    } );

    it( 'is refused while a plugin package install runs', function (): void {
        $manager = hostLockManager();

        Process::fake( function () use ( $manager ) {
            expect( fn () => $manager->rollback( $this->backup ) )
                ->toThrow( UpdateException::class, 'plugin package install is already running' );

            return Process::result( '', 'stop here', 1 );
        } );

        expect( fn () => installPluginPackage() )->toThrow( ComposerDependencyNotSatisfiedException::class, 'stop here' );
        expect( file_get_contents( base_path( 'app/Model.php' ) ) )->toBe( 'old' );
        expect( $manager->composerRuns )->toBe( 0 );
    } );

    it( 'runs when the lock is free but a killed update left a PID that looks alive', function (): void {
        recordUpdateInProgress( posix_getppid() );

        hostLockManager()->rollback( $this->backup );

        expect( file_get_contents( base_path( 'app/Model.php' ) ) )->toBe( 'from backup' );
    } );

    it( 'still removes the files the update added when an update is queued meanwhile', function (): void {
        file_put_contents( base_path( 'app/Added.php' ), 'added' );
        ( new UpdateStateStore )->recordExtractionAdditions( [ 'app/Added.php' ] );

        app()->instance( ApplicationUpdateManager::class, hostLockManager(
            duringComposer: fn () => ( new UpdateStateStore )->markQueued( null, '1.0.0', 'database', null ),
        ) );

        expect( Artisan::call( 'update:rollback', [ '--force' => true ] ) )->toBe( 0 );
        expect( file_exists( base_path( 'app/Added.php' ) ) )->toBeFalse();
    } );

    it( 'releases the lock when it fails', function (): void {
        expect( fn () => hostLockManager()->rollback( $this->root . '/missing.zip' ) )
            ->toThrow( UpdateException::class, 'Backup not found' );

        expect( hostComposerLockIsFree() )->toBeTrue();
    } );

    it( 'makes update:rollback fail with the reason while the lock is held', function (): void {
        $this->held = holdHostComposerLock();

        expect( Artisan::call( 'update:rollback', [ '--force' => true ] ) )->toBe( 1 );
        expect( Artisan::output() )->toContain( 'is already running' );
        expect( file_get_contents( base_path( 'app/Model.php' ) ) )->toBe( 'old' );
    } );

    it( 'removes the files the update added before update:rollback lets go of the lock', function (): void {
        file_put_contents( base_path( 'app/Added.php' ), 'added' );

        $manager = new class extends ApplicationUpdateManager {
            public ?bool $freeDuringCleanup = null;

            public function rollback( string $backupPath ): void
            {
            }

            public function removeOrphanedExtractionAdditions(): void
            {
                $this->freeDuringCleanup = hostComposerLockIsFree();
            }
        };

        app()->instance( ApplicationUpdateManager::class, $manager );

        expect( Artisan::call( 'update:rollback', [ '--force' => true ] ) )->toBe( 0 );
        expect( $manager->freeDuringCleanup )->toBeFalse();
        expect( hostComposerLockIsFree() )->toBeTrue();
    } );
} );

it( 'locks a file this user can only read', function (): void {
    $path = ( new HostComposerLock )->path();

    touch( $path );
    chmod( $path, 0444 );

    $this->held = holdHostComposerLock();

    expect( hostComposerLockIsFree() )->toBeFalse();
} );
