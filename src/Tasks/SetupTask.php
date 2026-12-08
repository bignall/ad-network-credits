<?php
/**
 * Takes the settings from before the move when the add-on is activated (see Settings::carryOver),
 * and removes leftovers WP Foundation doesn't track on uninstall, when the site owner opted in.
 *
 * @package AdNetworkCredits
 */

declare(strict_types=1);

namespace AdNetworkCredits\Tasks;

use AdNetworkCredits\Credits\Allowance;
use AdNetworkCredits\Exchange\Partner;
use AdNetworkCredits\Settings;
use AdNetworkCredits\Vendor\Bignall\WPFoundation\Plugin;
use AdNetworkCredits\Vendor\Bignall\WPFoundation\Tasks\AbstractTask;

final class SetupTask extends AbstractTask {

	public function activate( Plugin $plugin ): void {
		Settings::carryOver();
	}

	public function uninstall( Plugin $plugin ): void {
		delete_option( Settings::CARRIED );
		delete_option( Settings::CARRYOVER );
		delete_option( Allowance::NEXT );
		delete_option( Partner::OPTION );
		delete_option( 'adn_earn_cursor' );
		wp_unschedule_hook( 'adn_credits_notify' );
		foreach ( array( '_adn_credits', '_adn_owed', '_adn_signup_earned', '_adn_visit_day', '_adn_view_carry', '_adn_sent_low', '_adn_sent_out' ) as $key ) {
			delete_metadata( 'user', 0, $key, '', true );
		}
		delete_metadata( 'comment', 0, '_adn_earned', '', true );
		foreach ( array( '_adn_earned', '_adn_exchange', '_adn_budget_day', '_adn_budget_total', '_adn_owed', '_adn_owed_views', '_adn_owed_clicks', '_adn_spent_day', '_adn_spent_day_key', '_adn_spent_total' ) as $key ) {
			delete_post_meta_by_key( $key );
		}
	}
}
