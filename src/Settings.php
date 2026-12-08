<?php
/**
 * The add-on's settings, stored in one option through WP Foundation's Settings.
 *
 * Until Ad Network 0.25.0 these were part of Ad Network's own settings (`adn_settings`), with the
 * same keys. carryOver() takes them from there the first time the add-on runs.
 *
 * @package AdNetworkCredits
 */

declare(strict_types=1);

namespace AdNetworkCredits;

use AdNetworkCredits\Vendor\Bignall\WPFoundation\Settings\Settings as Store;

final class Settings {

	public const OPTION = 'adn_credits_settings';
	public const GROUP  = 'adn-credits-settings';

	/** Option: the settings from before the move have been taken. */
	public const CARRIED = 'adn_credits_carried';

	/** Ad Network's option with the settings it put aside in 0.25.0. */
	public const CARRYOVER = 'adn_credits_carryover';

	private static ?Store $store = null;

	/** The settings object, shared with WP Foundation (which adds, registers and removes it). */
	public static function store(): Store {
		if ( null === self::$store ) {
			self::$store = new Store( self::OPTION, self::defaults(), array( self::class, 'sanitize' ), self::GROUP );
		}
		return self::$store;
	}

	/** @return array<string, mixed> */
	public static function defaults(): array {
		return array(
			'credit_name'      => '',
			'credit_name_one'  => '',
			'earn_signup'      => 0,
			'earn_visit'       => 0,
			'earn_comment'     => 0,
			'earn_post'        => 0,
			'earn_daily_limit' => 0,
			'earn_views'       => 0,
			'earn_click'       => 0,
			'allowance_amount' => 0,
			'allowance_every'  => 'month',
			'allowance_days'   => 30,
			'price_views'      => 0,
			'price_click'      => 0,
			'low_balance'      => 0,
			'exchange_on'      => 0,
			'exchange_share'   => 70,
			'exchange_mix'     => 0,
			'exchange_hub'     => '',
			'exchange_key'     => '', // Sent to the exchange when saved; never kept here.
			'exchange_leave'   => 0,
			'remove_data'      => 0,
		);
	}

	public static function get( string $key ): mixed {
		return self::store()->get( $key );
	}

	public static function flush(): void {
		self::store()->flush();
	}

	/**
	 * Take the settings from before the move, once: from what Ad Network 0.25.0 put aside, or
	 * straight from its settings if it hasn't been upgraded yet.
	 */
	public static function carryOver(): void {
		if ( get_option( self::CARRIED ) ) {
			return;
		}
		$found = get_option( self::CARRYOVER );
		if ( ! is_array( $found ) || ! $found ) {
			$old   = get_option( 'adn_settings' );
			$found = is_array( $old ) ? $old : array();
		}
		$found = self::pick( $found );
		if ( $found ) {
			$mine = get_option( self::OPTION );
			update_option( self::OPTION, array_merge( self::defaults(), is_array( $mine ) ? $mine : array(), $found ) );
			self::flush();
		}
		update_option( self::CARRIED, 1 );
	}

	/**
	 * The add-on's keys in a settings array (never the key, which isn't kept).
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @return array<string, mixed>
	 */
	public static function pick( array $settings ): array {
		return array_diff_key( array_intersect_key( $settings, self::defaults() ), array_flip( array( 'exchange_key', 'exchange_leave', 'remove_data' ) ) );
	}

	/**
	 * Clean the submitted settings form.
	 *
	 * @param array<string, mixed> $input   Submitted settings.
	 * @param Store                $current Current settings.
	 * @return array<string, mixed>
	 */
	public static function sanitize( array $input, Store $current ): array {
		$out = self::defaults();

		$out['credit_name']     = Credits\Credits::cleanName( $input['credit_name'] ?? '' );
		$out['credit_name_one'] = Credits\Credits::cleanName( $input['credit_name_one'] ?? '' );
		foreach ( array( 'earn_signup', 'earn_visit', 'earn_comment', 'earn_post', 'earn_daily_limit', 'earn_views', 'earn_click', 'allowance_amount', 'price_views', 'price_click', 'low_balance' ) as $key ) {
			$out[ $key ] = max( 0, min( 1000000, (int) ( $input[ $key ] ?? 0 ) ) );
		}
		$every                  = sanitize_key( (string) ( $input['allowance_every'] ?? '' ) );
		$out['allowance_every'] = in_array( $every, Credits\Allowance::PERIODS, true ) ? $every : 'month';
		$out['allowance_days']  = max( 1, min( 3650, (int) ( $input['allowance_days'] ?? 30 ) ) );
		$out['remove_data']     = empty( $input['remove_data'] ) ? 0 : 1;

		// The exchange: running one here, and this site's part in another's.
		$out['exchange_on']    = empty( $input['exchange_on'] ) ? 0 : 1;
		$out['exchange_share'] = max( 0, min( 100, (int) ( $input['exchange_share'] ?? 70 ) ) );
		$out['exchange_mix']   = max( 0, min( 100, (int) ( $input['exchange_mix'] ?? $current->get( 'exchange_mix' ) ) ) );
		$out['exchange_hub']   = esc_url_raw( trim( (string) ( $input['exchange_hub'] ?? $current->get( 'exchange_hub' ) ) ) );
		if ( ! empty( $input['exchange_leave'] ) ) {
			Exchange\Partner::leave();
		}
		$key = trim( (string) ( $input['exchange_key'] ?? '' ) );
		if ( '' !== $key ) {
			$joined = Exchange\Partner::join( $out['exchange_hub'], $key );
			if ( is_wp_error( $joined ) ) {
				add_settings_error( self::OPTION, 'adn_exchange', $joined->get_error_message() );
			} else {
				/* translators: 1: this site's name in the exchange, 2: the exchange site's name */
				add_settings_error( self::OPTION, 'adn_exchange', sprintf( __( 'Joined the exchange on %2$s as %1$s.', 'ad-network-credits' ), $joined['name'], $joined['hub'] ), 'success' );
			}
		}
		return $out;
	}
}
