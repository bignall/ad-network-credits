<?php
/**
 * The exchange: partners' share, and matching a site to its pages.
 *
 * @package AdNetworkCredits
 */

declare(strict_types=1);

namespace AdNetworkCredits\Tests\Unit;

use AdNetworkCredits\Exchange\Hub;
use AdNetworkCredits\Exchange\Sites;
use AdNetworkCredits\Exchange\SitesTable;
use Brain\Monkey\Functions;

final class ExchangeTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
	}

	public function test_partner_share(): void {
		$this->assertSame( 3500, Hub::shareOf( 5000, 70 ), '70% of 5 credits.' );
		$this->assertSame( 3, Hub::shareOf( 5, 70 ), 'Thousandths round down: never more than the price.' );
		$this->assertSame( 0, Hub::shareOf( 5000, 0 ) );
		$this->assertSame( 5000, Hub::shareOf( 5000, 150 ), 'At most all of it.' );
	}

	public function test_hosts(): void {
		$this->assertSame( 'example.com', Sites::hostOf( 'https://www.Example.com/blog/' ) );
		$this->assertSame( 'shop.example.com', Sites::hostOf( 'http://shop.example.com' ) );
		$this->assertSame( '', Sites::hostOf( 'not a url' ) );
	}

	public function test_only_the_partners_own_pages_are_answered(): void {
		$this->assertTrue( Hub::originMatches( 'https://www.example.com', 'example.com' ) );
		$this->assertTrue( Hub::originMatches( 'http://example.com', 'example.com' ) );
		$this->assertFalse( Hub::originMatches( 'https://example.com.evil.test', 'example.com' ) );
		$this->assertFalse( Hub::originMatches( 'https://other.test', 'example.com' ) );
		$this->assertFalse( Hub::originMatches( '', 'example.com' ), 'No Origin, no ads.' );
		$this->assertFalse( Hub::originMatches( 'https://example.com', '' ) );
	}

	public function test_placements_name_the_partner_site(): void {
		$this->assertSame( 3, Hub::siteOfPlacement( 'x:3' ) );
		$this->assertSame( 0, Hub::siteOfPlacement( 'header' ), 'This site\'s own pages.' );
		$this->assertSame( 0, Hub::siteOfPlacement( '' ) );
		$this->assertSame( 0, Hub::isOwnSite( 5, 0 ) ? 1 : 0, 'No serve, not a partner site.' );
	}

	public function test_a_members_own_ads_go_on_their_own_site_whatever_they_can_pay(): void {
		$ad = static fn ( int $id ): array => array(
			'id'        => $id,
			'weight'    => 3,
			'creatives' => array( array( 'id' => 'a', 'size' => 'leaderboard' ) ),
		);
		$authors = array( 1 => 7, 2 => 8 );
		Functions\when( 'get_post_meta' )->justReturn( 1 );
		Functions\when( 'get_post_field' )->alias( static fn ( $field, $id ) => $authors[ $id ] ?? 0 );
		// Both authors are members (Spending keeps who is one for the request).
		$members = new \ReflectionProperty( \AdNetworkCredits\Credits\Spending::class, 'members' );
		$members->setValue( null, array( 7 => true, 8 => true ) );
		Functions\when( 'get_user_meta' )->justReturn( 0 );
		Functions\when( 'wp_date' )->justReturn( '2026-12-08' );
		Functions\when( 'wp_timezone' )->justReturn( new \DateTimeZone( 'UTC' ) );
		Functions\when( 'get_current_blog_id' )->justReturn( 1 );
		// Prices set and tracking off: every paid ad waits, except on its owner's own site.
		Functions\when( 'get_option' )->alias( static fn ( $name, $default = false ) => 'adn_credits_settings' === $name ? array( 'price_views' => 5 ) : $default );
		\AdNetworkCredits\Settings::flush();
		$picked = array_column( Hub::candidates( array( $ad( 1 ), $ad( 2 ) ), 7, 'desktop' ), 'id' );
		$this->assertSame( array( 1 ), $picked );
	}

	public function test_table_shape(): void {
		$columns = ( new SitesTable() )->columns();
		$this->assertStringContainsString( 'PRIMARY KEY  (id)', $columns );
		$this->assertStringContainsString( 'key_hash char(64)', $columns );
	}
}
