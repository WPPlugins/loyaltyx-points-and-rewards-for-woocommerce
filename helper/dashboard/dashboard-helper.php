<?php
/**
 * Dashboard helper
 *
 * @package WooCommerce Points and Rewards
 * @version 1.0.0
 */

namespace DDWCPointsAndRewards\Helper\Dashboard;

defined( 'ABSPATH' ) || exit();

if ( ! class_exists( 'DDWCPR_Dashboard_Helper' ) ) {
	/**
	 * Dashboard helper class
	 */
	class DDWCPR_Dashboard_Helper {
		/**
		 * Database object
		 *
		 * @var object
		 */
		protected $wpdb;

		/**
		 * Configuration Variable
		 *
		 * @var array
		 */
		protected $ddwcpr_configuration;

		/**
		 * Construct
		 *
		 * @param array $ddwcpr_configuration
		 */
		public function __construct( $ddwcpr_configuration ) {
			global $wpdb;
			$this->wpdb                 = $wpdb;
			$this->ddwcpr_configuration = $ddwcpr_configuration;
		}

		/**
		 * Get dashboard data function
		 *
		 * @return array
		 */
		public function get_dashboard_data() {
			// Get date range for filtering (default to last 30 days)
			$date_range = $this->get_date_range();
			$from_date  = $date_range['from'];
			$to_date    = $date_range['to'];

			// Get summary statistics
			$total_points_issued   = $this->get_total_points_issued( $from_date, $to_date );
			$total_points_redeemed = $this->get_total_points_redeemed( $from_date, $to_date );
			$outstanding_points    = $this->get_outstanding_points( $from_date, $to_date );
			$active_coupons        = $this->get_active_coupons_count();
			$revenue_with_rewards  = $this->get_revenue_with_rewards( $from_date, $to_date );
			$total_discount_value  = $this->get_total_discount_value( $from_date, $to_date );

			// Get chart data
			$points_earned_vs_redeemed = $this->get_points_earned_vs_redeemed_chart_data( $from_date, $to_date );
			$revenue_impact            = $this->get_revenue_impact_chart_data( $from_date, $to_date );

			// Get recent activities
			$recent_activities = $this->get_recent_activities( 10 );

			return [
				'summary' => [
					'total_points_issued'    => $total_points_issued,
					'total_points_redeemed'  => $total_points_redeemed,
					'outstanding_points'     => $outstanding_points,
					'active_coupons'         => $active_coupons,
					'revenue_with_rewards'   => $revenue_with_rewards,
					'total_discount_value'   => $total_discount_value,
				],
				'charts' => [
					'points_earned_vs_redeemed' => $points_earned_vs_redeemed,
					'revenue_impact'            => $revenue_impact,
				],
				'tables' => [
					'recent_activities' => $recent_activities,
				],
				'date_range'   => $date_range,
			];
		}


		/**
		 * Percentage change, or null when the previous period had nothing to compare with
		 * ( a jump from nothing is not a percentage ).
		 *
		 * @param float $current  This period.
		 * @param float $previous Previous period.
		 * @return float|null
		 */
		private function percent_change( $current, $previous ) {
			if ( $previous > 0 ) {
				return round( ( $current - $previous ) / $previous * 100, 1 );
			}

			return $current > 0 ? null : 0;
		}

		/**
		 * Get total points issued
		 *
		 * @param string $from_date
		 * @param string $to_date
		 * @return array
		 */
		public function get_total_points_issued( $from_date, $to_date ) {
			$current_period = $this->wpdb->get_var( $this->wpdb->prepare(
				"SELECT SUM(points) FROM {$this->wpdb->ddwcpr_points_log} 
				WHERE points > 0 AND DATE(date) BETWEEN %s AND %s",
				$from_date, $to_date
			) ) ?: 0;

			// Get previous period for comparison
			$days_diff = ( strtotime( $to_date ) - strtotime( $from_date ) ) / ( 60 * 60 * 24 );
			$prev_from = gmdate( 'Y-m-d', strtotime( $from_date . ' -' . ( (int) round( $days_diff ) + 1 ) . ' days' ) );
			$prev_to   = gmdate( 'Y-m-d', strtotime( $from_date . ' -1 day' ) );

			$previous_period = $this->wpdb->get_var( $this->wpdb->prepare(
				"SELECT SUM(points) FROM {$this->wpdb->ddwcpr_points_log} 
				WHERE points > 0 AND DATE(date) BETWEEN %s AND %s",
				$prev_from, $prev_to
			) ) ?: 0;

			$change_percentage = $this->percent_change( $current_period, $previous_period );

			return [
				'value'        => intval( $current_period ),
				'previous'     => intval( $previous_period ),
				'change'       => $change_percentage,
				'is_positive'  => $current_period >= $previous_period,
			];
		}

		/**
		 * Get total points redeemed
		 *
		 * @param string $from_date
		 * @param string $to_date
		 * @return array
		 */
		public function get_total_points_redeemed( $from_date, $to_date ) {
			// Only count actual redemptions for rewards (exclude manual adjustments, imports, expiry, and order reversals)
			$current_period = abs( $this->wpdb->get_var( $this->wpdb->prepare(
				"SELECT SUM(points) FROM {$this->wpdb->ddwcpr_points_log} 
				WHERE points < 0 
					AND DATE(date) BETWEEN %s AND %s
					AND event NOT IN ('points_expired')
					AND event NOT LIKE 'order\_%'",
				$from_date, $to_date
			) ) ?: 0 );

			// Get previous period for comparison
			$days_diff = ( strtotime( $to_date ) - strtotime( $from_date ) ) / ( 60 * 60 * 24 );
			$prev_from = gmdate( 'Y-m-d', strtotime( $from_date . ' -' . ( (int) round( $days_diff ) + 1 ) . ' days' ) );
			$prev_to   = gmdate( 'Y-m-d', strtotime( $from_date . ' -1 day' ) );

			$previous_period = abs( $this->wpdb->get_var( $this->wpdb->prepare(
				"SELECT SUM(points) FROM {$this->wpdb->ddwcpr_points_log} 
				WHERE points < 0 
					AND DATE(date) BETWEEN %s AND %s
					AND event NOT IN ('points_expired')
					AND event NOT LIKE 'order\_%'",
				$prev_from, $prev_to
			) ) ?: 0 );

			$change_percentage = $this->percent_change( $current_period, $previous_period );

			return [
				'value'        => intval( $current_period ),
				'previous'     => intval( $previous_period ),
				'change'       => $change_percentage,
				'is_positive'  => $current_period >= $previous_period,
			];
		}

		/**
		 * Get outstanding points (unredeemed)
		 *
		 * @param string $from_date
		 * @param string $to_date
		 * @return array
		 */
		public function get_outstanding_points( $from_date, $to_date ) {
			// Outstanding points = total available points across all users (current liability)
			// This is the sum of all points in the log (earned - redeemed/expired) up to today
			$current_outstanding = intval( $this->wpdb->get_var(
				"SELECT SUM(points) FROM {$this->wpdb->ddwcpr_points_log}"
			) ?: 0 );

			// Get outstanding points as of the day before the selected period started
			// to calculate the change during the period
			$previous_outstanding = intval( $this->wpdb->get_var( $this->wpdb->prepare(
				"SELECT SUM(points) FROM {$this->wpdb->ddwcpr_points_log}
				WHERE DATE(date) < %s",
				$from_date
			) ) ?: 0 );

			// The change since the period began; with nothing outstanding then there is no percentage.
			$change = $previous_outstanding > 0 ? round( ( $current_outstanding - $previous_outstanding ) / $previous_outstanding * 100, 1 ) : 0;

			return [
				'value'        => intval( $current_outstanding ),
				'change'       => $change,
				'is_positive'  => $current_outstanding >= $previous_outstanding,
			];
		}

		/**
		 * Get active coupons count
		 *
		 * @return array
		 */
		public function get_active_coupons_count() {
			$now_ts = current_time( 'timestamp' );
			$count  = (int) $this->wpdb->get_var( $this->wpdb->prepare(
				"SELECT COUNT(DISTINCT p.ID)
				FROM {$this->wpdb->posts} p
				INNER JOIN {$this->wpdb->postmeta} pm_rule 
					ON pm_rule.post_id = p.ID AND pm_rule.meta_key = 'ddwcpr_rule_type'
				LEFT JOIN {$this->wpdb->postmeta} pm_exp 
					ON pm_exp.post_id = p.ID AND pm_exp.meta_key = 'date_expires'
				LEFT JOIN {$this->wpdb->postmeta} pm_usage 
					ON pm_usage.post_id = p.ID AND pm_usage.meta_key = 'usage_count'
				WHERE p.post_type = 'shop_coupon' 
					AND p.post_status = 'publish'
					AND (pm_exp.meta_value IS NULL OR pm_exp.meta_value = '' OR CAST(pm_exp.meta_value AS UNSIGNED) >= %d)
					AND (pm_usage.meta_value IS NULL OR pm_usage.meta_value = '' OR CAST(pm_usage.meta_value AS UNSIGNED) = 0)",
				$now_ts
			) );

			return [
				'value'        => $count,
				'change'       => 0, // No comparison for coupon count
				'is_positive'  => true,
			];
		}

		/**
		 * Get points earned vs redeemed chart data with intelligent time breakdown
		 *
		 * @param string $from_date
		 * @param string $to_date
		 * @return array
		 */
		public function get_points_earned_vs_redeemed_chart_data( $from_date, $to_date ) {
			return $this->get_chart_data_with_grouping( $from_date, $to_date );
		}

		/**
		 * Get top customers by points
		 *
		 * @param int $limit
		 * @return array
		 */
		public function get_top_customers_by_points( $limit = 5 ) {
			$customers = $this->wpdb->get_results( $this->wpdb->prepare(
				"SELECT 
					u.ID,
					u.display_name,
					u.user_email,
					SUM(pl.points) as current_balance
				FROM {$this->wpdb->users} u
				LEFT JOIN {$this->wpdb->ddwcpr_points_log} pl ON u.ID = pl.user_id
				GROUP BY u.ID, u.display_name, u.user_email
					HAVING current_balance > 0
					ORDER BY current_balance DESC
					LIMIT %d",
					$limit
			), ARRAY_A );

			return $customers;
		}

		/**
		 * Get date range for filtering
		 *
		 * @return array
		 */
		public function get_date_range() {
			return \DevDiggers\Framework\Includes\DDFW_Dashboard_Data::get_date_range();
		}

		/**
		 * Get chart data with intelligent grouping
		 *
		 * @param string $from_date
		 * @param string $to_date
		 * @param string $user_where_clause Additional WHERE clause for user-specific data
		 * @return array
		 */
		public function get_chart_data_with_grouping( $from_date, $to_date, $user_where_clause = '' ) {
			$where_clause = "WHERE DATE(date) BETWEEN %s AND %s";
			if ( $user_where_clause ) {
				$where_clause .= " AND " . $user_where_clause;
			}

			// Pull raw per-day totals; the framework buckets/zero-fills to the right interval.
			$rows = $this->wpdb->get_results( $this->wpdb->prepare(
				"SELECT
					DATE(date) as period,
					SUM(CASE WHEN points > 0 THEN points ELSE 0 END) as earned,
					SUM(CASE WHEN points < 0 THEN ABS(points) ELSE 0 END) as redeemed
				FROM {$this->wpdb->ddwcpr_points_log}
					{$where_clause}
					GROUP BY DATE(date)",
				$from_date, $to_date
			), ARRAY_A );

			$earned_map   = [];
			$redeemed_map = [];
			foreach ( $rows as $row ) {
				$earned_map[ $row['period'] ]   = (int) $row['earned'];
				$redeemed_map[ $row['period'] ] = (int) $row['redeemed'];
			}

			return \DevDiggers\Framework\Includes\DDFW_Dashboard_Data::build_time_series(
				$from_date,
				$to_date,
				[
					'earned'   => $earned_map,
					'redeemed' => $redeemed_map,
				]
			);
		}

		/**
		 * Get recent activities
		 *
		 * @param int $limit
		 * @param string $user_where_clause Additional WHERE clause for user-specific data
		 * @return array
		 */
		public function get_recent_activities( $limit = 10, $user_where_clause = '' ) {
			$where_clause = "WHERE 1=1";
			if ( $user_where_clause ) {
				$where_clause .= " AND " . $user_where_clause;
			}

			$activities = $this->wpdb->get_results( $this->wpdb->prepare(
				"SELECT 
					pl.*,
					u.display_name,
					u.user_email
				FROM {$this->wpdb->ddwcpr_points_log} pl
				LEFT JOIN {$this->wpdb->users} u ON pl.user_id = u.ID
				{$where_clause}
				ORDER BY pl.date DESC
				LIMIT %d",
				$limit
			), ARRAY_A );

			return $activities ?: [];
		}

		/**
		 * Get revenue from orders with rewards (where rewards coupons were applied)
		 *
		 * @param string $from_date
		 * @param string $to_date
		 * @return array
		 */
		public function get_revenue_with_rewards( $from_date, $to_date ) {
			// Get orders with rewards coupons applied (orders where _ddwcpr_coupon_applied meta is set)
			$order_ids = wc_get_orders( [
				'type'         => 'shop_order',
				'limit'        => -1,
				'return'       => 'ids',
				'status'       => [ 'wc-completed', 'wc-processing' ],
				'date_created' => $from_date . '...' . $to_date,
				'meta_key'     => '_ddwcpr_coupon_applied',
				'meta_value'   => '1',
			] );

			if ( empty( $order_ids ) ) {
				return [
					'value'       => 0,
					'change'      => 0,
					'is_positive' => true,
				];
			}

			// Calculate total revenue from orders where rewards coupons were used
			$revenue = 0;
			foreach ( (array) $order_ids as $oid ) {
				$order = wc_get_order( $oid );
				if ( ! $order ) { continue; }
				$revenue += (float) $order->get_total();
			}

			// Get previous period for comparison
			$days_diff = ( strtotime( $to_date ) - strtotime( $from_date ) ) / ( 60 * 60 * 24 );
			$prev_from = gmdate( 'Y-m-d', strtotime( $from_date . ' -' . ( (int) round( $days_diff ) + 1 ) . ' days' ) );
			$prev_to   = gmdate( 'Y-m-d', strtotime( $from_date . ' -1 day' ) );

			$prev_order_ids = wc_get_orders( [
				'type'         => 'shop_order',
				'limit'        => -1,
				'return'       => 'ids',
				'status'       => [ 'wc-completed', 'wc-processing' ],
				'date_created' => $prev_from . '...' . $prev_to,
				'meta_key'     => '_ddwcpr_coupon_applied',
				'meta_value'   => '1',
			] );

			$prev_revenue = 0;
			if ( ! empty( $prev_order_ids ) ) {
				foreach ( (array) $prev_order_ids as $oid ) {
					$order = wc_get_order( $oid );
					if ( ! $order ) { continue; }
					$prev_revenue += (float) $order->get_total();
				}
			}

			$change = $this->percent_change( $revenue, $prev_revenue );

			return [
				'value'       => round( $revenue, 2 ),
				'previous'    => round( $prev_revenue, 2 ),
				'change'      => $change,
				'is_positive' => $revenue >= $prev_revenue,
			];
		}

		/**
		 * Get revenue impact chart data (comparing revenue with rewards vs without)
		 *
		 * @param string $from_date
		 * @param string $to_date
		 * @return array
		 */
		public function get_revenue_impact_chart_data( $from_date, $to_date ) {
			// Get all orders in the period (HPOS-safe)
			$order_ids = wc_get_orders( [
				'type'        => 'shop_order',
				'limit'       => -1,
				'return'      => 'ids',
				'status'      => [ 'wc-completed', 'wc-processing' ],
				'date_after'  => new \WC_DateTime( $from_date . ' 00:00:00', new \DateTimeZone( wc_timezone_string() ) ),
				'date_before' => new \WC_DateTime( $to_date . ' 23:59:59', new \DateTimeZone( wc_timezone_string() ) ),
			] );

			// Split each order's total into a with-/without-rewards map keyed by its site-tz day.
			$with_rewards_map    = [];
			$without_rewards_map = [];
			foreach ( (array) $order_ids as $oid ) {
				$order = wc_get_order( $oid );
				if ( ! $order ) { continue; }
				$created = $order->get_date_created();
				if ( ! $created ) { continue; }

				$day   = $created->date_i18n( 'Y-m-d' );
				$total = (float) $order->get_total();

				if ( $order->get_meta( '_ddwcpr_coupon_applied' ) ) {
					$with_rewards_map[ $day ] = ( $with_rewards_map[ $day ] ?? 0 ) + $total;
				} else {
					$without_rewards_map[ $day ] = ( $without_rewards_map[ $day ] ?? 0 ) + $total;
				}
			}

			// Return raw data - datasets will be configured in JavaScript
			return \DevDiggers\Framework\Includes\DDFW_Dashboard_Data::build_time_series(
				$from_date,
				$to_date,
				[
					'with_rewards'    => $with_rewards_map,
					'without_rewards' => $without_rewards_map,
				]
			);
		}

		/**
		 * Get total discount value from rewards coupons applied to orders
		 *
		 * @param string $from_date
		 * @param string $to_date
		 * @return array
		 */
		public function get_total_discount_value( $from_date, $to_date ) {
			// Get orders where rewards coupons were applied
			$order_ids = wc_get_orders( [
				'type'         => 'shop_order',
				'limit'        => -1,
				'return'       => 'ids',
				'status'       => [ 'wc-completed', 'wc-processing' ],
				'date_created' => $from_date . '...' . $to_date,
				'meta_key'     => '_ddwcpr_coupon_applied',
				'meta_value'   => '1',
			] );

			$total_discount = 0;

			if ( ! empty( $order_ids ) ) {
				foreach ( (array) $order_ids as $oid ) {
					$order = wc_get_order( $oid );
					if ( ! $order ) { continue; }

					// Get the rewards coupon IDs used in this order
					$rewards_coupon_ids = $order->get_meta( '_ddwcpr_coupon_ids' );
					if ( empty( $rewards_coupon_ids ) || ! is_array( $rewards_coupon_ids ) ) {
						continue;
					}

					// Get all coupons used in this order
					$order_coupons = $order->get_items( 'coupon' );
					
					foreach ( $order_coupons as $item_id => $item ) {
						$coupon_code = $item->get_code();
						$coupon = new \WC_Coupon( $coupon_code );
						
						// Check if this coupon is one of the rewards coupons
						if ( $coupon && $coupon->get_id() && in_array( $coupon->get_id(), $rewards_coupon_ids ) ) {
							// Get the discount amount for this specific coupon
							$discount_amount = (float) $item->get_discount();
							$total_discount += $discount_amount;
						}
					}
				}
			}

			// Get previous period for comparison
			$days_diff = ( strtotime( $to_date ) - strtotime( $from_date ) ) / ( 60 * 60 * 24 );
			$prev_from = gmdate( 'Y-m-d', strtotime( $from_date . ' -' . ( (int) round( $days_diff ) + 1 ) . ' days' ) );
			$prev_to   = gmdate( 'Y-m-d', strtotime( $from_date . ' -1 day' ) );

			$prev_order_ids = wc_get_orders( [
				'type'         => 'shop_order',
				'limit'        => -1,
				'return'       => 'ids',
				'status'       => [ 'wc-completed', 'wc-processing' ],
				'date_created' => $prev_from . '...' . $prev_to,
				'meta_key'     => '_ddwcpr_coupon_applied',
				'meta_value'   => '1',
			] );

			$prev_discount = 0;

			if ( ! empty( $prev_order_ids ) ) {
				foreach ( (array) $prev_order_ids as $oid ) {
					$order = wc_get_order( $oid );
					if ( ! $order ) { continue; }

					$rewards_coupon_ids = $order->get_meta( '_ddwcpr_coupon_ids' );
					if ( empty( $rewards_coupon_ids ) || ! is_array( $rewards_coupon_ids ) ) {
						continue;
					}

					$order_coupons = $order->get_items( 'coupon' );
					
					foreach ( $order_coupons as $item_id => $item ) {
						$coupon_code = $item->get_code();
						$coupon = new \WC_Coupon( $coupon_code );
						
						if ( $coupon && $coupon->get_id() && in_array( $coupon->get_id(), $rewards_coupon_ids ) ) {
							$discount_amount = (float) $item->get_discount();
							$prev_discount += $discount_amount;
						}
					}
				}
			}

			$change = $this->percent_change( $total_discount, $prev_discount );

			return [
				'value'       => round( $total_discount, 2 ),
				'previous'    => round( $prev_discount, 2 ),
				'change'      => $change,
				// More discount handed out is a cost, so a rise shows red.
				'is_positive' => $total_discount <= $prev_discount,
			];
		}
	}
}
