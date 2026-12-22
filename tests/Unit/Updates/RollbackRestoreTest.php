<?php

declare( strict_types=1 );

namespace ArtisanPackUI\CMSFramework\Tests\Unit\Updates;

use ArtisanPackUI\CMSFramework\Modules\Core\Updates\Exceptions\UpdateException;
use ArtisanPackUI\CMSFramework\Modules\Core\Updates\Managers\ApplicationUpdateManager;
use ArtisanPackUI\CMSFramework\Modules\Core\Updates\Support\UpdateStateStore;
use Illuminate\Support\Facades\File;
use Orchestra\Testbench\TestCase;
use ZipArchive;

/**
 * Rollback restore tests (#477)
 *
 * @since 2.19.2
 */
class RollbackRestoreTest extends TestCase
{
    /**
     * Temporary directory for the test.
     *
     * @since 2.19.2
     */
    private string $root;

    /**
     * Application base path before the test changed it.
     *
     * @since 2.19.2
     */
    private string $originalBase;

    /**
     * Point the application at an empty temporary tree.
     *
     * @since 2.19.2
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->originalBase = base_path();
        $this->root         = (string) realpath( sys_get_temp_dir() ) . '/cmsfw-restore-' . bin2hex( random_bytes( 6 ) );

        mkdir( $this->root . '/target/app', 0755, true );
        mkdir( $this->root . '/backups', 0755, true );

        app()->setBasePath( $this->root . '/target' );

        config( [
            'cms.updates.exclude_from_update' => ['.env', 'storage', 'vendor'],
            'cms.updates.backup_path'         => 'backups/application',
            'cms.updates.state_path'          => $this->root . '/state.json',
        ] );
    }

    /**
     * Restore the base path and remove the temporary tree.
     *
     * @since 2.19.2
     */
    protected function tearDown(): void
    {
        app()->setBasePath( $this->originalBase );

        foreach ( glob( $this->root . '/target/*', GLOB_ONLYDIR ) ?: [] as $directory ) {
            @chmod( $directory, 0755 );
        }

        File::deleteDirectory( $this->root );

        parent::tearDown();
    }

    /**
     * The backup the updater writes must be one its rollback can restore.
     *
     * @since 2.19.2
     */
    public function test_rollback_restores_a_backup_the_updater_created(): void
    {
        $this->writeFile( 'app/Model.php', 'old' );
        $this->writeFile( 'composer.json', '{}' );
        $this->writeFile( '.env', 'APP_KEY=live' );

        $manager = $this->manager();
        $backup  = $manager->makeBackup();

        $zip = new ZipArchive;
        $zip->open( $backup );
        $this->assertNotFalse( $zip->locateName( 'app/Model.php' ) );
        $this->assertFalse( $zip->locateName( '.env' ) );
        $zip->close();

        $this->writeFile( 'app/Model.php', 'new and longer' );
        unlink( base_path( 'composer.json' ) );

        $manager->rollback( $backup );

        $this->assertSame( 'old', $this->readFile( 'app/Model.php' ) );
        $this->assertSame( '{}', $this->readFile( 'composer.json' ) );
        $this->assertTrue( $manager->composerRan );
    }

    /**
     * Backups from 2.7.1 through 2.19.1 have a leading slash on every entry.
     * They restore under the application, `..` is still refused, and the
     * exclusion list still applies.
     *
     * @since 2.19.2
     */
    public function test_rollback_restores_entries_with_a_leading_slash(): void
    {
        $this->writeFile( 'app/Model.php', 'new' );
        $this->writeFile( '.env', 'live' );

        $this->manager()->rollback( $this->backup( [
            '/app/Model.php'  => 'old',
            '/.env'           => 'from backup',
            '/../escaped.php' => 'escaped',
        ] ) );

        $this->assertSame( 'old', $this->readFile( 'app/Model.php' ) );
        $this->assertSame( 'live', $this->readFile( '.env' ) );
        $this->assertFileDoesNotExist( $this->root . '/escaped.php' );
    }

