<?php

declare( strict_types=1 );

namespace ArtisanPackUI\CMSFramework\Modules\Core\Updates\Support;

use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Host Composer Lock
 *
 * The one lock for everything that changes the host's `composer.json`,
 * `composer.lock` and `vendor/`: application updates, rollbacks and plugin
 * package installs (#489).
 *
 * It is a `flock` on a file beside the update state file, not a cache lock:
 * step 8 of an update runs `cache:clear`, which would drop a cache lock
 * mid-run. The operating system releases it when the process holding it dies.
 * It covers processes on the same host.
 *
 * A second `open()` in the same process is a separate holder, so code that
 * already holds the lock must not take it again.
 *
 * @since 2.19.2
 */
class HostComposerLock
{
    /**
     * Create a new lock instance.
     *
     * @since 2.19.2
     *
     * @param  UpdateStateStore  $state  Store whose path the lock file sits beside.
     */
    public function __construct( protected UpdateStateStore $state = new UpdateStateStore )
    {
    }

    /**
     * Absolute path to the lock file.
     *
     * @since 2.19.2
     *
     * @return string Lock file path.
     */
    public function path(): string
    {
        return $this->state->path() . '.lock';
    }

    /**
     * Open the lock file without locking it.
     *
     * Creates the file and its directory when they are missing. A lock file
     * another user created, such as root's from a cron update, may not be
     * writable by the web server's user. `flock` only needs a handle, so it is
     * opened for reading instead.
     *
     * @since 2.19.2
     *
     * @return resource|null File handle, or null when the file cannot be opened.
     */
    public function open()
    {
        $path      = $this->path();
        $directory = dirname( $path );

        if ( ! File::isDirectory( $directory ) ) {
            try {
                File::makeDirectory( $directory, 0700, true );
            } catch ( Throwable ) {
                // The opens below fail and report it.
            }
        }

        $handle = @fopen( $path, 'cb' );

        if ( false === $handle ) {
            $handle = @fopen( $path, 'rb' );
        }

        return false === $handle ? null : $handle;
    }

    /**
     * Lock an open handle, without waiting.
     *
     * @since 2.19.2
     *
     * @param  resource  $handle  Handle returned by open().
     *
     * @return bool False when another holder has the lock.
     */
    public function lock( $handle ): bool
    {
        return flock( $handle, LOCK_EX | LOCK_NB );
    }

    /**
     * Release the lock, if held, and close the handle.
     *
     * @since 2.19.2
     *
     * @param  resource|null  $handle  Handle returned by open().
     */
    public function release( $handle ): void
    {
        if ( ! is_resource( $handle ) ) {
            return;
        }

        flock( $handle, LOCK_UN );
        fclose( $handle );
    }
}
