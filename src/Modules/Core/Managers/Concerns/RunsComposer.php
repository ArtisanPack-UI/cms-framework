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
     * Extra environment variables for a Composer subprocess.
     *
     * The subprocess inherits this process's environment, so nothing is added
     * when Composer can already find a home directory there. Otherwise
     * `COMPOSER_HOME` falls back to `cms.updates.composer_home`, then to
     * `storage/composer`, which Composer creates when it first writes to it.
     *
     * @since 2.19.2
     *
     * @return array<string, string> Variables to add, keyed by name.
     */
    protected function composerEnvironment(): array
    {
        // On Windows Composer reads `APPDATA` rather than `HOME`.
        $homeVariable = 'Windows' === PHP_OS_FAMILY ? 'APPDATA' : 'HOME';

        if ( $this->subprocessInherits( 'COMPOSER_HOME' ) || $this->subprocessInherits( $homeVariable ) ) {
            return [];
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
     * Covers credentials in URLs (`https://user:token@host/…`), common
     * secret-bearing keys, and the text Composer quotes from a JSON file it
     * cannot parse, which for `auth.json` can be a token.
     *
     * @since 2.10.0
     * @since 2.19.2 Moved from the plugin package installer; masks JSON excerpts.
     *
     * @param  string  $output  Raw process output.
     *
     * @return string The output with secrets masked.
     */
    protected function redactProcessOutput( string $output ): string
    {
        $output = (string) preg_replace( '#(://)[^/@\s:]+:[^/@\s]+@#', '$1***@', $output );
        $output = (string) preg_replace( '#(?i)(token|password|passwd|secret|api[_-]?key|authorization)([=:]\s*)\S+#', '$1$2***', $output );

        return (string) preg_replace( '#((?:Parse|Lexical) error on line \d+[^\r\n]*\R)[^\r\n]*#', '$1  ***', $output );
    }

    /**
     * Whether a subprocess inherits a non-empty value for a variable.
     *
     * Checks `$_ENV` ahead of `getenv()`, as Symfony Process does when it
     * builds a child's environment. A value from the host's `.env` file is
     * only in `$_ENV`. Composer treats an empty value as unset.
     *
     * @since 2.19.2
     *
     * @param  string  $name  Variable name.
     */
    private function subprocessInherits( string $name ): bool
    {
        // Only tested for a value, never output or passed on.
        // phpcs:ignore ArtisanPackUI.Security.ValidatedSanitizedInput.SuperglobalNotSanitized
        $value = $_ENV[ $name ] ?? getenv( $name );

        return is_string( $value ) && '' !== $value;
    }
}
