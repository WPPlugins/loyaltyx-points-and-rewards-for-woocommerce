<?php
/**
 * Dashboard Template
 *
 * Builds the dashboard configuration and renders it through the shared devdiggers-framework
 * dashboard builder ( DDFW_Dashboard ). The plugin only supplies data + config.
 *
 * @package WooCommerce Points and Rewards
 * @version 1.0.0
 */

namespace DDWCPointsAndRewards\Templates\Admin\Dashboard;

use DDWCPointsAndRewards\Helper\Dashboard\DDWCPR_Dashboard_Helper;
use DevDiggers\Framework\Includes\DDFW_SVG;
use DevDiggers\Framework\Includes\DDFW_Dashboard;

defined( 'ABSPATH' ) || exit();

if ( ! class_exists( 'DDWCPR_Dashboard_Template' ) ) {
	/**
	 * Dashboard template class
	 */
	class DDWCPR_Dashboard_Template {
		/**
		 * Configuration Variable
		 *
		 * @var array
		 */
		protected $ddwcpr_configuration;

		/**
		 * Dashboard Helper Variable
		 *
		 * @var DDWCPR_Dashboard_Helper
		 */
		protected $dashboard_helper;

		/**
		 * Dashboard Data Variable
		 *
		 * @var array
		 */
		protected $dashboard_data;

		/**
		 * Construct
		 *
		 * @param array $ddwcpr_configuration Plugin configuration.
		 */
		public function __construct( $ddwcpr_configuration ) {
			$this->ddwcpr_configuration = $ddwcpr_configuration;

			if ( ! class_exists( '\\DevDiggers\\Framework\\Includes\\DDFW_Dashboard' ) ) {
				return;
			}

			$this->dashboard_helper = new DDWCPR_Dashboard_Helper( $ddwcpr_configuration );
			$this->dashboard_data   = $this->dashboard_helper->get_dashboard_data();

			$this->render();
		}

		/**
		 * Render dashboard via the shared framework builder.
		 *
		 * @return void
		 */
		protected function render() {
			$data       = $this->dashboard_data;
			$summary    = $data['summary'];
			$date_label = $data['date_range']['label'];

			// Every card gets a line under its figure, so a row of cards reads alike: the change
			// ( "↗ 12% from 900" ), "None in the previous period", or what the figure is.
			$no_change = function ( $metric ) {
				if ( null === $metric['change'] || 0.0 !== (float) $metric['change'] ) {
					return '';
				}

				return empty( $metric['value'] ) && empty( $metric['previous'] )
					? esc_html__( 'No activity in either period', 'loyaltyx-points-and-rewards-for-woocommerce' )
					: esc_html__( 'No change vs previous period', 'loyaltyx-points-and-rewards-for-woocommerce' );
			};
			$points    = fn( $metric ) => number_format_i18n( $metric['previous'] ?? 0 );
			$money     = fn( $metric ) => wp_strip_all_tags( wc_price( $metric['previous'] ?? 0 ) );

			new DDFW_Dashboard(
				[
					'columns' => 6,
					'header'  => [
						/* translators: %s: current user display name. */
						'welcome'  => esc_html__( 'Welcome back, %s! 👋🏻', 'loyaltyx-points-and-rewards-for-woocommerce' ),
						'subtitle' => esc_html__( 'Here\'s what\'s happening with your points and rewards program', 'loyaltyx-points-and-rewards-for-woocommerce' ),
					],
					'summary_cards' => [
						[
							'title'       => esc_html__( 'Total Points Issued', 'loyaltyx-points-and-rewards-for-woocommerce' ),
							'value'       => $summary['total_points_issued']['value'],
							'change'      => $summary['total_points_issued']['change'],
							'is_positive' => $summary['total_points_issued']['is_positive'],
							'previous'    => $points( $summary['total_points_issued'] ),
							'note'        => $no_change( $summary['total_points_issued'] ),
							'icon'        => DDFW_SVG::get_svg_icon( 'total_earned_points', true ),
						],
						[
							'title'       => esc_html__( 'Total Points Redeemed', 'loyaltyx-points-and-rewards-for-woocommerce' ),
							'value'       => $summary['total_points_redeemed']['value'],
							'change'      => $summary['total_points_redeemed']['change'],
							'is_positive' => $summary['total_points_redeemed']['is_positive'],
							'previous'    => $points( $summary['total_points_redeemed'] ),
							'note'        => $no_change( $summary['total_points_redeemed'] ),
							'icon'        => DDFW_SVG::get_svg_icon( 'redeemed_points', true ),
						],
						[
							'title'       => esc_html__( 'Outstanding Points', 'loyaltyx-points-and-rewards-for-woocommerce' ),
							'value'       => $summary['outstanding_points']['value'],
							'change'      => $summary['outstanding_points']['change'],
							'is_positive' => $summary['outstanding_points']['is_positive'],
							'note'        => $summary['outstanding_points']['change']
								/* translators: %s: first day of the period. */
								? sprintf( esc_html__( 'since %s', 'loyaltyx-points-and-rewards-for-woocommerce' ), esc_html( date_i18n( 'j M', strtotime( $data['date_range']['from'] ) ) ) )
								: esc_html__( 'Points customers can still spend', 'loyaltyx-points-and-rewards-for-woocommerce' ),
							'icon'        => DDFW_SVG::get_svg_icon( 'available_points', true ),
						],
						[
							'title'       => esc_html__( 'Active Coupons', 'loyaltyx-points-and-rewards-for-woocommerce' ),
							'value'       => $summary['active_coupons']['value'],
							'change'      => $summary['active_coupons']['change'],
							'is_positive' => $summary['active_coupons']['is_positive'],
							'note'        => esc_html__( 'Unused, right now', 'loyaltyx-points-and-rewards-for-woocommerce' ),
							'icon'        => DDFW_SVG::get_svg_icon( 'converted_coupons', true ),
						],
						[
							'title'       => esc_html__( 'Revenue from Rewards', 'loyaltyx-points-and-rewards-for-woocommerce' ),
							'value'       => wc_price( $summary['revenue_with_rewards']['value'] ),
							'change'      => $summary['revenue_with_rewards']['change'],
							'is_positive' => $summary['revenue_with_rewards']['is_positive'],
							'previous'    => $money( $summary['revenue_with_rewards'] ),
							'note'        => $no_change( $summary['revenue_with_rewards'] ),
							'value_type'  => 'html',
							'icon'        => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
						],
						[
							'title'       => esc_html__( 'Total Discount Given', 'loyaltyx-points-and-rewards-for-woocommerce' ),
							'value'       => wc_price( $summary['total_discount_value']['value'] ),
							'change'      => $summary['total_discount_value']['change'],
							'is_positive' => $summary['total_discount_value']['is_positive'],
							'previous'    => $money( $summary['total_discount_value'] ),
							'note'        => $no_change( $summary['total_discount_value'] ),
							'value_type'  => 'html',
							'icon'        => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M19 5L5 19" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><circle cx="7" cy="7" r="2" stroke="currentColor" stroke-width="2"/><circle cx="17" cy="17" r="2" stroke="currentColor" stroke-width="2"/></svg>',
						],
					],
					'charts' => [
						[
							'id'           => 'revenue-impact',
							'title'        => esc_html__( 'Revenue Impact Analysis', 'loyaltyx-points-and-rewards-for-woocommerce' ),
							'date_label'   => $date_label,
							'type'         => 'line',
							'value_format' => 'currency',
							'data'         => $data['charts']['revenue_impact'],
							'x_key'        => 'date',
							'series'       => [
								[ 'key' => 'with_rewards', 'label' => esc_html__( 'Revenue with Rewards', 'loyaltyx-points-and-rewards-for-woocommerce' ), 'color' => '#8b5cf6' ],
								[ 'key' => 'without_rewards', 'label' => esc_html__( 'Revenue without Rewards', 'loyaltyx-points-and-rewards-for-woocommerce' ), 'color' => '#0256ff' ],
							],
							'empty'        => [
								'title' => esc_html__( 'No revenue data available', 'loyaltyx-points-and-rewards-for-woocommerce' ),
								'desc'  => esc_html__( 'Revenue comparison will appear once orders are placed with and without rewards.', 'loyaltyx-points-and-rewards-for-woocommerce' ),
							],
						],
						[
							'id'         => 'points-performance',
							'title'      => esc_html__( 'Points Performance', 'loyaltyx-points-and-rewards-for-woocommerce' ),
							'date_label' => $date_label,
							'type'       => 'line',
							'data'       => $data['charts']['points_earned_vs_redeemed'],
							'x_key'      => 'date',
							'series'     => [
								[ 'key' => 'earned', 'label' => esc_html__( 'Points Earned', 'loyaltyx-points-and-rewards-for-woocommerce' ), 'color' => '#0256ff' ],
								[ 'key' => 'redeemed', 'label' => esc_html__( 'Points Redeemed', 'loyaltyx-points-and-rewards-for-woocommerce' ), 'color' => '#ec4899' ],
							],
							'empty'      => [
								'title' => esc_html__( 'No performance data available', 'loyaltyx-points-and-rewards-for-woocommerce' ),
								'desc'  => esc_html__( 'Start earning and redeeming points to see your performance trends here.', 'loyaltyx-points-and-rewards-for-woocommerce' ),
							],
						],
					],
					'widgets' => [
						[
							'title'  => esc_html__( 'Recent Activities', 'loyaltyx-points-and-rewards-for-woocommerce' ),
							'render' => [ $this, 'render_recent_activities' ],
						],
						[
							'title'  => esc_html__( 'Top Customers', 'loyaltyx-points-and-rewards-for-woocommerce' ),
							'render' => [ $this, 'render_top_customers' ],
						],
					],
				]
			);
		}

		/**
		 * Render the recent activities widget body.
		 *
		 * @return void
		 */
		public function render_recent_activities() {
			$items = [];

			foreach ( array_slice( $this->dashboard_data['tables']['recent_activities'], 0, 5 ) as $activity ) {
				$items[] = [
					'url'         => ! empty( $activity['display_name'] ) ? admin_url( 'admin.php?page=ddwcpr-dashboard&menu=users&action=view&ddwcpr-id=' . $activity['user_id'] ) : '',
					'title'       => ! empty( $activity['display_name'] ) ? $activity['display_name'] : __( 'Guest', 'loyaltyx-points-and-rewards-for-woocommerce' ),
					'meta'        => ddwcpr_get_translation( $activity['event'] ) . ' • ' . date_i18n( get_option( 'date_format' ), strtotime( $activity['date'] ) ),
					'image'       => ! empty( $activity['user_email'] ) ? get_avatar_url( $activity['user_email'], [ 'size' => 72 ] ) : '',
					'shape'       => 'round',
					'value'       => esc_html( ( $activity['points'] > 0 ? '+' : '' ) . number_format_i18n( $activity['points'] ) ),
					'value_class' => $activity['points'] > 0 ? 'positive' : 'negative',
				];
			}

			DDFW_Dashboard::render_list( $items, __( 'No recent activities', 'loyaltyx-points-and-rewards-for-woocommerce' ) );
		}

		/**
		 * Render the top customers widget body.
		 *
		 * @return void
		 */
		public function render_top_customers() {
			$items = [];

			foreach ( $this->dashboard_helper->get_top_customers_by_points( 5 ) as $customer ) {
				$items[] = [
					'url'   => admin_url( 'admin.php?page=ddwcpr-dashboard&menu=users&action=view&ddwcpr-id=' . $customer['ID'] ),
					'title' => $customer['display_name'],
					'meta'  => $customer['user_email'],
					'image' => get_avatar_url( $customer['user_email'], [ 'size' => 72 ] ),
					'shape' => 'round',
					/* translators: %s: formatted points balance. */
					'value' => esc_html( sprintf( __( '%s points', 'loyaltyx-points-and-rewards-for-woocommerce' ), number_format_i18n( $customer['current_balance'] ) ) ),
				];
			}

			DDFW_Dashboard::render_list( $items, __( 'No customer data', 'loyaltyx-points-and-rewards-for-woocommerce' ) );
		}
	}
}
