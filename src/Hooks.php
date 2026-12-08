<?php
/**
 * Where the add-on plugs into Ad Network (its hooks since 0.25.0):
 *
 * - `adn_servable_ads`: members' ads that can't pay now (out of credits, budget spent) wait.
 * - `adn_feed_ad_ids`: members' ads stay out of the sharing feed. They pay to run here, and
 *   showing them on other sites is the exchange's job.
 * - `adn_event_recorded`: views and clicks charge advertisers and pay partner sites (Spending
 *   and Exchange\Hub hook it themselves).
 *
 * @package AdNetworkCredits
 */

declare(strict_types=1);

namespace AdNetworkCredits;

use AdNetworkCredits\Credits\Spending;

final class Hooks {

	public static function init(): void {
		add_filter( 'adn_servable_ads', array( Spending::class, 'affordable' ) );
		add_filter( 'adn_feed_ad_ids', array( self::class, 'feed' ) );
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
}