    /**
     * One bad entry must not stop the others, and each failure is reported
     * with its reason in the exception and the update record.
     *
     * @since 2.19.2
     */
    public function test_rollback_continues_past_failures_and_reports_each_one(): void
    {
        mkdir( base_path( 'app/InTheWay.php' ) );
        $this->writeFile( 'app/Parent', 'a file' );
        ( new UpdateStateStore )->begin( '2.0.0', '1.0.0' );

        $manager = $this->manager();

        try {
            $manager->rollback( $this->backup( [
                'app/InTheWay.php'     => 'x',
                'app/Parent/Child.php' => 'x',
                'app/Last.php'         => 'restored',
            ] ) );
            $this->fail( 'A partial restore must throw.' );
        } catch ( UpdateException $e ) {
            $this->assertStringContainsString( '2 of 3 files could not be restored', $e->getMessage() );
            $this->assertStringContainsString( 'app/InTheWay.php: a directory is in the way of the file ( target: directory, mode 0755', $e->getMessage() );
            $this->assertStringContainsString( 'app/Parent is a file where a directory should be', $e->getMessage() );
        }

        $this->assertSame( 'restored', $this->readFile( 'app/Last.php' ) );
        $this->assertFalse( $manager->composerRan );

        $failures = ( new UpdateStateStore )->read()['rollback_failures'];
        $this->assertSame( ['app/InTheWay.php', 'app/Parent/Child.php'], array_column( $failures, 'entry' ) );

        // A later rollback that works clears the list.
        $manager->rollback( $this->backup( ['app/Last.php' => 'again'] ) );
        $this->assertSame( [], ( new UpdateStateStore )->read()['rollback_failures'] );
    }

    /**
     * The message stays readable when many files fail; the record has them all.
     *
     * @since 2.19.2
     */
    public function test_the_exception_names_only_the_first_five_failures(): void
    {
        $this->writeFile( 'blocked', 'a file' );
        ( new UpdateStateStore )->begin( '2.0.0', '1.0.0' );

        $files = [];

        for ( $i = 1; $i <= 7; $i++ ) {
            $files[ "blocked/{$i}.php" ] = 'x';
        }

        try {
            $this->manager()->rollback( $this->backup( $files ) );
            $this->fail( 'A partial restore must throw.' );
        } catch ( UpdateException $e ) {
            $this->assertStringContainsString( 'blocked/5.php', $e->getMessage() );
            $this->assertStringNotContainsString( 'blocked/6.php', $e->getMessage() );
            $this->assertStringContainsString( 'and 2 more', $e->getMessage() );
        }

        $this->assertCount( 7, ( new UpdateStateStore )->read()['rollback_failures'] );
    }

    /**
     * A permission failure carries PHP's own reason; a read-only file in a
     * writable directory is replaced and keeps its mode.
     *
     * @since 2.19.2
     */
    public function test_rollback_reports_permission_failures_and_replaces_read_only_files(): void
    {
        if ( ! function_exists( 'posix_geteuid' ) || 0 === posix_geteuid() ) {
            $this->markTestSkipped( 'Needs a non-root user for permissions to apply.' );
        }

        $this->writeFile( 'app/ReadOnly.php', 'new' );
        chmod( base_path( 'app/ReadOnly.php' ), 0444 );
        mkdir( base_path( 'locked' ), 0555 );

        try {
            $this->manager()->rollback( $this->backup( [
                'app/ReadOnly.php' => 'old',
                'locked/File.php'  => 'x',
            ] ) );
            $this->fail( 'A partial restore must throw.' );
        } catch ( UpdateException $e ) {
            $this->assertStringContainsString( '1 of 2 files', $e->getMessage() );
            $this->assertStringContainsString( 'Permission denied', $e->getMessage() );
            $this->assertStringContainsString( 'mode 0555', $e->getMessage() );
        }

        clearstatcache();
        $this->assertSame( 'old', $this->readFile( 'app/ReadOnly.php' ) );
        $this->assertSame( 0444, fileperms( base_path( 'app/ReadOnly.php' ) ) & 0777 );
    }

    /**
     * Symlinks never carry a restore outside the application.
     *
     * @since 2.19.2
     */
    public function test_rollback_does_not_write_through_symlinks(): void
    {
        mkdir( $this->root . '/outside' );
        file_put_contents( $this->root . '/outside/file.php', 'untouched' );
        symlink( $this->root . '/outside', base_path( 'linked' ) );
        symlink( $this->root . '/outside/file.php', base_path( 'app/Link.php' ) );

        try {
            $this->manager()->rollback( $this->backup( [
                'app/Link.php'   => 'restored',
                'linked/new.php' => 'x',
            ] ) );
            $this->fail( 'A partial restore must throw.' );
        } catch ( UpdateException $e ) {
            $this->assertStringContainsString( 'resolves outside the application directory', $e->getMessage() );
        }

        $this->assertFalse( is_link( base_path( 'app/Link.php' ) ) );
        $this->assertSame( 'restored', $this->readFile( 'app/Link.php' ) );
        $this->assertSame( 'untouched', file_get_contents( $this->root . '/outside/file.php' ) );
        $this->assertFileDoesNotExist( $this->root . '/outside/new.php' );
    }

