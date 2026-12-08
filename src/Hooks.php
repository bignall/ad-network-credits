<?php
/**
 * Where the add-on plugs into Ad Network (its hooks since 0.25.0):
 *
 * - `adn_servable_ads`: members' ads that can't pay now (out of credits, budget spent) wait.
 * - `adn_feed_ad_ids`: members' ads stay out of the sharing feed. They pay to run here, and
 *   showing them on other sites is the exchange's job.
 * - `adn_frontend_config`: on a partner site, the exchange is the loader's remote ad server.
 * - `adn_event_recorded`: views and clicks charge advertisers and pay partner sites (Spending
 *   and Exchange\Hub hook it themselves).
 *
 * @package AdNetworkCredits
 */

declare(strict_types=1);

namespace AdNetworkCredits;

use AdNetworkCredits\Credits\Spending;
use AdNetworkCredits\Exchange\Partner;

final class Hooks {

	public static function init(): void {
		add_filter( 'adn_servable_ads', array( Spending::class, 'affordable' ) );
		add_filter( 'adn_feed_ad_ids', array( self::class, 'feed' ) );
		add_filter( 'adn_frontend_config', array( self::class, 'frontend' ) );
	}

	/**
	 * Leave members' ads out of the sharing feed.
	 *
	 * @param mixed $ids Ad IDs.
	 * @return list<int>
	 */
	public static function feed( $ids ): array {
		return array_values( array_filter( array_map( 'intval', (array) $ids ), static fn ( int $id ): bool => ! Spending::byMember( $id ) ) );
	}

	/**
	 * The exchange this site joined, as the loader's remote ad server.
	 *
	 * @param mixed $config Loader settings.
	 * @return array<string, mixed>
	 */
	public static function frontend( $config ): array {
		$config = (array) $config;
		$remote = self::remote( Partner::config() );
		if ( $remote ) {
			$config['remote'] = $remote;
		}
		return $config;
	}

	/**
	 * The loader's remote settings for an exchange.
	 *
	 * @param array{endpoint: string, site: int, mix: int}|null $exchange Partner::config().
	 * @return array{url: string, params: array{site: int}, mix: int}|null
	 */
	public static function remote( ?array $exchange ): ?array {
		if ( ! $exchange || '' === $exchange['endpoint'] ) {
			return null;
		}
		return array(
			'url'    => untrailingslashit( $exchange['endpoint'] ) . '/exchange/serve',
			'params' => array( 'site' => (int) $exchange['site'] ),
			'mix'    => (int) $exchange['mix'],
		);
	}
}
