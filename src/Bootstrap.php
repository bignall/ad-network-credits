<?php
/**
 * Plugin definition: lifecycle handled by WP Foundation.
 *
 * @package AdNetworkCredits
 */

declare(strict_types=1);

namespace AdNetworkCredits;

use AdNetworkCredits\Vendor\Bignall\WPFoundation\Plugin;

final class Bootstrap {

	public const PREFIX = 'adn_credits';

	/** The oldest Ad Network the add-on works with: the first that shows exchange ads itself. */
	public const NEEDS_AD_NETWORK = '0.26.0';

	public static function plugin( string $file ): Plugin {
		return Plugin::create( $file, self::PREFIX )
			->requires( php: '8.1', wp: '6.4', extensions: array( 'json' ) )
			->requirement( array( self::class, 'adNetworkMissing' ) )
			->settings( Settings::store() )
			->task( new Tasks\SetupTask() )
			// The same tables, cron hooks and names Ad Network 0.21.0 to 0.24.0 used, so a site
			// that used credits then keeps everything.
			->tables( Credits\Ledger::table(), Exchange\Sites::table() )
			->cron( Credits\Earning::HOOK, 'hourly' )
			->deleteDataOnUninstall( static fn (): bool => (bool) Settings::get( 'remove_data' ) )
			->onReady( static fn ( Plugin $plugin ) => App::start( $plugin ) );
	}

	/**
	 * Why the add-on can't run, or null when Ad Network is active and new enough.
	 *
	 * Not translated: this is checked before init, and loading translations that early makes
	 * WordPress print a notice on sites that show debug messages, which stops redirects.
	 *
	 * @internal A WP Foundation requirement.
	 */
	public static function adNetworkMissing(): ?string {
		$version = self::adNetworkVersion();
		if ( null === $version ) {
			return 'Ad Network Credits needs the Ad Network plugin. Install and activate Ad Network first.';
		}
		if ( version_compare( $version, self::NEEDS_AD_NETWORK, '<' ) ) {
			return sprintf( 'Ad Network Credits needs Ad Network %1$s or later (this site has %2$s). Update Ad Network.', self::NEEDS_AD_NETWORK, $version );
		}
		return null;
	}

	/** The active Ad Network's version, or null when it isn't active. */
	public static function adNetworkVersion(): ?string {
		if ( ! defined( 'ADN_FILE' ) || ! function_exists( 'get_file_data' ) ) {
			return null;
		}
		$data = get_file_data( (string) constant( 'ADN_FILE' ), array( 'Version' => 'Version' ) );
		return '' !== (string) $data['Version'] ? (string) $data['Version'] : null;
	}
}
