<?php

declare( strict_types=1 );

use ArtisanPackUI\CMSFramework\Modules\Core\Updates\Exceptions\UpdateException;
use ArtisanPackUI\CMSFramework\Modules\Core\Updates\Managers\ApplicationUpdateManager;
use ArtisanPackUI\CMSFramework\Modules\Core\Updates\ValueObjects\UpdateInfo;
use ArtisanPackUI\CMSFramework\Modules\Plugins\Exceptions\ComposerDependencyNotSatisfiedException;
use ArtisanPackUI\CMSFramework\Modules\Plugins\Support\ProcessComposerPackageInstaller;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;

/**
 * Set or unset an environment variable in both places a subprocess inherits
 * it from.
 */
function setComposerTestEnv( string $name, ?string $value ): void
{
    putenv( null === $value ? $name : "{$name}={$value}" );

    if ( null === $value ) {
        // phpcs:ignore ArtisanPackUI.Security.ValidatedSanitizedInput.SuperglobalNotSanitized
        unset( $_ENV[ $name ] );
    } else {
        $_ENV[ $name ] = $value;
    }
}

/**
 * A manager with an update available and its steps recorded, not run.
 */
function composerPreflightManager(): ApplicationUpdateManager
{
    return new class extends ApplicationUpdateManager {
        public bool $ranSteps = false;

        public function checkForUpdate(): UpdateInfo
        {
            return new UpdateInfo(
                currentVersion: '1.0.0',
                latestVersion: '2.0.0',
                downloadUrl: 'https://example.test/app-2.0.0.zip',
            );
        }

        protected function acquireUpdateLock()
        {
            return null;
        }

        protected function releaseUpdateLock( $handle ): void
        {
        }

        protected function runUpdateSteps( string $targetVersion, UpdateInfo $updateInfo ): bool
        {
            $this->ranSteps = true;

            return true;
        }
    };
}

beforeEach( function (): void {
    $this->originalEnv = [];

    foreach ( [ 'HOME', 'COMPOSER_HOME', 'COMPOSER_BINARY' ] as $name ) {
        // phpcs:ignore ArtisanPackUI.Security.ValidatedSanitizedInput.SuperglobalNotSanitized
        $this->originalEnv[ $name ] = [ getenv( $name ), $_ENV[ $name ] ?? null ];
        setComposerTestEnv( $name, null );
    }

    config()->set( 'app.version', '1.0.0' );
    config()->set( 'cms.updates.composer_binary', '/opt/fake/bin/composer' );
    config()->set( 'cms.updates.composer_home', null );

    // Its own lock file, so parallel test processes do not refuse each other.
    $this->statePath = sys_get_temp_dir() . '/cmsfw-env-state-' . bin2hex( random_bytes( 6 ) ) . '.json';
    config()->set( 'cms.updates.state_path', $this->statePath );
} );

afterEach( function (): void {
    @unlink( $this->statePath );
    @unlink( $this->statePath . '.lock' );

    foreach ( $this->originalEnv as $name => [ $process, $env ] ) {
        putenv( false === $process ? $name : "{$name}={$process}" );

        if ( null === $env ) {
            // phpcs:ignore ArtisanPackUI.Security.ValidatedSanitizedInput.SuperglobalNotSanitized
            unset( $_ENV[ $name ] );
        } else {
            $_ENV[ $name ] = $env;
        }
    }
} );

describe( 'the Composer environment (#476)', function (): void {
    it( 'falls back to storage/composer when no home directory is set', function (): void {
        expect( invokeMethod( new ApplicationUpdateManager, 'composerEnvironment' ) )
            ->toBe( [ 'COMPOSER_HOME' => storage_path( 'composer' ) ] );
    } );

    it( 'uses the configured fallback', function (): void {
        config()->set( 'cms.updates.composer_home', '/home/forge/.config/composer' );

        expect( invokeMethod( new ApplicationUpdateManager, 'composerEnvironment' ) )
            ->toBe( [ 'COMPOSER_HOME' => '/home/forge/.config/composer' ] );
    } );

    it( 'treats empty values as unset', function (): void {
        setComposerTestEnv( 'HOME', '' );
        setComposerTestEnv( 'COMPOSER_HOME', '' );
        config()->set( 'cms.updates.composer_home', '' );

        expect( invokeMethod( new ApplicationUpdateManager, 'composerEnvironment' ) )
            ->toBe( [ 'COMPOSER_HOME' => storage_path( 'composer' ) ] );
    } );

    it( 'passes on a home directory that is already set', function ( string $name ): void {
        setComposerTestEnv( $name, '/home/tester' );
        config()->set( 'cms.updates.composer_home', '/ignored' );

        expect( invokeMethod( new ApplicationUpdateManager, 'composerEnvironment' ) )->toBe( [ $name => '/home/tester' ] );
    } )->with( [ 'HOME', 'COMPOSER_HOME' ] );

    it( 'respects a COMPOSER_HOME that only the .env file sets', function (): void {
        $_ENV['COMPOSER_HOME'] = '/from/dotenv';

        expect( invokeMethod( new ApplicationUpdateManager, 'composerEnvironment' ) )
            ->toBe( [ 'COMPOSER_HOME' => '/from/dotenv' ] );
    } );

    it( 'reaches a real subprocess when only putenv() set the home directory', function (): void {
        // phpcs:ignore ArtisanPackUI.Security.ValidatedSanitizedInput.SuperglobalNotSanitized
        $server = $_SERVER;
        // phpcs:ignore ArtisanPackUI.Security.ValidatedSanitizedInput.SuperglobalNotSanitized
        unset( $_SERVER['HOME'] );
        putenv( 'HOME=/from/putenv' );

        try {
            $result = Process::env( invokeMethod( new ApplicationUpdateManager, 'composerEnvironment' ) )
                ->run( [ PHP_BINARY, '-r', 'echo getenv( "HOME" );' ] );
        } finally {
            $_SERVER = $server;
        }

        expect( $result->output() )->toBe( '/from/putenv' );
    } );
} );

