<?php
/**
 * MCP Integration
 *
 * Puts LoyaltyX in front of AI assistants (Claude, ChatGPT, Cursor, VS Code and any MCP client). Every tool is a
 * WordPress Ability (WordPress 6.9+) announced to the DevDiggers AI & MCP hub (DevDiggers Plugins > AI & MCP),
 * which lists the tools on the shared DevDiggers MCP server, turns them on or off, logs calls and offers a
 * playground. The abilities also show up in the Abilities REST API.
 *
 * Text here goes to AI clients as JSON, so it is translated but not HTML-escaped.
 *
 * Read abilities are open to whoever may open the LoyaltyX screens. The write ability (adjust points) goes
 * through the same ledger code as LoyaltyX > Manual Adjustment and stays off until the owner turns it on in the hub.
 *
 * @package LoyaltyX - Points and Rewards for WooCommerce
 */

namespace DDWCPointsAndRewards\Includes\Integrations;

use DDWCPointsAndRewards\Helper\Dashboard\DDWCPR_Dashboard_Helper;
use DDWCPointsAndRewards\Helper\Log\DDWCPR_Log_Helper;
use DDWCPointsAndRewards\Helper\Point\DDWCPR_Point_Helper;
use DDWCPointsAndRewards\Helper\Rank\DDWCPR_Rank_Helper;
use DDWCPointsAndRewards\Helper\Reward\DDWCPR_Reward_Helper;
use DDWCPointsAndRewards\Helper\Rule\DDWCPR_Rule_Helper;

defined( 'ABSPATH' ) || exit();