    /**
     * A named pipe is reported instead of blocking the rollback.
     *
     * @since 2.19.2
     */
    public function test_rollback_reports_a_target_that_is_not_a_regular_file(): void
    {
        if ( ! function_exists( 'posix_mkfifo' ) ) {
            $this->markTestSkipped( 'Needs the posix extension.' );
        }

        posix_mkfifo( base_path( 'app/Pipe.php' ), 0644 );

        $this->expectException( UpdateException::class );
        $this->expectExceptionMessage( 'not a regular file' );

        $this->manager()->rollback( $this->backup( ['app/Pipe.php' => 'x'] ) );
    }

    /**
     * A file symlinked from a sibling directory whose name starts with the
     * application's is outside the application, so it is not backed up.
     *
     * @since 2.19.2
     */
    public function test_backup_skips_files_from_a_sibling_with_the_same_prefix(): void
    {
        mkdir( $this->root . '/target-shared' );
        file_put_contents( $this->root . '/target-shared/secret.php', 'x' );
        symlink( $this->root . '/target-shared/secret.php', base_path( 'app/Linked.php' ) );
        $this->writeFile( 'app/Model.php', 'old' );

        $zip = new ZipArchive;
        $zip->open( $this->manager()->makeBackup() );

        $this->assertSame( 1, $zip->numFiles );
        $this->assertSame( 'app/Model.php', $zip->getNameIndex( 0 ) );

        $zip->close();
    }

    /**
     * A file the backup cannot read stops it, is named, and leaves no partial
     * archive for `update:rollback` to pick up.
     *
     * @since 2.19.2
     */
    public function test_backup_names_a_file_it_cannot_read(): void
    {
        if ( ! function_exists( 'posix_geteuid' ) || 0 === posix_geteuid() ) {
            $this->markTestSkipped( 'Needs a non-root user for permissions to apply.' );
        }

        $this->writeFile( 'app/Model.php', 'readable' );
        $this->writeFile( 'app/Secret.php', 'x' );
        $this->writeFile( 'app/Zebra.php', 'readable' );
        chmod( base_path( 'app/Secret.php' ), 0000 );

        $manager = $this->manager();

        try {
            $manager->makeBackup();
            $this->fail( 'An incomplete backup must throw.' );
        } catch ( UpdateException $e ) {
            $this->assertStringContainsString( 'could not read app/Secret.php', $e->getMessage() );
        }

        unset( $manager, $e );
        gc_collect_cycles();
        $this->assertSame( [], $this->savedBackups() );
    }

    /**
     * An archive that cannot be saved stops the update with ZipArchive's
     * reason.
     *
     * @since 2.19.2
     */
    public function test_backup_throws_when_the_archive_cannot_be_saved(): void
    {
        $this->writeFile( 'app/Model.php', 'x' );

        $manager = new class extends ApplicationUpdateManager {
            public function makeBackup(): void
            {
                $this->createBackup();
            }

            protected function addDirectoryToZip( ZipArchive $zip, string $sourcePath, string $localPath, array $excludePaths ): void
            {
                parent::addDirectoryToZip( $zip, $sourcePath, $localPath, $excludePaths );

                // The archive reads its files on close, so this makes it fail.
                unlink( base_path( 'app/Model.php' ) );
            }
        };

        try {
            $manager->makeBackup();
            $this->fail( 'A backup that was not saved must throw.' );
        } catch ( UpdateException $e ) {
            $this->assertStringContainsString( 'No such file or directory', $e->getMessage() );
        }

        $this->assertSame( [], $this->savedBackups() );
    }

    /**
     * `ZipArchive::close()` succeeds without writing a file when the archive
     * is empty, which used to pass for a backup.
     *
     * @since 2.19.2
     */
    public function test_backup_throws_when_there_is_nothing_to_back_up(): void
    {
        $this->expectException( UpdateException::class );
        $this->expectExceptionMessage( 'there were no files to back up' );

        $this->manager()->makeBackup();
    }

