<?php
/**
 * Ads → Credits settings: what credits are called, earning, spending, the allowance, and the
 * exchange. Its own page and option (adn_credits_settings), on WP Foundation's tabbed settings page.
 *
 * @package AdNetworkCredits
 */

declare(strict_types=1);

namespace AdNetworkCredits\Admin;

use AdNetwork\Ads;
use AdNetwork\Features;
use AdNetworkCredits\Credits\Allowance;
use AdNetworkCredits\Credits\Credits;
use AdNetworkCredits\Exchange\Partner;
use AdNetworkCredits\Exchange\Sites;
use AdNetworkCredits\Settings;
use AdNetworkCredits\Vendor\Bignall\WPFoundation\Plugin;
use AdNetworkCredits\Vendor\Bignall\WPFoundation\Settings\Fields;
use AdNetworkCredits\Vendor\Bignall\WPFoundation\Settings\SettingsPage as Page;

final class SettingsPage {

	public const SLUG = 'adn-credits-settings';

	public static function init( Plugin $plugin ): void {
		// Built on init, not while plugins load, so its labels can be translated.
		add_action( 'init', static fn () => $plugin->settingsPage( self::page() ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		add_filter( 'plugin_action_links_' . $plugin->basename(), array( self::class, 'pluginLinks' ) );
	}

	public static function url( string $tab = '' ): string {
		$url = admin_url( 'edit.php?post_type=' . Ads::POST_TYPE . '&page=' . self::SLUG );
		return '' !== $tab ? $url . '#' . rawurlencode( $tab ) : $url;
	}

	public static function page(): Page {
		/* translators: %s: what credits are called, e.g. "Credits" */
		$title = sprintf( __( '%s Settings', 'ad-network-credits' ), Credits::title() );
		return ( new Page( Settings::store(), self::SLUG, $title ) )
			->parent( 'edit.php?post_type=' . Ads::POST_TYPE, $title )
			->tab( 'adn-credits', Credits::title(), array( self::class, 'creditsTab' ) )
			->tab( 'adn-exchange', __( 'Exchange', 'ad-network-credits' ), array( self::class, 'exchangeTab' ) );
	}

	public static function assets( string $hook ): void {
		if ( str_ends_with( $hook, '_page_' . self::SLUG ) ) {
			wp_enqueue_style( 'adn-admin', \AdNetwork\App::url( 'assets/admin.css' ), array(), \AdNetwork\App::version() );
			wp_enqueue_style( 'adn-credits', \AdNetworkCredits\App::url( 'assets/credits.css' ), array( 'adn-admin' ), \AdNetworkCredits\App::version() );
		}
	}

	/**
	 * @param array<string, string> $links Action links.
	 * @return array<string, string>
	 */
	public static function pluginLinks( array $links ): array {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'ad-network-credits' ) . '</a>' );
		return $links;
	}