describe( 'Composer subprocesses without a home directory (#476)', function (): void {
    it( 'passes the fallback to the install and the stale-lock recovery', function (): void {
        Process::fake( [
            '*install*' => Process::result( '', 'Required package "psr/container" is in the lock file as "1.0.0" but that does not satisfy your constraint "^2.0.0".', 4 ),
            '*update*'  => Process::result(),
        ] );

        invokeMethod( new ApplicationUpdateManager, 'runComposerInstall' );

        foreach ( [ ' install ', ' update ' ] as $subcommand ) {
            Process::assertRan( fn ( PendingProcess $process ): bool => str_contains( $process->command, $subcommand )
                && [ 'COMPOSER_HOME' => storage_path( 'composer' ) ] === $process->environment );
        }
    } );

    it( 'passes the fallback to the rollback probe', function (): void {
        Process::fake();

        invokeMethod( new ApplicationUpdateManager, 'verifyComposerBinaryAvailable' );

        Process::assertRan( fn ( PendingProcess $process ): bool => str_contains( $process->command, '--version' )
            && [ 'COMPOSER_HOME' => storage_path( 'composer' ) ] === $process->environment );
    } );

    it( 'passes the fallback to a plugin package install', function (): void {
        Process::fake( [ '*' => Process::result( '', 'stop here', 1 ) ] );

        expect( fn () => ( new ProcessComposerPackageInstaller )->install( 'convertkit', [ 'artisanpack-ui/convertkit' => '^1.2' ] ) )
            ->toThrow( ComposerDependencyNotSatisfiedException::class );

        Process::assertRan( fn ( PendingProcess $process ): bool => str_contains( $process->command, ' require ' )
            && [ 'COMPOSER_HOME' => storage_path( 'composer' ) ] === $process->environment );
    } );
} );

describe( 'secrets in Composer output (#476)', function (): void {
    beforeEach( function (): void {
        Process::fake( [ '*' => Process::result( '', <<<'TXT'
            In JsonFile.php line 401:

              "/home/forge/.config/composer/auth.json" does not contain valid JSON
              Parse error on line 3:
              ...hp_FAKESECRET123"  "x": "y" }}
              ---------------------^
              Expected one of: 'EOF', '}', ':', ',', ']'

              https://alice:s3cr3t-token@repo.example.com/pkg.zip
            TXT, 1 ) ] );
    } );

    it( 'are masked in the exception', function ( string $method ): void {
        try {
            invokeMethod( new ApplicationUpdateManager, $method );
        } catch ( UpdateException $e ) {
            expect( $e->getMessage() )
                ->toContain( 'Parse error on line 3:', "Expected one of: 'EOF'", 'https://***@repo.example.com' )
                ->not->toContain( 'FAKESECRET123' )
                ->not->toContain( 's3cr3t-token' );

            return;
        }

        $this->fail( 'Expected an UpdateException.' );
    } )->with( [ 'assertComposerCanRun', 'runComposerInstall' ] );
} );

describe( 'the Composer preflight (#476)', function (): void {
    it( 'refuses the update before its first step when Composer cannot run', function (): void {
        Process::fake( [
            '*config home*' => Process::result( '', 'The HOME or COMPOSER_HOME environment variable must be set', 1 ),
        ] );

        $manager = composerPreflightManager();

        expect( fn () => $manager->performUpdate() )
            ->toThrow( UpdateException::class, 'The HOME or COMPOSER_HOME environment variable must be set' );

        expect( $manager->ranSteps )->toBeFalse();
    } );

    it( 'runs the update with the same environment once Composer responds', function (): void {
        Process::fake();

        $manager = composerPreflightManager();

        expect( $manager->performUpdate() )->toBeTrue()
            ->and( $manager->ranSteps )->toBeTrue();

        Process::assertRanTimes( fn ( PendingProcess $process ): bool => str_contains( $process->command, "'/opt/fake/bin/composer' config home" )
            && base_path() === $process->path
            && [ 'COMPOSER_HOME' => storage_path( 'composer' ) ] === $process->environment, 1 );
    } );

    it( 'runs when COMPOSER_BINARY takes precedence over an overridden install command', function (): void {
        config()->set( 'cms.updates.composer_install_command', 'bin/custom-composer install' );
        Process::fake();

        expect( composerPreflightManager()->performUpdate() )->toBeTrue();

        Process::assertRan( fn ( PendingProcess $process ): bool => str_contains( $process->command, "'/opt/fake/bin/composer' config home" ) );
    } );

    it( 'is skipped when the install command is overridden', function (): void {
        config()->set( 'cms.updates.composer_binary', null );
        config()->set( 'cms.updates.composer_install_command', 'bin/custom-composer install' );
        Process::fake();

        expect( composerPreflightManager()->performUpdate() )->toBeTrue();

        Process::assertNothingRan();
    } );
} );
