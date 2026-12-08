<?php
/**
 * Wires the add-on's runtime services once WP Foundation says it's ready and Ad Network is running.
 *
 * @package AdNetworkCredits
 */

declare(strict_types=1);

namespace AdNetworkCredits;

use AdNetworkCredits\Vendor\Bignall\WPFoundation\Plugin;

final class App {

	private static ?self $instance = null;

	private function __construct( public readonly Plugin $plugin ) {}

	/**
	 * Start once Ad Network is ready: it loads first (both start on `plugins_loaded`), but if it
	 * hasn't yet, wait for it.
	 *
	 * @param Plugin $plugin The add-on.
	 */
	public static function start( Plugin $plugin ): void {
		if ( class_exists( '\\AdNetwork\\App' ) && \AdNetwork\App::ready() ) {
			self::boot( $plugin );
		} else {
			add_action( 'adn_ready', static fn () => self::boot( $plugin ) );
		}
	}

	public static function boot( Plugin $plugin ): void {
		if ( null !== self::$instance ) {
			return;
		}
		self::$instance = new self( $plugin );

		load_plugin_textdomain( 'ad-network-credits', false, dirname( $plugin->basename() ) . '/languages' );
		Settings::carryOver();

		Credits\Credits::init();
		Credits\Earning::init();
		Credits\Allowance::init();
		Credits\Spending::init();
		Exchange\Hub::init();
		Hooks::init();

		if ( is_admin() ) {
			Admin\CreditsPage::init();
			Admin\SettingsPage::init( $plugin );
		}
	}

	public static function ready(): bool {
		return null !== self::$instance;
	}

	public static function instance(): self {
		if ( null === self::$instance ) {
			throw new \LogicException( 'Ad Network Credits is not ready yet.' );
		}
		return self::$instance;
	}

	public static function url( string $path = '' ): string {
		return plugins_url( $path, ADN_CREDITS_FILE );
	}

	public static function version(): string {
		return self::instance()->plugin->currentVersion();
	}
}