	/** Credits: what they're called, how members earn them, and the allowance. */
	public static function creditsTab( Fields $f ): void {
		$name = Credits::name();
		$f->heading( __( 'Name', 'ad-network-credits' ) );
		$f->text(
			'credit_name',
			__( 'Credits are called', 'ad-network-credits' ),
			__( 'What members collect and spend, e.g. "points" or "coins". Leave empty for "credits".', 'ad-network-credits' ),
			placeholder: __( 'credits', 'ad-network-credits' )
		);
		$f->text(
			'credit_name_one',
			__( 'One of them is a', 'ad-network-credits' ),
			__( 'The same word for just one, e.g. "point". Leave empty for "credit".', 'ad-network-credits' ),
			placeholder: __( 'credit', 'ad-network-credits' )
		);

		$f->heading(
			__( 'Earning from activity', 'ad-network-credits' ),
			/* translators: %s: what credits are called, e.g. "credits" */
			sprintf( __( 'Members earn %s for these. 0 turns one off. Editors and administrators don\'t earn.', 'ad-network-credits' ), $name )
		);
		$f->number( 'earn_signup', __( 'Becoming a member', 'ad-network-credits' ), __( 'Once, when someone gets the Advertiser role or a role ticked under Members.', 'ad-network-credits' ), 0, 1000000, 1, '', $name );
		$f->number( 'earn_visit', __( 'Daily visit', 'ad-network-credits' ), __( 'The first time a member is on the site (or in wp-admin) each day.', 'ad-network-credits' ), 0, 1000000, 1, '', $name );
		$f->number( 'earn_comment', __( 'Approved comment', 'ad-network-credits' ), __( 'Includes Pulse Question answers. Taken back if the comment is unapproved, marked spam or trashed.', 'ad-network-credits' ), 0, 1000000, 1, '', $name );
		$f->number( 'earn_post', __( 'Published post', 'ad-network-credits' ), __( 'The first time a member\'s post is published. Taken back if it\'s trashed.', 'ad-network-credits' ), 0, 1000000, 1, '', $name );
		$f->number(
			'earn_daily_limit',
			__( 'Daily limit', 'ad-network-credits' ),
			/* translators: %s: what credits are called */
			sprintf( __( 'The most %s one member can earn from visits, comments and posts in a day. 0 for no limit.', 'ad-network-credits' ), $name ),
			0,
			1000000,
			1,
			'',
			$name
		);

		$tracking = Features::on( Features::TRACKING );
		$f->heading(
			__( 'Earning from ads on their posts', 'ad-network-credits' ),
			$tracking
				? __( 'When ads are seen or clicked on a post a member wrote. Counted every hour. Views by the post\'s author, and of their own ads, don\'t count.', 'ad-network-credits' )
				: __( 'Needs tracking, which is off on this site: views and clicks aren\'t counted, so nothing is earned from these until tracking is turned on.', 'ad-network-credits' )
		);
		$f->number( 'earn_views', __( 'Per 1,000 views', 'ad-network-credits' ), '', 0, 1000000, 1, '', $name );
		$f->number( 'earn_click', __( 'Per click', 'ad-network-credits' ), '', 0, 1000000, 1, '', $name );

		$f->heading(
			__( 'Spending', 'ad-network-credits' ),
			$tracking
				/* translators: %s: what credits are called */
				? sprintf( __( 'What members pay in %s for views and clicks of their ads. Ads by editors and administrators are free. With both at 0, members\' ads are free too.', 'ad-network-credits' ), $name )
				: __( 'Needs tracking, which is off on this site. While it\'s off and a price is set, members\' ads wait ("Waiting for tracking"), so nothing is shown unpaid.', 'ad-network-credits' )
		);
		$f->number( 'price_views', __( 'Per 1,000 views', 'ad-network-credits' ), '', 0, 1000000, 1, '', $name );
		$f->number( 'price_click', __( 'Per click', 'ad-network-credits' ), '', 0, 1000000, 1, '', $name );
		$f->number(
			'low_balance',
			__( 'Warn when below', 'ad-network-credits' ),
			/* translators: %s: what credits are called */
			sprintf( __( 'Email a member once when their balance falls below this, and again when their ads pause because they\'re out of %s. 0 for only the second email.', 'ad-network-credits' ), $name ),
			0,
			1000000,
			1,
			'',
			$name
		);

		$f->heading(
			__( 'Allowance', 'ad-network-credits' ),
			/* translators: %s: what credits are called */
			sprintf( __( 'Every member gets %s regularly. 0 for no allowance.', 'ad-network-credits' ), $name )
		);
		$f->number( 'allowance_amount', __( 'Amount', 'ad-network-credits' ), '', 0, 1000000, 1, '', $name );
		$f->select(
			'allowance_every',
			__( 'Every', 'ad-network-credits' ),
			array(
				'day'   => __( 'Day (at midnight)', 'ad-network-credits' ),
				'week'  => __( 'Week (on the first day of the week)', 'ad-network-credits' ),
				'month' => __( 'Month (on the 1st)', 'ad-network-credits' ),
				'year'  => __( 'Year (on 1 January)', 'ad-network-credits' ),
				'days'  => __( 'Number of days…', 'ad-network-credits' ),
			)
		);
		$f->number( 'allowance_days', __( 'Number of days', 'ad-network-credits' ), __( 'Used when Every is "Number of days".', 'ad-network-credits' ), 1, 3650, 1, '', __( 'days', 'ad-network-credits' ) );
		$next = Allowance::nextAt();
		if ( null !== $next ) {
			$f->html(
				__( 'Next payment', 'ad-network-credits' ),
				static function () use ( $next ): void {
					echo '<p>' . esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $next ) ) . '</p>';
					echo '<p class="description">' . esc_html__( 'Changing the amount or how often starts again from the next period.', 'ad-network-credits' ) . '</p>';
				}
			);
		}
		$f->checkbox(
			'remove_data',
			__( 'Uninstall', 'ad-network-credits' ),
			__( 'Delete balances, history, partner sites and these settings when this add-on is deleted', 'ad-network-credits' ),
			__( 'Ad Network\'s own ads and settings aren\'t touched. Leave it off to keep everything for later.', 'ad-network-credits' )
		);
	}

	/** Exchange: run one on this site, or show ads from another site's. */
	public static function exchangeTab( Fields $f ): void {
		$name = Credits::name();

		$f->heading(
			__( 'Run an exchange on this site', 'ad-network-credits' ),
			__( 'Members add their own websites under Ads → Credits. Those sites show members\' ads that are marked "Also show on partner sites", and earn a share of what the advertisers pay.', 'ad-network-credits' )
		);
		$f->checkbox( 'exchange_on', __( 'Exchange', 'ad-network-credits' ), __( 'Run an exchange on this site', 'ad-network-credits' ) );
		if ( ! Features::on( Features::TRACKING ) ) {
			$f->html(
				'',
				static function (): void {
					echo '<p class="description adn-warning">' . esc_html__( 'Needs tracking, which is off on this site: this site counts every view and click on partner sites, so no exchange ads are served until tracking is on.', 'ad-network-credits' ) . '</p>';
				}
			);
		}
		$f->number(
			'exchange_share',
			__( 'Partners earn', 'ad-network-credits' ),
			/* translators: %s: what credits are called */
			sprintf( __( 'The share of what an advertiser pays that goes to the site that showed the ad, in %s. The rest isn\'t paid to anyone.', 'ad-network-credits' ), $name ),
			0,
			100,
			1,
			'',
			'%'
		);
		$sites = Sites::of();
		if ( $sites ) {
			$f->html(
				__( 'Partner sites', 'ad-network-credits' ),
				static function () use ( $sites ): void {
					echo '<ul class="adn-exchange-sites">';
					foreach ( $sites as $site ) {
						$owner = get_userdata( (int) $site->user_id );
						printf(
							'<li><strong>%1$s</strong> (%2$s), %3$s: %4$s</li>',
							esc_html( (string) $site->name ),
							esc_html( (string) $site->host ),
							esc_html( $owner ? $owner->display_name : '#' . (int) $site->user_id ),
							esc_html( $site->joined_at ? __( 'joined', 'ad-network-credits' ) : __( 'not joined yet', 'ad-network-credits' ) )
						);
					}
					echo '</ul>';
				}
			);
		}

		$f->heading(
			__( 'Show ads from another site\'s exchange', 'ad-network-credits' ),
			__( 'If you\'re a member of a site that runs an exchange, add this site under Ads → Credits there to get a key, then enter it here. What this site earns goes to your balance on that site.', 'ad-network-credits' )
		);
		$joined = Partner::joined();
		if ( $joined ) {
			$f->html(
				__( 'Joined', 'ad-network-credits' ),
				static function () use ( $joined ): void {
					echo '<p>' . wp_kses(
						sprintf(
							/* translators: 1: link to the exchange site, 2: this site's name there */
							__( 'This site is in the exchange on %1$s as <strong>%2$s</strong>.', 'ad-network-credits' ),
							'<a href="' . esc_url( (string) $joined['hubUrl'] ) . '">' . esc_html( '' !== (string) $joined['hub'] ? (string) $joined['hub'] : (string) $joined['hubUrl'] ) . '</a>',
							esc_html( (string) $joined['name'] )
						),
						array(
							'a'      => array( 'href' => true ),
							'strong' => array(),
						)
					) . '</p>';
				}
			);
			$f->number(
				'exchange_mix',
				__( 'Exchange ads in', 'ad-network-credits' ),
				__( 'Exchange ads always fill spots this site has no ad for. Set a share to also give them that share of the other spots. 0 for only empty spots.', 'ad-network-credits' ),
				0,
				100,
				1,
				'',
				__( '% of spots', 'ad-network-credits' )
			);
			$f->checkbox( 'exchange_leave', __( 'Leave', 'ad-network-credits' ), __( 'Leave the exchange when I save', 'ad-network-credits' ) );
		} else {
			$f->text( 'exchange_hub', __( 'Exchange site', 'ad-network-credits' ), __( 'The address of the site that runs the exchange.', 'ad-network-credits' ), 'https://', 'regular-text', 'url' );
			$f->text( 'exchange_key', __( 'Key', 'ad-network-credits' ), __( 'From Ads → Credits → Your sites on the exchange site. Saving joins.', 'ad-network-credits' ), 'adnx_…', 'regular-text', 'text', true );
		}
	}
}
