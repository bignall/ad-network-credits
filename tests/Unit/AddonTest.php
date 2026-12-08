<?php
/**
 * The add-on's own parts: taking the settings from before the move, and how it plugs into Ad Network.
 *
 * @package AdNetworkCredits
 */

declare(strict_types=1);

namespace AdNetworkCredits\Tests\Unit;

use AdNetworkCredits\Bootstrap;
use AdNetworkCredits\Hooks;
use AdNetworkCredits\Settings;
use Brain\Monkey\Functions;

final class AddonTest extends TestCase {

	/** @var array<string, mixed> */
	private array $options = array();

	protected function setUp(): void {
		parent::setUp();
		$this->options = array();
		Functions\when( 'get_current_blog_id' )->justReturn( 1 );
		Functions\when( 'get_option' )->alias( fn ( $name, $default = false ) => $this->options[ $name ] ?? $default );
		Functions\when( 'update_option' )->alias(
			function ( $name, $value ) {
				$this->options[ $name ] = $value;
				return true;
			}
		);
	}

	public function test_settings_come_from_what_ad_network_put_aside(): void {
		$this->options['adn_credits_carryover'] = array( 'price_views' => 5, 'exchange_on' => 1 );
		$this->options['adn_settings']          = array( 'price_views' => 9 );
		Settings::carryOver();
		$this->assertSame( 5, $this->options[ Settings::OPTION ]['price_views'] );
		$this->assertSame( 1, $this->options[ Settings::OPTION ]['exchange_on'] );
		$this->assertSame( 70, $this->options[ Settings::OPTION ]['exchange_share'], 'Defaults fill the rest.' );
		$this->assertSame( 1, $this->options[ Settings::CARRIED ] );
	}

	public function test_settings_come_from_ad_network_before_it_is_upgraded(): void {
		$this->options['adn_settings'] = array( 'label' => 'Ad', 'price_click' => 2, 'exchange_key' => 'secret' );
		Settings::carryOver();
		$this->assertSame( 2, $this->options[ Settings::OPTION ]['price_click'] );
		$this->assertArrayNotHasKey( 'label', $this->options[ Settings::OPTION ], 'Only the add-on\'s settings.' );
		$this->assertSame( '', $this->options[ Settings::OPTION ]['exchange_key'], 'Never a key.' );
	}

	public function test_settings_are_taken_only_once(): void {
		$this->options[ Settings::CARRIED ] = 1;
		$this->options['adn_settings']      = array( 'price_click' => 2 );
		Settings::carryOver();
		$this->assertArrayNotHasKey( Settings::OPTION, $this->options );
	}

	public function test_a_fresh_site_has_nothing_to_take(): void {
		Settings::carryOver();
		$this->assertArrayNotHasKey( Settings::OPTION, $this->options );
		$this->assertSame( 1, $this->options[ Settings::CARRIED ] );
	}

	public function test_the_exchange_becomes_the_loaders_remote_server(): void {
		$this->assertNull( Hooks::remote( null ) );
		$this->assertSame(
			array(
				'url'    => 'https://hub.example/wp-json/adn/v1/exchange/serve',
				'params' => array( 'site' => 3 ),
				'mix'    => 25,
			),
			Hooks::remote( array( 'endpoint' => 'https://hub.example/wp-json/adn/v1/', 'site' => 3, 'mix' => 25 ) )
		);
	}

	public function test_ad_network_is_needed(): void {
		Functions\when( 'get_file_data' )->justReturn( array( 'Version' => '0.24.0' ) );
		if ( ! defined( 'ADN_FILE' ) ) {
			$this->assertStringContainsString( 'needs the Ad Network plugin', (string) Bootstrap::adNetworkMissing() );
			define( 'ADN_FILE', '/tmp/ad-network.php' );
		}
		$this->assertStringContainsString( 'Ad Network 0.25.0 or later', (string) Bootstrap::adNetworkMissing() );
		Functions\when( 'get_file_data' )->justReturn( array( 'Version' => '0.25.0' ) );
		$this->assertNull( Bootstrap::adNetworkMissing() );
	}
}
