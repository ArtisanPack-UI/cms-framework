<?php

declare( strict_types=1 );

/**
 * RunsComposer Trait
 *
 * Supplies the environment a Composer subprocess needs, and masks secrets in
 * the output it returns.
 *
 * @since      2.19.2
 */

namespace ArtisanPackUI\CMSFramework\Modules\Core\Managers\Concerns;

/**
 * Trait for the managers that run Composer in a subprocess.
 *
 * Composer refuses to run most commands when neither `HOME` nor
 * `COMPOSER_HOME` is set. Supervisor sets neither for the processes it starts,
 * so a queue worker it runs could not finish an update, roll one back or
 * install a plugin's packages (#476). Shared by the self-updater and the
 * plugin package installer.
 *
 * @since 2.19.2
 */
trait RunsComposer
{
    /**
     * Environment variables that give a Composer subprocess a home directory.
     *
     * A home directory this process already has is passed on explicitly,
     * because Symfony Process drops a variable set only with `putenv()`.
     * Otherwise `COMPOSER_HOME` falls back to `cms.updates.composer_home`,
     * then to `storage/composer`, which Composer creates when it first writes
     * to it. The subprocess inherits the rest of the environment.
     *
     * @since 2.19.2
     *
     * @return array<string, string> Variables to set, keyed by name.
     */
    protected function composerEnvironment(): array
    {
        // On Windows Composer reads `APPDATA` rather than `HOME`.
        $homeVariable = 'Windows' === PHP_OS_FAMILY ? 'APPDATA' : 'HOME';

        foreach ( [ 'COMPOSER_HOME', $homeVariable ] as $name ) {
            $value = $this->environmentValue( $name );

            if ( null !== $value ) {
                return [ $name => $value ];
            }
        }

        $configured = config( 'cms.updates.composer_home' );

        return [
            'COMPOSER_HOME' => is_string( $configured ) && '' !== trim( $configured )
                ? $configured
                : storage_path( 'composer' ),
        ];
    }

    /**
     * Mask secrets in Composer's output before it reaches an exception, a log
     * or the update record.
     *
     * Covers credentials in URLs (`https://user:token@host/…` or
     * `https://token@host/…`), common secret-bearing keys, quoted or
     * not, and the text Composer quotes from a JSON file it cannot parse,
     * which for `auth.json` can be a token.
     *
     * @since 2.10.0
     * @since 2.19.2 Moved from the plugin package installer; masks JSON
     *               excerpts, quoted keys, `Authorization` schemes and
     *               token-only URLs.
     *
     * @param  string  $output  Raw process output.
     *
     * @return string The output with secrets masked.
     */
    protected function redactProcessOutput( string $output ): string
    {
        $output = (string) preg_replace( '#(://)[^/@\s]+@#', '$1***@', $output );

        // The key may be quoted, as in JSON. The value may be quoted, or an
        // `Authorization` scheme followed by the credential.
        $output = (string) preg_replace(
            '#(?i)((?:token|password|passwd|secret|api[_-]?key|authorization)["\']?\s*[=:]\s*)(?:"(?:[^"\\\\]|\\\\.)*"|\'[^\']*\'|(?:(?:bearer|basic|digest|token)\s+)?\S+)#',
            '$1***',
            $output,
        );

        return (string) preg_replace( '#((?:Parse|Lexical) error on line \d+[^\r\n]*\R)[^\r\n]*#', '$1  ***', $output );
    }

    /**
     * This process's value for an environment variable, or null when it is
     * unset or empty, which Composer treats the same way.
     *
     * Checks `$_ENV` ahead of `getenv()`, as Symfony Process does when it
     * builds a child's environment. A value from the host's `.env` file is
     * only in `$_ENV`.
     *
     * @since 2.19.2
     *
     * @param  string  $name  Variable name.
     */
    private function environmentValue( string $name ): ?string
    {
        // The operator's own environment, handed to a subprocess unchanged.
        // phpcs:ignore ArtisanPackUI.Security.ValidatedSanitizedInput.SuperglobalNotSanitized
        $value = $_ENV[ $name ] ?? getenv( $name );

        return is_string( $value ) && '' !== $value ? $value : null;
    }
}