if ( ! class_exists( 'DDWCPR_MCP_Integration' ) ) {
	/**
	 * MCP Integration class
	 */
	class DDWCPR_MCP_Integration {
		/**
		 * Ability category and name prefix.
		 */
		const CATEGORY = 'loyaltyx';

		/**
		 * Most points one adjustment may add or remove.
		 */
		const MAX_ADJUSTMENT = 100000;

		/**
		 * Configuration.
		 *
		 * @var array
		 */
		protected $ddwcpr_configuration;

		/**
		 * Construct.
		 *
		 * @param array $ddwcpr_configuration Configuration.
		 */
		public function __construct( $ddwcpr_configuration ) {
			$this->ddwcpr_configuration = $ddwcpr_configuration;

			// The Abilities API arrived in WordPress 6.9.
			if ( ! function_exists( 'wp_register_ability' ) ) {
				return;
			}

			add_action( 'wp_abilities_api_categories_init', [ $this, 'ddwcpr_register_category' ] );
			add_action( 'wp_abilities_api_init', [ $this, 'ddwcpr_register_abilities' ] );
			add_filter( 'ddfw_mcp_plugins', [ $this, 'ddwcpr_add_to_hub' ] );
		}

		/**
		 * Announce LoyaltyX to the DevDiggers AI & MCP hub.
		 *
		 * @param array $plugins Hub plugins.
		 * @return array
		 */
		public function ddwcpr_add_to_hub( $plugins ) {
			$plugins[ self::CATEGORY ] = [
				'name'        => __( 'LoyaltyX', 'loyaltyx-points-and-rewards-for-woocommerce' ),
				'description' => __( 'Ask about your points program: customer balances and history, top customers, points earned and redeemed, earning and redeeming rules and reward coupons, and adjust a customer\'s points.', 'loyaltyx-points-and-rewards-for-woocommerce' ),
				'category'    => self::CATEGORY,
				'icon'        => \DDWCPointsAndRewards\Includes\DDWCPR_Admin_Dashboard::ddwcpr_get_logo(),
				'url'         => admin_url( 'admin.php?page=ddwcpr-dashboard' ),
			];

			return $plugins;
		}

		/**
		 * Category for every LoyaltyX ability.
		 *
		 * @return void
		 */
		public function ddwcpr_register_category() {
			if ( wp_has_ability_category( self::CATEGORY ) ) {
				return;
			}

			wp_register_ability_category(
				self::CATEGORY,
				[
					'label'       => __( 'LoyaltyX', 'loyaltyx-points-and-rewards-for-woocommerce' ),
					'description' => __( 'Points and rewards program: customer points balances and ledger, earning and redeeming rules, reward coupons and program reports.', 'loyaltyx-points-and-rewards-for-woocommerce' ),
				]
			);
		}

		/**
		 * Register every ability.
		 *
		 * @return void
		 */
		public function ddwcpr_register_abilities() {
			foreach ( $this->ddwcpr_get_abilities() as $name => $args ) {
				$name = self::CATEGORY . '/' . $name;
				$type = isset( $args['type'] ) ? $args['type'] : 'tool';

				if ( wp_has_ability( $name ) ) {
					continue;
				}

				$readonly = ! empty( $args['readonly'] );

				wp_register_ability(
					$name,
					[
						'label'               => $args['label'],
						'description'         => $args['description'],
						'category'            => self::CATEGORY,
						'input_schema'        => $args['input'],
						'output_schema'       => $args['output'],
						'execute_callback'    => $args['callback'],
						'permission_callback' => isset( $args['permission'] ) ? $args['permission'] : [ $this, 'ddwcpr_can_read' ],
						'meta'                => [
							'show_in_rest' => true,
							'mcp'          => [
								'public' => true,
								'type'   => $type,
							],
							// WordPress keys, plus the MCP hints clients use to run read-only tools without asking.
							'annotations'  => [
								'readonly'        => $readonly,
								'destructive'     => ! $readonly,
								'idempotent'      => $readonly,
								'title'           => $args['label'],
								'readOnlyHint'    => $readonly,
								'destructiveHint' => ! $readonly,
								'idempotentHint'  => $readonly,
								'openWorldHint'   => false,
							],
						],
					]
				);
			}
		}

		/**
		 * Who may use the read abilities: the people who may open the LoyaltyX screens.
		 *
		 * @return bool
		 */
		public function ddwcpr_can_read() {
			$capability = function_exists( 'ddfw_get_menu_capability' ) ? ddfw_get_menu_capability() : 'manage_woocommerce';

			return is_user_logged_in() && current_user_can( $capability ); // phpcs:ignore WordPress.WP.Capabilities.Undetermined -- Same filtered capability as the LoyaltyX menu.
		}

		/**
		 * Who may change points: store managers only.
		 *
		 * @return bool
		 */
		public function ddwcpr_can_write() {
			return is_user_logged_in() && current_user_can( 'manage_woocommerce' ); // phpcs:ignore WordPress.WP.Capabilities.Unknown -- WooCommerce capability.
		}

		/**
		 * Ability definitions.
		 *
		 * @return array
		 */
		protected function ddwcpr_get_abilities() {
			$date     = [
				'type'    => 'string',
				'pattern' => '^\d{4}-\d{2}-\d{2}$',
			];
			$id       = [
				'type'    => 'integer',
				'minimum' => 1,
			];
			$page     = [
				'type'    => 'integer',
				'minimum' => 1,
				'default' => 1,
			];
			$per_page = [
				'type'    => 'integer',
				'minimum' => 1,
				'maximum' => 100,
				'default' => 20,
			];
			$list_out = function ( $key ) {
				return $this->ddwcpr_object_schema(
					[
						$key          => 'array',
						'total'       => 'integer',
						'total_pages' => 'integer',
						'page'        => 'integer',
					]
				);
			};
			$customer = [
				'user_id' => $id + [ 'description' => __( 'Customer (WordPress user) ID, from loyaltyx-list-customers or loyaltyx-top-customers.', 'loyaltyx-points-and-rewards-for-woocommerce' ) ],
				'email'   => [
					'type'        => 'string',
					'description' => __( 'Customer email, instead of user_id.', 'loyaltyx-points-and-rewards-for-woocommerce' ),
				],
			];

			$abilities = [
				'program-overview'    => [
					'label'       => __( 'Loyalty program overview', 'loyaltyx-points-and-rewards-for-woocommerce' ),
					'description' => __( 'How the points program is doing, as on the LoyaltyX dashboard: whether it is on, the earning and redeeming rates, outstanding points (unredeemed liability) and what they are worth, customers holding points, active rules and unused reward coupons, points issued and redeemed in the last 30 days against the 30 days before, reward discounts given, and the top 5 customers. Start here.', 'loyaltyx-points-and-rewards-for-woocommerce' ),
					'readonly'    => true,
					'input'       => $this->ddwcpr_input_schema( [] ),
					'output'      => $this->ddwcpr_object_schema(
						[
							'currency'      => 'string',
							'program'       => 'object',
							'points'        => 'object',
							'last_30_days'  => 'object',
							'top_customers' => 'array',
						]
					),
					'callback'    => [ $this, 'ddwcpr_program_overview' ],
				],
				'points-report'       => [
					'label'       => __( 'Points report', 'loyaltyx-points-and-rewards-for-woocommerce' ),
					'description' => __( 'Points earned and redeemed over a date range: totals compared with the previous period of the same length, a breakdown by source (orders, signups, reviews, manual adjustments, each reward type, refunds and cancellations) and a day, week or month series, plus the discount reward coupons gave on orders.', 'loyaltyx-points-and-rewards-for-woocommerce' ),
					'readonly'    => true,
					'input'       => $this->ddwcpr_input_schema(
						[
							'after'  => $date + [ 'description' => __( 'First day, Y-m-d in the store timezone. Defaults to 29 days before "before".', 'loyaltyx-points-and-rewards-for-woocommerce' ) ],
							'before' => $date + [ 'description' => __( 'Last day, Y-m-d. Defaults to today.', 'loyaltyx-points-and-rewards-for-woocommerce' ) ],
						]
					),
					'output'      => $this->ddwcpr_object_schema(
						[
							'period'    => 'object',
							'currency'  => 'string',
							'totals'    => 'object',
							'by_source' => 'array',
							'series'    => 'array',
						]
					),
					'callback'    => [ $this, 'ddwcpr_points_report' ],
				],
				'list-customers'      => [
					'label'       => __( 'List customers with points', 'loyaltyx-points-and-rewards-for-woocommerce' ),
					'description' => __( 'Customers as on LoyaltyX > Users, newest first, with their points balance, points earned to date and rank. Search by name, username or email to find a customer ID.', 'loyaltyx-points-and-rewards-for-woocommerce' ),
					'readonly'    => true,
					'input'       => $this->ddwcpr_input_schema(
						[
							'search'   => [
								'type'        => 'string',
								'description' => __( 'Part of the name, username or email.', 'loyaltyx-points-and-rewards-for-woocommerce' ),
							],
							'page'     => $page,
							'per_page' => $per_page,
						]
					),
					'output'      => $list_out( 'customers' ),
					'callback'    => [ $this, 'ddwcpr_list_customers' ],
				],
				'top-customers'       => [
					'label'       => __( 'Top customers by points', 'loyaltyx-points-and-rewards-for-woocommerce' ),
					'description' => __( 'Customers with the largest points balance, highest first, with points earned to date and rank.', 'loyaltyx-points-and-rewards-for-woocommerce' ),
					'readonly'    => true,
					'input'       => $this->ddwcpr_input_schema(
						[
							'limit' => [
								'type'    => 'integer',
								'minimum' => 1,
								'maximum' => 100,
								'default' => 10,
							],
						]
					),
					'output'      => $this->ddwcpr_object_schema( [ 'customers' => 'array' ] ),
					'callback'    => [ $this, 'ddwcpr_top_customers' ],
				],
				'get-customer'        => [
					'label'       => __( 'Get a customer\'s points', 'loyaltyx-points-and-rewards-for-woocommerce' ),
					'description' => __( 'One customer\'s loyalty account: points balance and what it is worth, points earned and redeemed to date, rank, reward coupons and the 10 latest points history entries. Find them by user_id or email.', 'loyaltyx-points-and-rewards-for-woocommerce' ),
					'readonly'    => true,
					'input'       => $this->ddwcpr_input_schema( $customer ),
					'output'      => $this->ddwcpr_object_schema(
						[
							'customer'       => 'object',
							'points'         => 'object',
							'rewards'        => 'object',
							'recent_history' => 'array',
						]
					),
					'callback'    => [ $this, 'ddwcpr_get_customer' ],
				],
				'list-points-history' => [
					'label'       => __( 'List points history', 'loyaltyx-points-and-rewards-for-woocommerce' ),
					'description' => __( 'The points ledger as on LoyaltyX > Logs, newest first: every points earned, redeemed, reversed or adjusted, with the customer, source event, description and related order, product or coupon. Filter by customer, event (such as order_completion, manual_adjustment, order_refunded or a reward type) and dates.', 'loyaltyx-points-and-rewards-for-woocommerce' ),
					'readonly'    => true,
					'input'       => $this->ddwcpr_input_schema(
						[
							'user_id'  => $id,
							'event'    => [
								'type'        => 'string',
								'description' => __( 'Event key, as returned in "event" (for example order_completion, manual_adjustment, order_refunded, points_conversion).', 'loyaltyx-points-and-rewards-for-woocommerce' ),
							],
							'after'    => $date,
							'before'   => $date,
							'page'     => $page,
							'per_page' => $per_page,
						]
					),
					'output'      => $list_out( 'entries' ),
					'callback'    => [ $this, 'ddwcpr_list_points_history' ],
				],
				'list-rules'          => [
					'label'       => __( 'List points rules', 'loyaltyx-points-and-rewards-for-woocommerce' ),
					'description' => __( 'The global earning and redeeming rates plus every points earning rule and points redeeming (reward) rule from LoyaltyX > Points Rules, with type, status, priority, schedule, whether it is running today and its settings (points, amounts, products, limits).', 'loyaltyx-points-and-rewards-for-woocommerce' ),
					'readonly'    => true,
					'input'       => $this->ddwcpr_input_schema(
						[
							'kind'   => [
								'type'    => 'string',
								'enum'    => [ 'all', 'earning', 'redeeming' ],
								'default' => 'all',
							],
							'status' => [
								'type'    => 'string',
								'enum'    => [ 'any', 'active', 'inactive' ],
								'default' => 'any',
							],
						]
					),
					'output'      => $this->ddwcpr_object_schema(
						[
							'defaults'        => 'object',
							'earning_rules'   => 'array',
							'redeeming_rules' => 'array',
						]
					),
					'callback'    => [ $this, 'ddwcpr_list_rules' ],
				],
				'list-rewards'        => [
					'label'       => __( 'List reward coupons', 'loyaltyx-points-and-rewards-for-woocommerce' ),
					'description' => __( 'Coupons customers got by redeeming points, newest first, with the code, reward type, amount, customer, expiry and status (active, redeemed or expired). Filter by customer.', 'loyaltyx-points-and-rewards-for-woocommerce' ),
					'readonly'    => true,
					'input'       => $this->ddwcpr_input_schema(
						[
							'user_id'  => $id,
							'page'     => $page,
							'per_page' => $per_page,
						]
					),
					'output'      => $list_out( 'rewards' ),
					'callback'    => [ $this, 'ddwcpr_list_rewards' ],
				],
				'program-review'      => [
					'type'        => 'prompt',
					'label'       => __( 'Loyalty program health review', 'loyaltyx-points-and-rewards-for-woocommerce' ),
					'description' => __( 'Review how the points program is doing over a period: points liability, earning against redeeming, where points come from, rules and rewards that work or not, reward coupons left unused and the most engaged customers, ending with recommendations.', 'loyaltyx-points-and-rewards-for-woocommerce' ),
					'readonly'    => true,
					'input'       => $this->ddwcpr_input_schema(
						[
							'after'  => [
								'type'        => 'string',
								'description' => __( 'First day, Y-m-d. Defaults to 89 days ago.', 'loyaltyx-points-and-rewards-for-woocommerce' ),
							],
							'before' => [
								'type'        => 'string',
								'description' => __( 'Last day, Y-m-d. Defaults to today.', 'loyaltyx-points-and-rewards-for-woocommerce' ),
							],
						]
					),
					'output'      => $this->ddwcpr_object_schema( [ 'messages' => 'array' ] ),
					'callback'    => [ $this, 'ddwcpr_prompt_program_review' ],
				],
			];

			// The hub keeps write tools off until the owner turns them on; without the hub there is no switch, so no write tool.
			if ( class_exists( 'DDFW_MCP' ) ) {
				$abilities['adjust-points'] = [
					'label'       => __( 'Adjust a customer\'s points', 'loyaltyx-points-and-rewards-for-woocommerce' ),
					'description' => sprintf(
						/* translators: %d: maximum points per adjustment. */
						__( 'Add points to or deduct points from one customer, exactly like LoyaltyX > Manual Adjustment: a "Manual Adjustment by Admin" entry with your reason goes into their points history and they get the points adjustment email. The reason is shown to the customer. A deduction cannot take the balance below zero. At most %d points per call. Check the balance with loyaltyx-get-customer first.', 'loyaltyx-points-and-rewards-for-woocommerce' ),
						self::MAX_ADJUSTMENT
					),
					'readonly'    => false,
					'input'       => $this->ddwcpr_input_schema( $this->ddwcpr_adjust_points_schema(), [ 'user_id', 'action', 'points', 'reason' ] ),
					'output'      => $this->ddwcpr_object_schema(
						[
							'customer'         => 'object',
							'action'           => 'string',
							'points'           => 'integer',
							'previous_balance' => 'integer',
							'balance'          => 'integer',
							'entry_id'         => 'integer',
						]
					),
					'callback'    => [ $this, 'ddwcpr_adjust_points' ],
					'permission'  => [ $this, 'ddwcpr_can_write' ],
				];
			}

			/**
			 * LoyaltyX abilities for AI assistants (MCP). Add, change or remove one; names get the "loyaltyx/" prefix.
			 *
			 * @param array $abilities Ability definitions keyed by name.
			 */
			return apply_filters( 'ddwcpr_mcp_abilities', $abilities );
		}

		/**
		 * Inputs of the adjust points ability.
		 *
		 * @return array
		 */
		protected function ddwcpr_adjust_points_schema() {
			return [
				'user_id' => [
					'type'        => 'integer',
					'minimum'     => 1,
					'description' => __( 'Customer (WordPress user) ID, from loyaltyx-list-customers or loyaltyx-get-customer.', 'loyaltyx-points-and-rewards-for-woocommerce' ),
				],
				'action'  => [
					'type' => 'string',
					'enum' => [ 'add', 'deduct' ],
				],
				'points'  => [
					'type'    => 'integer',
					'minimum' => 1,
					'maximum' => self::MAX_ADJUSTMENT,
				],
				'reason'  => [
					'type'        => 'string',
					'minLength'   => 3,
					'maxLength'   => 250,
					'description' => __( 'Why the points change, for example "Goodwill for late delivery of order 1234". Saved in the points history and shown to the customer.', 'loyaltyx-points-and-rewards-for-woocommerce' ),
				],
			];
		}

		/**
		 * Input schema of an object; an empty call is allowed.
		 *
		 * @param array $properties Properties.
		 * @param array $required   Required properties.
		 * @return array
		 */
		protected function ddwcpr_input_schema( $properties, $required = [] ) {
			$schema = [
				'type'                 => 'object',
				'additionalProperties' => false,
				// An object in JSON ( {} ), so MCP clients read it as "no arguments needed".
				'default'              => (object) [],
			];

			if ( $properties ) {
				$schema['properties'] = $properties;
			}

			if ( $required ) {
				$schema['required'] = $required;
				unset( $schema['default'] );
			}

			return $schema;
		}

		/**
		 * Output schema: an object with the given top-level property types.
		 *
		 * @param array $types Property => JSON type.
		 * @return array
		 */
		protected function ddwcpr_object_schema( $types ) {
			$properties = [];

			foreach ( $types as $key => $type ) {
				$properties[ $key ] = [ 'type' => $type ];
			}

			return [
				'type'       => 'object',
				'properties' => $properties,
			];
		}

		/*
		 * ---------------------------------------------------------------------------------------------
		 * Helpers.
		 * ---------------------------------------------------------------------------------------------
		 */

		/**
		 * A Y-m-d date from input, or the fallback.
		 *
		 * @param array  $input    Input.
		 * @param string $key      Key.
		 * @param string $fallback Fallback.
		 * @return string
		 */
		protected function ddwcpr_date( $input, $key, $fallback = '' ) {
			$value = isset( $input[ $key ] ) ? (string) $input[ $key ] : '';
			$date  = \DateTime::createFromFormat( '!Y-m-d', $value );

			return $date && $date->format( 'Y-m-d' ) === $value ? $value : $fallback;
		}

		/**
		 * An error when "after" or "before" is given but is not a real day (e.g. 2026-02-31).
		 *
		 * @param array $input Input.
		 * @return \WP_Error|null
		 */
		protected function ddwcpr_check_dates( $input ) {
			foreach ( [ 'after', 'before' ] as $key ) {
				if ( ! empty( $input[ $key ] ) && ! $this->ddwcpr_date( $input, $key ) ) {
					/* translators: %s: input name. */
					return new \WP_Error( 'ddwcpr_invalid_date', sprintf( __( '%s must be a real day in Y-m-d format.', 'loyaltyx-points-and-rewards-for-woocommerce' ), $key ), [ 'status' => 400 ] );
				}
			}

			return null;
		}

		/**
		 * A date range from input: [ after, before ], before defaulting to today.
		 *
		 * @param array $input Input.
		 * @param int   $days  Days before "before" when "after" is missing.
		 * @return array|\WP_Error
		 */
		protected function ddwcpr_range( $input, $days ) {
			$invalid = $this->ddwcpr_check_dates( $input );

			if ( $invalid ) {
				return $invalid;
			}

			$before = $this->ddwcpr_date( $input, 'before', current_time( 'Y-m-d' ) );
			$after  = $this->ddwcpr_date( $input, 'after', gmdate( 'Y-m-d', strtotime( $before . ' -' . $days . ' days' ) ) );

			if ( $after > $before ) {
				return new \WP_Error( 'ddwcpr_invalid_range', __( 'The start date must be before the end date.', 'loyaltyx-points-and-rewards-for-woocommerce' ), [ 'status' => 400 ] );
			}

			return [ $after, $before ];
		}

		/**
		 * Page and per-page from input.
		 *
		 * @param array $input Input.
		 * @return array [ page, per_page ]
		 */
		protected function ddwcpr_paging( $input ) {
			return [
				max( 1, isset( $input['page'] ) ? absint( $input['page'] ) : 1 ),
				min( 100, max( 1, isset( $input['per_page'] ) ? absint( $input['per_page'] ) : 20 ) ),
			];
		}

		/**
		 * List response with paging numbers.
		 *
		 * @param string $key      List key.
		 * @param array  $items    Items.
		 * @param int    $total    Total items.
		 * @param int    $page     Page.
		 * @param int    $per_page Per page.
		 * @return array
		 */
		protected function ddwcpr_list_response( $key, $items, $total, $page, $per_page ) {
			return [
				$key          => array_values( $items ),
				'total'       => (int) $total,
				'total_pages' => (int) ceil( $total / $per_page ),
				'page'        => (int) $page,
			];
		}

		/**
		 * Plain-text label of an event, rule type or status (the plugin's labels are HTML-escaped).
		 *
		 * @param string $key Key.
		 * @return string
		 */
		protected function ddwcpr_label( $key ) {
			return html_entity_decode( (string) ddwcpr_get_translation( $key ), ENT_QUOTES, 'UTF-8' );
		}

		/**
		 * Price rounded to the store decimals.
		 *
		 * @param mixed $amount Amount.
		 * @return float
		 */
		protected function ddwcpr_round( $amount ) {
			return round( (float) $amount, wc_get_price_decimals() );
		}

		/**
		 * The global redeeming rate as the store applies it: [ points, money ], each falling back to 1 when empty.
		 *
		 * @return array
		 */
		protected function ddwcpr_redeeming_rate() {
			$points = absint( $this->ddwcpr_configuration['points_redeeming_value'] );
			$amount = (float) $this->ddwcpr_configuration['points_redeeming_amount'];

			// Same fallback as the points conversion at checkout.
			return [ $points ? $points : 1, $amount > 0 ? $amount : 1.0 ];
		}

		/**
		 * What a number of points is worth at the global redeeming rate.
		 *
		 * @param int $points Points.
		 * @return float
		 */
		protected function ddwcpr_points_value( $points ) {
			list( $rate_points, $rate_amount ) = $this->ddwcpr_redeeming_rate();

			return $this->ddwcpr_round( $points * $rate_amount / $rate_points );
		}

		/**
		 * User display name.
		 *
		 * @param int $user_id User ID.
		 * @return string
		 */
		protected function ddwcpr_user_name( $user_id ) {
			$user = $user_id ? get_userdata( $user_id ) : false;

			return $user ? $user->display_name : ( $user_id ? '#' . $user_id : '' );
		}

		/**
		 * Points redeemed by a customer, counted like the dashboard (no expiry, no order reversals).
		 *
		 * @param int $user_id User ID.
		 * @return int
		 */
		protected function ddwcpr_user_redeemed_points( $user_id ) {
			global $wpdb;

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin table, same filter as the dashboard's "Points Redeemed".
			return absint( $wpdb->get_var( $wpdb->prepare( "SELECT SUM(points) FROM {$wpdb->ddwcpr_points_log} WHERE user_id = %d AND points < 0 AND event NOT IN ('points_expired') AND event NOT LIKE %s", $user_id, 'order\_%' ) ) );
		}

		/**
		 * Find a customer by user_id or email.
		 *
		 * @param array $input Input.
		 * @return \WP_User|\WP_Error
		 */
		protected function ddwcpr_find_customer( $input ) {
			$user = false;

			if ( ! empty( $input['user_id'] ) ) {
				$user = get_userdata( absint( $input['user_id'] ) );
			} elseif ( ! empty( $input['email'] ) ) {
				$user = get_user_by( 'email', sanitize_email( $input['email'] ) );
			} else {
				return new \WP_Error( 'ddwcpr_missing_customer', __( 'Give user_id or email.', 'loyaltyx-points-and-rewards-for-woocommerce' ), [ 'status' => 400 ] );
			}

			if ( ! $user ) {
				return new \WP_Error( 'ddwcpr_customer_not_found', __( 'Customer not found. Use loyaltyx-list-customers to find the ID.', 'loyaltyx-points-and-rewards-for-woocommerce' ), [ 'status' => 404 ] );
			}

			return $user;
		}

		/**
		 * A customer with their points, as on LoyaltyX > Users.
		 *
		 * @param int    $user_id User ID.
		 * @param string $name    Display name.
		 * @param string $email   Email.
		 * @return array
		 */
		protected function ddwcpr_customer_row( $user_id, $name, $email ) {
			$point_helper = new DDWCPR_Point_Helper( $this->ddwcpr_configuration );
			$rank_helper  = new DDWCPR_Rank_Helper( $this->ddwcpr_configuration );

			return [
				'id'      => (int) $user_id,
				'name'    => $name,
				'email'   => $email,
				'balance' => $point_helper->ddwcpr_get_user_available_points( $user_id ),
				'earned'  => $point_helper->ddwcpr_get_user_earned_points( $user_id ),
				'rank'    => $rank_helper->ddwcpr_get_user_rank( $user_id ),
			];
		}

		/**
		 * A points ledger row.
		 *
		 * @param array $row Ledger row.
		 * @return array
		 */
		protected function ddwcpr_entry_row( $row ) {
			$related_id   = (int) $row['related_id'];
			$related_type = '';

			// Same lookup as the Logs screen: reviews point to a product, everything else to an order or a coupon.
			if ( $related_id ) {
				if ( 'review_submission' === $row['event'] ) {
					$related_type = 'product';
				} elseif ( wc_get_order( $related_id ) ) {
					$related_type = 'order';
				} elseif ( 'shop_coupon' === get_post_type( $related_id ) ) {
					$related_type = 'coupon';
				}
			}

			return [
				'id'            => (int) $row['id'],
				'date'          => $row['date'],
				'customer_id'   => (int) $row['user_id'],
				'customer_name' => $this->ddwcpr_user_name( (int) $row['user_id'] ),
				'event'         => $row['event'],
				'event_label'   => $this->ddwcpr_label( $row['event'] ),
				'points'        => (int) $row['points'],
				'description'   => (string) $row['description'],
				'related_type'  => $related_type,
				'related_id'    => $related_type ? $related_id : 0,
			];
		}

		/**
		 * Points ledger rows through the plugin's log helper.
		 *
		 * @param array $args Log helper arguments.
		 * @return array [ rows, total ]
		 */
		protected function ddwcpr_get_entries( $args ) {
			$log_helper = new DDWCPR_Log_Helper( $this->ddwcpr_configuration );

			return [
				array_map( [ $this, 'ddwcpr_entry_row' ], (array) $log_helper->ddwcpr_get_logs( $args ) ),
				$log_helper->ddwcpr_get_logs_count( $args ),
			];
		}

		/**
		 * Settings that are safe to show (never the purchase code, emails or styling).
		 *
		 * @return array
		 */
		protected function ddwcpr_settings_summary() {
			$config = $this->ddwcpr_configuration;
			$rate   = $this->ddwcpr_redeeming_rate();
			$yes    = function ( $key ) use ( $config ) {
				return ! empty( $config[ $key ] ) && 'no' !== $config[ $key ];
			};

			return [
				'enabled'             => $yes( 'enabled' ),
				'points_label'        => $config['points_plural_label'],
				'award_on_statuses'   => array_map( 'wc_get_order_status_name', (array) $config['award_order_status'] ),
				'revoke_on_statuses'  => array_map( 'wc_get_order_status_name', (array) $config['revoke_order_status'] ),
				'earning'             => [
					'points'                  => (float) $config['points_earning_value'],
					'per_amount_spent'        => (float) $config['points_earning_per_amount'],
					'include_taxes'           => $yes( 'points_earning_include_taxes_enabled' ),
					'include_shipping'        => $yes( 'points_earning_include_shipping_enabled' ),
					'exclude_coupon_discount' => $yes( 'points_earning_exclude_coupon_enabled' ),
					'exclude_sale_products'   => $yes( 'points_earning_exclude_sale_products_enabled' ),
					'rounding'                => $config['points_earning_rounding'],
					'excluded_product_ids'    => array_map( 'intval', (array) $config['points_earning_excluded_products'] ),
					'excluded_category_ids'   => array_map( 'intval', (array) $config['points_earning_excluded_categories'] ),
				],
				'redeeming'           => [
					'points'                => $rate[0],
					'worth_amount'          => $rate[1],
					'minimum_points'        => (int) $config['points_redeeming_min_points'],
					'maximum_points'        => (int) $config['points_redeeming_max_points'], // 0: no limit.
					'exclude_sale_products' => $yes( 'points_redeeming_exclude_sale_products_enabled' ),
					'excluded_product_ids'  => array_map( 'intval', (array) $config['points_redeeming_excluded_products'] ),
					'excluded_category_ids' => array_map( 'intval', (array) $config['points_redeeming_excluded_categories'] ),
				],
				'my_account_menu'     => $yes( 'my_account_enabled' ),
				'rewards_widget'      => $yes( 'widget_enabled' ),
				'messages_for_guests' => $yes( 'show_messages_to_guest_users' ),
			];
		}

		/*
		 * ---------------------------------------------------------------------------------------------
		 * Abilities.
		 * ---------------------------------------------------------------------------------------------
		 */

		/**
		 * Program at a glance.
		 *
		 * @return array
		 */
		public function ddwcpr_program_overview() {
			global $wpdb;

			$dashboard_helper = new DDWCPR_Dashboard_Helper( $this->ddwcpr_configuration );
			$rule_helper      = new DDWCPR_Rule_Helper( $this->ddwcpr_configuration );

			$to          = current_time( 'Y-m-d' );
			$from        = gmdate( 'Y-m-d', strtotime( $to . ' -29 days' ) );
			$issued      = $dashboard_helper->get_total_points_issued( $from, $to );
			$redeemed    = $dashboard_helper->get_total_points_redeemed( $from, $to );
			$discount    = $dashboard_helper->get_total_discount_value( $from, $to );
			$outstanding = $dashboard_helper->get_outstanding_points( $from, $to );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin table.
			$holders = (int) $wpdb->get_var( "SELECT COUNT(*) FROM ( SELECT log.user_id FROM {$wpdb->ddwcpr_points_log} AS log INNER JOIN {$wpdb->users} AS users ON users.ID = log.user_id GROUP BY log.user_id HAVING SUM(log.points) > 0 ) AS holders" );

			$top = [];

			foreach ( (array) $dashboard_helper->get_top_customers_by_points( 5 ) as $row ) {
				$top[] = [
					'id'      => (int) $row['ID'],
					'name'    => $row['display_name'],
					'balance' => (int) $row['current_balance'],
				];
			}

			return [
				'currency'      => get_woocommerce_currency(),
				'program'       => $this->ddwcpr_settings_summary() + [
					'active_earning_rules'   => $rule_helper->ddwcpr_get_earning_rules_count( [ 'status' => 'active' ] ),
					'active_redeeming_rules' => $rule_helper->ddwcpr_get_redeeming_rules_count( [ 'status' => 'active' ] ),
				],
				'points'        => [
					'outstanding'           => (int) $outstanding['value'],
					'outstanding_value'     => $this->ddwcpr_points_value( (int) $outstanding['value'] ),
					'customers_with_points' => $holders,
					'unused_reward_coupons' => (int) $dashboard_helper->get_active_coupons_count()['value'],
				],
				'last_30_days'  => [
					'from'                     => $from,
					'to'                       => $to,
					'issued'                   => (int) $issued['value'],
					'issued_previous'          => (int) $issued['previous'],
					'issued_change_pct'        => $issued['change'],
					'redeemed'                 => (int) $redeemed['value'],
					'redeemed_previous'        => (int) $redeemed['previous'],
					'redeemed_change_pct'      => $redeemed['change'],
					'reward_discount'          => $this->ddwcpr_round( $discount['value'] ),
					'reward_discount_previous' => $this->ddwcpr_round( $discount['previous'] ),
				],
				'top_customers' => $top,
			];
		}

		/**
		 * Points earned and redeemed over a period.
		 *
		 * @param array $input Input.
		 * @return array|\WP_Error
		 */
		public function ddwcpr_points_report( $input = [] ) {
			global $wpdb;

			$input = (array) $input;
			$range = $this->ddwcpr_range( $input, 29 );

			if ( is_wp_error( $range ) ) {
				return $range;
			}

			list( $after, $before ) = $range;

			$dashboard_helper = new DDWCPR_Dashboard_Helper( $this->ddwcpr_configuration );
			$issued           = $dashboard_helper->get_total_points_issued( $after, $before );
			$redeemed         = $dashboard_helper->get_total_points_redeemed( $after, $before );
			$discount         = $dashboard_helper->get_total_discount_value( $after, $before );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin table; the dashboard has no per-source totals for removed points.
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT event, COUNT(*) AS entries, SUM(CASE WHEN points > 0 THEN points ELSE 0 END) AS added, SUM(CASE WHEN points < 0 THEN -points ELSE 0 END) AS removed FROM {$wpdb->ddwcpr_points_log} WHERE DATE(date) BETWEEN %s AND %s GROUP BY event ORDER BY added DESC, removed DESC", $after, $before ), ARRAY_A );

			$by_source = [];
			$net       = 0;

			foreach ( (array) $rows as $row ) {
				$net        += (int) $row['added'] - (int) $row['removed'];
				$by_source[] = [
					'event'   => $row['event'],
					'label'   => $this->ddwcpr_label( $row['event'] ),
					'entries' => (int) $row['entries'],
					'added'   => (int) $row['added'],
					'removed' => (int) $row['removed'],
				];
			}

			$series = array_map(
				function ( $row ) {
					return [
						'period'  => $row['date'],
						'added'   => (int) $row['earned'],
						'removed' => (int) $row['redeemed'],
					];
				},
				(array) $dashboard_helper->get_chart_data_with_grouping( $after, $before )
			);

			return [
				'period'    => [
					'after'  => $after,
					'before' => $before,
				],
				'currency'  => get_woocommerce_currency(),
				'totals'    => [
					'issued'                   => (int) $issued['value'],
					'issued_previous'          => (int) $issued['previous'],
					'issued_change_pct'        => $issued['change'],
					'redeemed'                 => (int) $redeemed['value'],
					'redeemed_previous'        => (int) $redeemed['previous'],
					'redeemed_change_pct'      => $redeemed['change'],
					'net_change'               => $net,
					'reward_discount'          => $this->ddwcpr_round( $discount['value'] ),
					'reward_discount_previous' => $this->ddwcpr_round( $discount['previous'] ),
					'note'                     => __( '"redeemed" counts points spent on rewards and taken off by hand; "removed" in by_source and series also counts order refunds, cancellations and expiry.', 'loyaltyx-points-and-rewards-for-woocommerce' ),
				],
				'by_source' => $by_source,
				'series'    => $series,
			];
		}

		/**
		 * Customers with their points, as on LoyaltyX > Users.
		 *
		 * @param array $input Input.
		 * @return array
		 */
		public function ddwcpr_list_customers( $input = [] ) {
			$input = (array) $input;

			list( $page, $per_page ) = $this->ddwcpr_paging( $input );

			$args = [
				'number'  => $per_page,
				'offset'  => ( $page - 1 ) * $per_page,
				'orderby' => 'ID',
				'order'   => 'DESC',
				'fields'  => [ 'ID', 'display_name', 'user_email' ],
			];

			if ( ! empty( $input['search'] ) ) {
				$args['search']         = '*' . sanitize_text_field( $input['search'] ) . '*';
				$args['search_columns'] = [ 'user_nicename', 'user_login', 'user_email', 'display_name' ];
			}

			$args  = $this->ddwcpr_customer_query_args( $args, $input );
			$query = new \WP_User_Query( $args );
			$rows  = [];

			foreach ( $query->get_results() as $user ) {
				$rows[] = $this->ddwcpr_customer_row( (int) $user->ID, $user->display_name, $user->user_email );
			}

			return $this->ddwcpr_list_response( 'customers', $rows, $query->get_total(), $page, $per_page );
		}

		/**
		 * Extra customer list query arguments.
		 *
		 * @param array $args  Query arguments.
		 * @param array $input Input.
		 * @return array
		 */
		protected function ddwcpr_customer_query_args( $args, $input ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Hook point for the Pro build.
			return $args;
		}

		/**
		 * Top customers by balance, as on the dashboard.
		 *
		 * @param array $input Input.
		 * @return array
		 */
		public function ddwcpr_top_customers( $input = [] ) {
			$input            = (array) $input;
			$limit            = min( 100, max( 1, isset( $input['limit'] ) ? absint( $input['limit'] ) : 10 ) );
			$dashboard_helper = new DDWCPR_Dashboard_Helper( $this->ddwcpr_configuration );
			$rows             = [];

			foreach ( (array) $dashboard_helper->get_top_customers_by_points( $limit ) as $row ) {
				$rows[] = $this->ddwcpr_customer_row( (int) $row['ID'], $row['display_name'], $row['user_email'] );
			}

			return [ 'customers' => $rows ];
		}

		/**
		 * One customer's loyalty account.
		 *
		 * @param array $input Input.
		 * @return array|\WP_Error
		 */
		public function ddwcpr_get_customer( $input = [] ) {
			$input = (array) $input;
			$user  = $this->ddwcpr_find_customer( $input );

			if ( is_wp_error( $user ) ) {
				return $user;
			}

			$row           = $this->ddwcpr_customer_row( $user->ID, $user->display_name, $user->user_email );
			$reward_helper = new DDWCPR_Reward_Helper( $this->ddwcpr_configuration );
			$reward_args   = [
				'user_id'  => $user->ID,
				'per_page' => 5,
				'offset'   => 0,
			];

			list( $history ) = $this->ddwcpr_get_entries(
				[
					'user_id'  => $user->ID,
					'per_page' => 10,
					'offset'   => 0,
				]
			);

			return [
				'customer'       => [
					'id'         => $row['id'],
					'name'       => $row['name'],
					'email'      => $row['email'],
					'registered' => get_date_from_gmt( $user->user_registered ),
					'edit_url'   => admin_url( 'user-edit.php?user_id=' . $user->ID ),
				],
				'points'         => [
					'balance'       => $row['balance'],
					'balance_value' => $this->ddwcpr_points_value( $row['balance'] ),
					'currency'      => get_woocommerce_currency(),
					'earned'        => $row['earned'],
					'redeemed'      => $this->ddwcpr_user_redeemed_points( $user->ID ),
					'rank'          => $row['rank'],
				],
				'rewards'        => [
					'total'  => $reward_helper->ddwcpr_get_rewards_count( $reward_args ),
					'latest' => array_map( [ $this, 'ddwcpr_reward_row' ], (array) $reward_helper->ddwcpr_get_coupon_rewards( $reward_args ) ),
				],
				'recent_history' => $history,
			];
		}

		/**
		 * The points ledger.
		 *
		 * @param array $input Input.
		 * @return array|\WP_Error
		 */
		public function ddwcpr_list_points_history( $input = [] ) {
			$input   = (array) $input;
			$invalid = $this->ddwcpr_check_dates( $input );

			if ( $invalid ) {
				return $invalid;
			}

			$after  = $this->ddwcpr_date( $input, 'after' );
			$before = $this->ddwcpr_date( $input, 'before' );

			if ( $after && $before && $after > $before ) {
				return new \WP_Error( 'ddwcpr_invalid_range', __( 'The start date must be before the end date.', 'loyaltyx-points-and-rewards-for-woocommerce' ), [ 'status' => 400 ] );
			}

			list( $page, $per_page ) = $this->ddwcpr_paging( $input );

			$args = [
				'user_id'   => ! empty( $input['user_id'] ) ? absint( $input['user_id'] ) : '',
				'event'     => ! empty( $input['event'] ) ? sanitize_key( $input['event'] ) : '',
				// The log helper filters on both ends once either is set.
				'from_date' => $after ? $after : ( $before ? '1970-01-01' : '' ),
				'end_date'  => $before,
				'per_page'  => $per_page,
				'offset'    => ( $page - 1 ) * $per_page,
			];

			list( $entries, $total ) = $this->ddwcpr_get_entries( $args );

			return $this->ddwcpr_list_response( 'entries', $entries, $total, $page, $per_page );
		}

		/**
		 * Earning and redeeming rules.
		 *
		 * @param array $input Input.
		 * @return array
		 */
		public function ddwcpr_list_rules( $input = [] ) {
			$input       = (array) $input;
			$kind        = isset( $input['kind'] ) ? $input['kind'] : 'all';
			$status      = isset( $input['status'] ) && in_array( $input['status'], [ 'active', 'inactive' ], true ) ? $input['status'] : '';
			$rule_helper = new DDWCPR_Rule_Helper( $this->ddwcpr_configuration );
			$args        = [
				'status'   => $status,
				'orderby'  => 'priority',
				'order'    => 'ASC',
				'per_page' => 100,
				'offset'   => 0,
			];
			$response    = [
				'defaults'        => [
					'earning'   => sprintf(
						/* translators: 1: points, 2: amount, 3: currency. */
						__( '%1$s points for each %2$s %3$s spent, unless an earning rule applies.', 'loyaltyx-points-and-rewards-for-woocommerce' ),
						(float) $this->ddwcpr_configuration['points_earning_value'],
						(float) $this->ddwcpr_configuration['points_earning_per_amount'],
						get_woocommerce_currency()
					),
					'redeeming' => sprintf(
						/* translators: 1: points, 2: amount, 3: currency. */
						__( '%1$s points are worth %2$s %3$s, unless a redeeming rule applies.', 'loyaltyx-points-and-rewards-for-woocommerce' ),
						$this->ddwcpr_redeeming_rate()[0],
						$this->ddwcpr_redeeming_rate()[1],
						get_woocommerce_currency()
					),
				],
				'earning_rules'   => [],
				'redeeming_rules' => [],
			];

			if ( 'redeeming' !== $kind ) {
				$response['earning_rules'] = array_map( [ $this, 'ddwcpr_rule_row' ], (array) $rule_helper->ddwcpr_get_earning_rules( $args ) );
			}

			if ( 'earning' !== $kind ) {
				$response['redeeming_rules'] = array_map( [ $this, 'ddwcpr_rule_row' ], (array) $rule_helper->ddwcpr_get_redeeming_rules( $args ) );
			}

			return $response;
		}

		/**
		 * A rule row.
		 *
		 * @param array $rule Rule.
		 * @return array
		 */
		public function ddwcpr_rule_row( $rule ) {
			$today    = current_time( 'Y-m-d H:i:s' );
			$settings = array_filter(
				(array) maybe_unserialize( $rule['additional_data'] ),
				function ( $value ) {
					return '' !== $value && [] !== $value && null !== $value;
				}
			);

			$row = [
				'id'                 => (int) $rule['id'],
				'name'               => $rule['name'],
				'type'               => $rule['type'],
				'type_label'         => $this->ddwcpr_label( $rule['type'] ),
				'status'             => $rule['status'],
				'priority'           => (int) $rule['priority'],
				'applicable_to'      => (string) $rule['applicable_to'],
				'start_date'         => $rule['start_date'] ? $rule['start_date'] : '',
				'end_date'           => $rule['end_date'] ? $rule['end_date'] : '',
				'running_now'        => 'active' === $rule['status'] && ( empty( $rule['start_date'] ) || $rule['start_date'] <= $today ) && ( empty( $rule['end_date'] ) || $rule['end_date'] >= $today ),
				'shown_to_customers' => 'show' === $rule['show'],
				'description'        => wp_strip_all_tags( (string) $rule['description'] ),
				'settings'           => $settings,
			];

			if ( isset( $rule['sharing'] ) ) {
				$row['combinable'] = 'yes' === $rule['sharing'];
			}

			return $row;
		}

		/**
		 * Reward coupons.
		 *
		 * @param array $input Input.
		 * @return array
		 */
		public function ddwcpr_list_rewards( $input = [] ) {
			$input = (array) $input;

			list( $page, $per_page ) = $this->ddwcpr_paging( $input );

			$reward_helper = new DDWCPR_Reward_Helper( $this->ddwcpr_configuration );
			$args          = [
				'user_id'  => ! empty( $input['user_id'] ) ? absint( $input['user_id'] ) : '',
				'per_page' => $per_page,
				'offset'   => ( $page - 1 ) * $per_page,
			];

			$rewards = array_map( [ $this, 'ddwcpr_reward_row' ], (array) $reward_helper->ddwcpr_get_coupon_rewards( $args ) );

			return $this->ddwcpr_list_response( 'rewards', $rewards, $reward_helper->ddwcpr_get_rewards_count( $args ), $page, $per_page );
		}

		/**
		 * A reward coupon row, from the reward helper's row.
		 *
		 * @param array $reward Reward helper row.
		 * @return array
		 */
		public function ddwcpr_reward_row( $reward ) {
			$coupon  = new \WC_Coupon( $reward['id'] );
			$owner   = (int) get_post_field( 'post_author', $coupon->get_id() );
			$expires = $coupon->get_date_expires();
			$created = $coupon->get_date_created();

			return [
				'id'            => (int) $reward['id'],
				'code'          => $reward['code'],
				'type'          => html_entity_decode( (string) $reward['type'], ENT_QUOTES, 'UTF-8' ),
				'discount_type' => $coupon->get_discount_type(),
				'amount'        => (float) $coupon->get_amount(),
				'customer_id'   => $owner,
				'customer_name' => $this->ddwcpr_user_name( $owner ),
				'created'       => $created ? $created->date_i18n( 'Y-m-d H:i:s' ) : '',
				'expires'       => $expires ? $expires->date_i18n( 'Y-m-d H:i:s' ) : '',
				'status'        => $reward['status'],
				'edit_url'      => admin_url( 'post.php?post=' . $coupon->get_id() . '&action=edit' ),
			];
		}

		/**
		 * Add or deduct a customer's points, as LoyaltyX > Manual Adjustment does.
		 *
		 * @param array $input Input.
		 * @return array|\WP_Error
		 */
		public function ddwcpr_adjust_points( $input = [] ) {
			$input  = (array) $input;
			$user   = $this->ddwcpr_find_customer( $input );
			$action = isset( $input['action'] ) ? $input['action'] : '';
			$points = isset( $input['points'] ) ? (int) $input['points'] : 0;
			$reason = isset( $input['reason'] ) ? trim( sanitize_text_field( $input['reason'] ) ) : '';

			if ( is_wp_error( $user ) ) {
				return $user;
			}

			if ( ! in_array( $action, [ 'add', 'deduct' ], true ) ) {
				return new \WP_Error( 'ddwcpr_invalid_action', __( 'Action must be "add" or "deduct".', 'loyaltyx-points-and-rewards-for-woocommerce' ), [ 'status' => 400 ] );
			}

			if ( $points < 1 || $points > self::MAX_ADJUSTMENT ) {
				/* translators: %d: maximum points. */
				return new \WP_Error( 'ddwcpr_invalid_points', sprintf( __( 'Points must be a whole number from 1 to %d.', 'loyaltyx-points-and-rewards-for-woocommerce' ), self::MAX_ADJUSTMENT ), [ 'status' => 400 ] );
			}

			if ( mb_strlen( $reason ) < 3 || mb_strlen( $reason ) > 250 ) {
				return new \WP_Error( 'ddwcpr_invalid_reason', __( 'Give a reason of 3 to 250 characters. It is saved in the points history and shown to the customer.', 'loyaltyx-points-and-rewards-for-woocommerce' ), [ 'status' => 400 ] );
			}

			$data = $this->ddwcpr_adjustment_data( $input );

			if ( is_wp_error( $data ) ) {
				return $data;
			}

			$point_helper = new DDWCPR_Point_Helper( $this->ddwcpr_configuration );
			$previous     = $point_helper->ddwcpr_get_user_available_points( $user->ID );

			// Same checks and calls as the Manual Adjustment screen, so the ledger, emails and levels match.
			if ( 'deduct' === $action ) {
				if ( $previous < $points ) {
					/* translators: %d: current balance. */
					return new \WP_Error( 'ddwcpr_insufficient_points', sprintf( __( 'Insufficient points to deduct: the customer has %d.', 'loyaltyx-points-and-rewards-for-woocommerce' ), $previous ), [ 'status' => 409 ] );
				}

				$entry_id = $point_helper->ddwcpr_deduct_user_points(
					[
						'points'      => -$points,
						'user_id'     => $user->ID,
						'description' => $reason,
						'event'       => 'manual_adjustment',
					]
				);
			} else {
				$entry_id = $point_helper->ddwcpr_add_user_points(
					$data + [
						'points'      => $points,
						'user_id'     => $user->ID,
						'description' => $reason,
						'event'       => 'manual_adjustment',
					]
				);
			}

			if ( ! $entry_id ) {
				return new \WP_Error( 'ddwcpr_adjustment_failed', __( 'The points could not be saved. Try again or use LoyaltyX > Manual Adjustment.', 'loyaltyx-points-and-rewards-for-woocommerce' ), [ 'status' => 500 ] );
			}

			$balance = $point_helper->ddwcpr_get_user_available_points( $user->ID );

			// AI made changes leave a trail under WooCommerce > Status > Logs.
			wc_get_logger()->info(
				sprintf( 'Points of user #%1$d %2$s by %3$d (balance %4$d to %5$d, ledger entry #%6$d) by user #%7$d through MCP. Reason: %8$s', $user->ID, 'add' === $action ? 'added' : 'deducted', $points, $previous, $balance, $entry_id, get_current_user_id(), $reason ),
				[ 'source' => 'ddwcpr-mcp' ]
			);

			return [
				'customer'         => [
					'id'    => (int) $user->ID,
					'name'  => $user->display_name,
					'email' => $user->user_email,
				],
				'action'           => $action,
				'points'           => $points,
				'previous_balance' => $previous,
				'balance'          => $balance,
				'entry_id'         => (int) $entry_id,
			];
		}

		/**
		 * Extra ledger data for an adjustment.
		 *
		 * @param array $input Input.
		 * @return array|\WP_Error
		 */
		protected function ddwcpr_adjustment_data( $input ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Hook point for the Pro build.
			return [];
		}

		/**
		 * A prompt: one user message.
		 *
		 * @param string $description Description.
		 * @param string $text        Message.
		 * @return array
		 */
		protected function ddwcpr_prompt( $description, $text ) {
			return [
				'description' => $description,
				'messages'    => [
					[
						'role'    => 'user',
						'content' => [
							'type' => 'text',
							'text' => $text,
						],
					],
				],
			];
		}

		/**
		 * Program health review prompt.
		 *
		 * @param array $input Input.
		 * @return array
		 */
		public function ddwcpr_prompt_program_review( $input = [] ) {
			$input  = (array) $input;
			$before = $this->ddwcpr_date( $input, 'before', current_time( 'Y-m-d' ) );
			$after  = $this->ddwcpr_date( $input, 'after', gmdate( 'Y-m-d', strtotime( $before . ' -89 days' ) ) );

			$text = sprintf(
				/* translators: 1: first day, 2: last day, 3: tools to call, 4: what to report. */
				__(
					'Review the health of my loyalty points program from %1$s to %2$s.

Use the LoyaltyX tools:
%3$s

Then write a short review for the store owner:
%4$s
Use the store currency, round money to 2 decimals and keep it under 350 words. Stick to the numbers the tools return and say plainly when there is too little activity to judge.',
					'loyaltyx-points-and-rewards-for-woocommerce'
				),
				$after,
				$before,
				$this->ddwcpr_prompt_steps( $after, $before ),
				$this->ddwcpr_prompt_report()
			);

			return $this->ddwcpr_prompt( __( 'Loyalty program health review', 'loyaltyx-points-and-rewards-for-woocommerce' ), $text );
		}

		/**
		 * Tool steps of the health review.
		 *
		 * @param string $after  First day.
		 * @param string $before Last day.
		 * @return string
		 */
		protected function ddwcpr_prompt_steps( $after, $before ) {
			return sprintf(
				/* translators: 1: first day, 2: last day. */
				__(
					'1. loyaltyx-program-overview for the program settings, outstanding points and what they are worth.
2. loyaltyx-points-report with after %1$s and before %2$s for points issued and redeemed against the previous period, by source and over time.
3. loyaltyx-list-rules with status active for the rules that should be driving that activity.
4. loyaltyx-top-customers with limit 20, and loyaltyx-list-rewards for the latest reward coupons.',
					'loyaltyx-points-and-rewards-for-woocommerce'
				),
				$after,
				$before
			);
		}

		/**
		 * What the health review reports.
		 *
		 * @return string
		 */
		protected function ddwcpr_prompt_report() {
			return __(
				'- Headline: points issued, redeemed and the redemption rate (redeemed / issued) against the previous period, in percent.
- Liability: outstanding points and their value, and how concentrated they are in the top customers.
- Where points come from and where they go (by source), including refunds and cancellations taking points back.
- Rules that are active but produced no points in the period, and reward types nobody redeems.
- Reward coupons customers got but have not used yet.
- Up to five concrete recommendations, most valuable first.',
				'loyaltyx-points-and-rewards-for-woocommerce'
			);
		}
	}
}