    /**
     * An entry damaged inside the archive is reported, not counted as restored.
     *
     * @since 2.19.2
     */
    public function test_rollback_reports_a_damaged_entry(): void
    {
        $backup = $this->backup( ['app/Model.php' => 'ORIGINAL-CONTENT'], ZipArchive::CM_STORE );
        $bytes  = (string) file_get_contents( $backup );
        file_put_contents( $backup, str_replace( 'ORIGINAL-CONTENT', 'DAMAGED!-CONTENT', $bytes ) );

        $this->expectException( UpdateException::class );
        $this->expectExceptionMessage( '1 of 1 files could not be restored' );

        $this->manager()->rollback( $backup );
    }

    /**
     * Too little disk space stops the rollback before any file is written. The
     * space the files already use counts as available.
     *
     * @since 2.19.2
     */
    public function test_rollback_checks_disk_space_before_writing(): void
    {
        $this->writeFile( 'app/Model.php', str_repeat( 'n', 1000 ) );
        $backup  = $this->backup( ['app/Model.php' => str_repeat( 'o', 1010 )] );
        $manager = $this->manager();

        $manager->freeSpace = 5.0;

        try {
            $manager->rollback( $backup );
            $this->fail( 'A restore that does not fit must be refused.' );
        } catch ( UpdateException $e ) {
            $this->assertStringContainsString( 'not enough disk space', $e->getMessage() );
        }

        $this->assertSame( str_repeat( 'n', 1000 ), $this->readFile( 'app/Model.php' ) );

        $manager->freeSpace = 10.0;
        $manager->rollback( $backup );

        $this->assertSame( str_repeat( 'o', 1010 ), $this->readFile( 'app/Model.php' ) );
    }

    /**
     * A backup with nothing to restore is a failure, and says so.
     *
     * @since 2.19.2
     */
    public function test_rollback_refuses_a_backup_with_nothing_to_restore(): void
    {
        $this->expectException( UpdateException::class );
        $this->expectExceptionMessage( 'the backup has no files to restore' );

        $this->manager()->rollback( $this->backup( ['.env' => 'x', '../up.php' => 'x'] ) );
    }

    /**
     * Write a file under the application.
     *
     * @since 2.19.2
     *
     * @param  string  $path  Relative path.
     * @param  string  $contents  File contents.
     */
    private function writeFile( string $path, string $contents ): void
    {
        file_put_contents( base_path( $path ), $contents );
    }

    /**
     * Read a file under the application.
     *
     * @since 2.19.2
     *
     * @param  string  $path  Relative path.
     */
    private function readFile( string $path ): string
    {
        return (string) file_get_contents( base_path( $path ) );
    }

    /**
     * Backups in the configured directory.
     *
     * @since 2.19.2
     *
     * @return array<int, string> Paths found.
     */
    private function savedBackups(): array
    {
        return glob( storage_path( 'backups/application/*' ) ) ?: [];
    }

    /**
     * Write a backup archive.
     *
     * @since 2.19.2
     *
     * @param  array<string, string>  $files  Contents keyed by entry name.
     * @param  int  $compression  Compression method.
     *
     * @return string Path to the archive.
     */
    private function backup( array $files, int $compression = ZipArchive::CM_DEFAULT ): string
    {
        $path = $this->root . '/backups/' . bin2hex( random_bytes( 4 ) ) . '.zip';
        $zip  = new ZipArchive;
        $zip->open( $path, ZipArchive::CREATE );

        foreach ( $files as $name => $contents ) {
            $zip->addFromString( $name, $contents );
            $zip->setCompressionName( $name, $compression );
        }

        $zip->close();

        return $path;
    }

    /**
     * A manager that restores for real but does not run Composer or Artisan.
     *
     * @since 2.19.2
     */
    private function manager(): ApplicationUpdateManager
    {
        return new class extends ApplicationUpdateManager {
            public bool $composerRan = false;

            public ?float $freeSpace = null;

            public function makeBackup(): string
            {
                $this->createBackup();

                return (string) $this->backupPath;
            }

            protected function availableDiskSpace( string $path ): ?float
            {
                return $this->freeSpace ?? parent::availableDiskSpace( $path );
            }

            protected function verifyComposerBinaryAvailable(): void
            {
            }

            protected function runComposerInstall(): void
            {
                $this->composerRan = true;
            }

            protected function clearCaches(): void
            {
            }
        };
    }
}
