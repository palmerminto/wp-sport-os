<?php
/**
 * Admin functions for the events post type
 *
 * @author      ThemeBoy
 * @category    Admin
 * @package     SportsPress/Admin/Post_Types
 * @version     2.7.23
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if ( ! class_exists( 'SP_Admin_CPT' ) ) {
	require 'class-sp-admin-cpt.php';
}

if ( ! class_exists( 'SP_Admin_CPT_Event' ) ) :

	/**
	 * SP_Admin_CPT_Event Class
	 */
	class SP_Admin_CPT_Event extends SP_Admin_CPT {

		/**
		 * Constructor
		 */
		public function __construct() {
			$this->type = 'sp_event';

			// Post title fields
			add_filter( 'enter_title_here', array( $this, 'enter_title_here' ), 1, 2 );

			// Empty data filter
			add_filter( 'wp_insert_post_empty_content', array( $this, 'wp_insert_post_empty_content' ), 99, 2 );

			// Before data updates
			add_filter( 'wp_insert_post_data', array( $this, 'wp_insert_post_data' ), 99, 2 );

			// Admin Columns
			add_filter( 'manage_edit-sp_event_columns', array( $this, 'edit_columns' ) );
			add_filter( 'manage_edit-sp_event_sortable_columns', array( $this, 'sortable_columns' ) );
			add_action( 'pre_get_posts', array( $this, 'orderby_columns' ) );
			add_action( 'manage_sp_event_posts_custom_column', array( $this, 'custom_columns' ), 2, 2 );

			// Filtering
			add_action( 'restrict_manage_posts', array( $this, 'filters' ) );
			add_filter( 'parse_query', array( $this, 'filters_query' ) );

			// Post states
			add_filter( 'display_post_states', array( $this, 'post_states' ), 10, 2 );

			// Screen layout - force single column
			add_action( 'add_meta_boxes', array( $this, 'force_single_column_layout' ), 5 );
			// Register submitdiv early - WordPress may not register it for custom post types
			add_action( 'add_meta_boxes', array( $this, 'register_publish_box' ), 1 );
			// Remove unwanted meta boxes early
			add_action( 'add_meta_boxes', array( $this, 'remove_unwanted_meta_boxes' ), 2 );
			add_action( 'add_meta_boxes', array( $this, 'reorder_meta_boxes' ), 100 );
			// Fallback: ensure submitdiv is registered after all meta boxes are added
			add_action( 'admin_head', array( $this, 'ensure_publish_box' ), 999 );
			// Debug: show registered meta boxes (remove after debugging)
			add_action( 'admin_footer', array( $this, 'debug_meta_boxes' ), 999 );
			add_filter( 'screen_layout_columns', array( $this, 'set_screen_layout_columns' ), 10, 2 );

			// Call SP_Admin_CPT constructor
			parent::__construct();
		}

		/**
		 * Change title boxes in admin.
		 *
		 * @param  string $text
		 * @param  object $post
		 * @return string
		 */
		public function enter_title_here( $text, $post ) {
			if ( $post->post_type == 'sp_event' ) {
				return esc_attr__( '(Auto)', 'sportspress' );
			}

			return $text;
		}

		/**
		 * Mark as not empty when saving event if teams are selected for auto title.
		 *
		 * @param array $maybe_empty
		 * @param array $postarr
		 * @return bool
		 */
		public function wp_insert_post_empty_content( $maybe_empty, $postarr ) {
			if ( $maybe_empty && 'sp_event' === sp_array_value( $postarr, 'post_type' ) ) :
				$teams = sp_array_value( $postarr, 'sp_team', array() );
				$teams = array_filter( $teams );
				if ( sizeof( $teams ) ) {
					return false;
				}
			endif;

			return $maybe_empty;
		}

		/**
		 * Auto-generate an event title based on the team playing if left blank.
		 *
		 * @param array $data
		 * @param array $postarr
		 * @return array
		 */
		public function wp_insert_post_data( $data, $postarr ) {
			if ( $data['post_type'] == 'sp_event' && $data['post_title'] == '' ) :

				$teams = sp_array_value( $postarr, 'sp_team', array() );
				$teams = array_filter( $teams );

				$team_names = array();
				foreach ( $teams as $team ) :
					while ( is_array( $team ) ) {
						$team = array_shift( array_filter( $team ) );
					}
					if ( $team > 0 ) {
						$team_names[] = sp_team_short_name( $team );
					}
				endforeach;

				$team_names = array_unique( $team_names );

				$reverse_teams = get_option( 'sportspress_event_reverse_teams', 'no' ) === 'yes' ? true : false;
				if ( $reverse_teams ) {
					$team_names = array_reverse( $team_names );
				}

				$title = implode( ' ' . get_option( 'sportspress_event_teams_delimiter', 'vs' ) . ' ', $team_names );

				// Add date to title if available
				$post_date = '';
				if ( ! empty( $data['post_date'] ) ) {
					$post_date = $data['post_date'];
				} elseif ( ! empty( $postarr['post_date'] ) ) {
					$post_date = $postarr['post_date'];
				} elseif ( ! empty( $postarr['aa'] ) && ! empty( $postarr['mm'] ) && ! empty( $postarr['jj'] ) ) {
					// Date from edit form
					$post_date = sprintf( '%04d-%02d-%02d', $postarr['aa'], $postarr['mm'], $postarr['jj'] );
					if ( ! empty( $postarr['hh'] ) && ! empty( $postarr['mn'] ) ) {
						$post_date .= ' ' . sprintf( '%02d:%02d', $postarr['hh'], $postarr['mn'] );
					}
				}

				if ( ! empty( $post_date ) ) {
					$date_formatted = date_i18n( get_option( 'date_format' ), strtotime( $post_date ) );
					$title = $date_formatted . ' - ' . $title;
				}

				$data['post_title'] = $title;

			endif;

			return $data;
		}

		/**
		 * Change the columns shown in admin.
		 */
		public function edit_columns( $existing_columns ) {
			unset( $existing_columns['author'], $existing_columns['comments'] );
			$columns = array_merge(
				array(
					'cb'        => '<input type="checkbox" />',
					'sp_format' => '<span class="dashicons sp-icon-calendar sp-tip" title="' . esc_attr__( 'Format', 'sportspress' ) . '"></span>',
					'title'     => null,
					'date'      => esc_attr__( 'Date', 'sportspress' ),
					'sp_time'   => esc_attr__( 'Time', 'sportspress' ),
					'sp_team'   => esc_attr__( 'Teams', 'sportspress' ),
					'sp_league' => esc_attr__( 'League', 'sportspress' ),
					'sp_season' => esc_attr__( 'Season', 'sportspress' ),
					'sp_venue'  => esc_attr__( 'Venue', 'sportspress' ),
					'sp_day'    => esc_attr__( 'Match Day', 'sportspress' ),
				),
				$existing_columns,
				array(
					'title' => esc_attr__( 'Fixture', 'sportspress' ),
				)
			);
			return apply_filters( 'sportspress_event_admin_columns', $columns );
		}

		/**
		 * Change the sortable columns in admin.
		 */
		public function sortable_columns( $columns ) {
			$columns['sp_day'] = 'sp_day';
			return $columns;
		}

		/**
		 * Define the sortable columns in admin.
		 */
		public function orderby_columns( $query ) {
			if ( ! is_admin() ) {
				return;
			}

			$orderby = $query->get( 'orderby' );

			if ( 'sp_day' == $orderby ) {
				$query->set( 'meta_key', 'sp_day' );
				$query->set( 'orderby', 'meta_value_num' );
			}
		}

		/**
		 * Define our custom columns shown in admin.
		 *
		 * @param  string $column
		 */
		public function custom_columns( $column, $post_id ) {
			switch ( $column ) :
				case 'sp_format':
					$format        = get_post_meta( $post_id, 'sp_format', true );
					$formats       = new SP_Formats();
					$event_formats = $formats->event;
					if ( array_key_exists( $format, $event_formats ) ) :
						echo '<span class="dashicons sp-icon-' . esc_attr( $format ) . ' sp-tip" title="' . esc_attr( $event_formats[ $format ] ) . '"></span>';
					endif;
					break;
				case 'sp_time':
					echo wp_kses_post( apply_filters( 'sportspress_event_time_admin', get_post_time( 'H:i', false, $post_id, true ) ) );
					break;
				case 'sp_team':
					$teams         = (array) get_post_meta( $post_id, 'sp_team', false );
					$teams         = array_filter( $teams );
					$teams         = array_unique( $teams );
					$reverse_teams = get_option( 'sportspress_event_reverse_teams', 'no' ) === 'yes' ? true : false;
					if ( $reverse_teams ) {
						$teams = array_reverse( $teams, true );
					}
					if ( empty( $teams ) ) :
						echo '&mdash;';
					else :
						$results     = get_post_meta( $post_id, 'sp_results', true );
						$main_result = get_option( 'sportspress_primary_result', null );
						echo '<input type="hidden" name="sp_post_id" value="' . esc_attr( $post_id ) . '">';
						echo '<div class="sp-results">';
						foreach ( $teams as $team_id ) :
							if ( ! $team_id ) {
								continue;
							}
							$team = get_post( $team_id );

							if ( $team ) :
								$team_results = sportspress_array_value( $results, $team_id, null );

								if ( $main_result ) :
									$team_result = sportspress_array_value( $team_results, $main_result, null );
								else :
									if ( is_array( $team_results ) ) :
										end( $team_results );
										$team_result = prev( $team_results );
										$main_result = key( $team_results );
									else :
										$team_result = null;
									endif;
								endif;

								if ( is_array( $team_results ) ) :
									unset( $team_results['outcome'] );
									$team_results = array_filter( $team_results, 'sp_filter_non_empty' );
									$team_results = implode( ' | ', $team_results );
								endif;

								echo '<a class="sp-result sp-tip" tabindex="10" title="' . esc_attr( $team_results ) . '" data-team="' . esc_attr( $team_id ) . '" href="#">' . ( esc_attr( $team_result ) == '' ? '-' : wp_kses_post( apply_filters( 'sportspress_event_team_result_admin', $team_result, $post_id, $team_id ) ) ) . '</a>';
								echo '<input type="text" tabindex="10" class="sp-edit-result hidden small-text" data-team="' . esc_attr( $team_id ) . '" data-key="' . esc_attr( $main_result ) . '" value="' . esc_attr( $team_result ) . '"> ';
								echo esc_html( $team->post_title );
								echo '<br>';
							endif;
							endforeach;
						echo '</div>';
						if ( current_user_can( 'edit_others_sp_events' ) ) {
							?>
						<div class="row-actions sp-row-actions"><span class="inline hide-if-no-js"><a href="#" class="sp-edit-results"><?php esc_html_e( 'Edit Results', 'sportspress' ); ?></a></span></div>
						<p class="inline-edit-save sp-inline-edit-save hidden">
							<a href="#inline-edit" class="button-secondary cancel alignleft"><?php esc_html_e( 'Cancel' ); ?></a>
							<a href="#inline-edit" class="button-primary save alignright"><?php esc_html_e( 'Update' ); ?></a>
						</p>
							<?php
						}
					endif;
					break;
				case 'sp_league':
					$terms = get_the_terms( $post_id, 'sp_league' );
					echo ( $terms && ! is_wp_error( $terms ) ) ? wp_kses_post( implode( ', ', wp_list_pluck( $terms, 'name' ) ) ) : '&mdash;';
					break;
				case 'sp_season':
					$terms = get_the_terms( $post_id, 'sp_season' );
					echo ( $terms && ! is_wp_error( $terms ) ) ? wp_kses_post( implode( ', ', wp_list_pluck( $terms, 'name' ) ) ) : '&mdash;';
					break;
				case 'sp_venue':
					$terms = get_the_terms( $post_id, 'sp_venue' );
					echo ( $terms && ! is_wp_error( $terms ) ) ? wp_kses_post( implode( ', ', wp_list_pluck( $terms, 'name' ) ) ) : '&mdash;';
					break;
				case 'sp_day':
					$day = get_post_meta( $post_id, 'sp_day', true );
					if ( '' === $day ) {
						$day = esc_attr__( 'Default', 'sportspress' );
					}
					echo esc_html( $day );
					break;
			endswitch;
		}

		/**
		 * Show a category filter box
		 */
		public function filters() {
			global $typenow, $wp_query;

			if ( $typenow != 'sp_event' ) {
				return;
			}

			$selected = isset( $_REQUEST['team'] ) ? sanitize_key( $_REQUEST['team'] ) : null;
			$args     = array(
				'post_type'        => 'sp_team',
				'name'             => 'team',
				'show_option_none' => esc_attr__( 'Show all teams', 'sportspress' ),
				'selected'         => $selected,
				'values'           => 'ID',
			);
			wp_dropdown_pages( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			
			$selected = isset( $_REQUEST['sp_venue'] ) ? sanitize_key( $_REQUEST['sp_venue'] ) : null;
			$args     = array(
				'show_option_all' => esc_attr__( 'Show all grounds', 'sportspress' ),
				'taxonomy'        => 'sp_venue',
				'name'            => 'sp_venue',
				'selected'        => $selected,
			);
			sp_dropdown_taxonomies( $args );

			$selected = isset( $_REQUEST['sp_league'] ) ? sanitize_key( $_REQUEST['sp_league'] ) : null;
			$args     = array(
				'show_option_all' => esc_attr__( 'Show all leagues', 'sportspress' ),
				'taxonomy'        => 'sp_league',
				'name'            => 'sp_league',
				'selected'        => $selected,
			);
			sp_dropdown_taxonomies( $args );

			$selected = isset( $_REQUEST['sp_season'] ) ? sanitize_key( $_REQUEST['sp_season'] ) : null;
			$args     = array(
				'show_option_all' => esc_attr__( 'Show all seasons', 'sportspress' ),
				'taxonomy'        => 'sp_season',
				'name'            => 'sp_season',
				'selected'        => $selected,
			);
			sp_dropdown_taxonomies( $args );

			$selected = isset( $_REQUEST['match_day'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['match_day'] ) ) : null;
			echo '<input name="match_day" type="text" class="sp-tablenav-input" placeholder="' . esc_attr__( 'Match Day', 'sportspress' ) . '" value="' . esc_attr( $selected ) . '">';

			if ( current_user_can( 'edit_others_sp_events' ) ) {
				wp_nonce_field( 'sp-save-inline-results', 'sp-inline-nonce', false );
			}
		}

		/**
		 * Filter in admin based on options
		 *
		 * @param mixed $query
		 */
		public function filters_query( $query ) {
			global $typenow, $wp_query;

			if ( $typenow == 'sp_event' ) {
				  // Avoid overriding relation operator if already set
				if ( ! isset( $query->query_vars['meta_query']['relation'] ) ) {
					$query->query_vars['meta_query']['relation'] = 'AND';
				}

				if ( ! empty( $_GET['team'] ) ) {
					$query->query_vars['meta_query'][] = array(
						'key'   => 'sp_team',
						'value' => sanitize_key( $_GET['team'] ),
					);
				}

				if ( ! empty( $_GET['match_day'] ) ) {
					$query->query_vars['meta_query'][] = array(
						'key'   => 'sp_day',
						'value' => sanitize_text_field( wp_unslash( $_GET['match_day'] ) ),
					);
				}
			}
		}

		/**
		 * Replace displayed post state for events
		 *
		 * @param array  $post_states
		 * @param object $post
		 */
		public function post_states( $post_states, $post ) {
			$status = get_post_meta( $post->ID, 'sp_status', true );

			if ( 'postponed' == $status ) {
				$post_states = array( esc_attr__( 'Postponed', 'sportspress' ) );
			} elseif ( 'cancelled' == $status ) {
				$post_states = array( esc_attr__( 'Canceled', 'sportspress' ) );
			} elseif ( 'tbd' == $status ) {
				$post_states = array( esc_attr__( 'TBD', 'sportspress' ) );
			}

			return $post_states;
		}

		/**
		 * Force single column layout for event edit screen
		 */
		public function force_single_column_layout() {
			global $pagenow, $post;

			if ( ! $post || ! is_object( $post ) || 'sp_event' !== $post->post_type ) {
				return;
			}

			if ( 'post.php' !== $pagenow && 'post-new.php' !== $pagenow ) {
				return;
			}

			// Force single column layout
			add_filter( 'get_user_option_screen_layout_sp_event', array( $this, 'force_single_column' ) );
		}

		/**
		 * Force single column layout value
		 *
		 * @return int
		 */
		public function force_single_column() {
			return 1;
		}

		/**
		 * Set screen layout columns to 1
		 *
		 * @param array  $columns
		 * @param object $screen
		 * @return array
		 */
		public function set_screen_layout_columns( $columns, $screen ) {
			if ( is_object( $screen ) && ( 'sp_event' === $screen->id || 'sp_event' === $screen->post_type ) ) {
				$columns['sp_event'] = 1;
			}
			return $columns;
		}

		/**
		 * Register publish box early - WordPress may not register it for custom post types
		 */
		public function register_publish_box() {
			global $typenow, $pagenow;
			
			// Check if we're on the event edit screen
			$screen = get_current_screen();
			$is_event_screen = false;
			
			if ( $screen && 'sp_event' === $screen->post_type ) {
				$is_event_screen = true;
			} elseif ( 'sp_event' === $typenow && in_array( $pagenow, array( 'post.php', 'post-new.php' ), true ) ) {
				$is_event_screen = true;
			}
			
			if ( ! $is_event_screen ) {
				return;
			}

			// Remove from any context first
			remove_meta_box( 'submitdiv', 'sp_event', 'side' );
			remove_meta_box( 'submitdiv', 'sp_event', 'normal' );
			remove_meta_box( 'submitdiv', 'sp_event', 'advanced' );
			
			// Register it ourselves in normal context with high priority
			// Using 'high' instead of 'core' as some WordPress versions filter 'core' priority
			if ( function_exists( 'post_submit_meta_box' ) ) {
				add_meta_box( 
					'submitdiv', 
					esc_attr__( 'Fixture', 'sportspress' ), 
					'post_submit_meta_box', 
					'sp_event', 
					'normal', 
					'high' 
				);
			}
		}

		/**
		 * Remove unwanted meta boxes early (before they're registered)
		 */
		public function remove_unwanted_meta_boxes() {
			global $typenow, $pagenow;
			
			// Check if we're on the event edit screen
			$screen = get_current_screen();
			$is_event_screen = false;
			
			if ( $screen && 'sp_event' === $screen->post_type ) {
				$is_event_screen = true;
			} elseif ( 'sp_event' === $typenow && in_array( $pagenow, array( 'post.php', 'post-new.php' ), true ) ) {
				$is_event_screen = true;
			}
			
			if ( ! $is_event_screen ) {
				return;
			}

			// Remove Specs and Video meta boxes from all contexts
			foreach ( array( 'side', 'normal', 'advanced' ) as $context ) {
				remove_meta_box( 'sp_specsdiv', 'sp_event', $context );
				remove_meta_box( 'sp_videodiv', 'sp_event', $context );
			}
		}

		/**
		 * Reorder and hide meta boxes for better UX
		 * Priority order: Event (Publish), Details, Teams, Results, Box Score
		 */
		public function reorder_meta_boxes() {
			global $typenow, $pagenow;
			
			// Check if we're on the event edit screen
			$screen = get_current_screen();
			$is_event_screen = false;
			
			if ( $screen && 'sp_event' === $screen->post_type ) {
				$is_event_screen = true;
			} elseif ( 'sp_event' === $typenow && in_array( $pagenow, array( 'post.php', 'post-new.php' ), true ) ) {
				$is_event_screen = true;
			}
			
			if ( ! $is_event_screen ) {
				return;
			}

			global $wp_meta_boxes;
			
			// Ensure submitdiv is in normal/core context (should already be from register_publish_box)
			// But move it if it's in the wrong place
			$submitdiv = null;
			$found_context = null;
			$found_priority = null;
			
			foreach ( array( 'side', 'normal', 'advanced' ) as $context ) {
				if ( isset( $wp_meta_boxes['sp_event'][ $context ] ) ) {
					foreach ( array( 'core', 'high', 'default', 'low' ) as $priority ) {
						if ( isset( $wp_meta_boxes['sp_event'][ $context ][ $priority ]['submitdiv'] ) ) {
							$submitdiv = $wp_meta_boxes['sp_event'][ $context ][ $priority ]['submitdiv'];
							$found_context = $context;
							$found_priority = $priority;
							break 2;
						}
					}
				}
			}
			
			// If found but not in normal/high, move it
			if ( $submitdiv && ( 'normal' !== $found_context || 'high' !== $found_priority ) ) {
				// Remove from wrong location
				unset( $wp_meta_boxes['sp_event'][ $found_context ][ $found_priority ]['submitdiv'] );
				
				// Add to correct location
				if ( ! isset( $wp_meta_boxes['sp_event']['normal'] ) ) {
					$wp_meta_boxes['sp_event']['normal'] = array();
				}
				if ( ! isset( $wp_meta_boxes['sp_event']['normal']['high'] ) ) {
					$wp_meta_boxes['sp_event']['normal']['high'] = array();
				}
				$submitdiv['title'] = esc_attr__( 'Fixture', 'sportspress' );
				$wp_meta_boxes['sp_event']['normal']['high']['submitdiv'] = $submitdiv;
			} elseif ( ! $submitdiv ) {
				// If not found at all, register it now
				if ( function_exists( 'post_submit_meta_box' ) ) {
					add_meta_box( 
						'submitdiv', 
						esc_attr__( 'Fixture', 'sportspress' ), 
						'post_submit_meta_box', 
						'sp_event', 
						'normal', 
						'high' 
					);
				}
			}

			// Reorder essential meta boxes to ensure correct priority order
			// Priority order: Event (core), Details (high), Teams (high), Results (high), Box Score (high)
			// WordPress orders by: core > high > default > low
			// Within same priority, order is determined by registration order
			// We'll adjust the priorities slightly to ensure correct order
			global $wp_meta_boxes;
			if ( isset( $wp_meta_boxes['sp_event']['normal'] ) ) {
				// Ensure Details comes first after Event
				if ( isset( $wp_meta_boxes['sp_event']['normal']['high']['sp_detailsdiv'] ) ) {
					$wp_meta_boxes['sp_event']['normal']['high']['sp_detailsdiv']['priority'] = 'high';
				}
				// Teams, Results, and Performance (Box Score) will follow in their registration order
			}
			
			// Hide unnecessary meta boxes
			remove_meta_box( 'sp_formatdiv', 'sp_event', 'side' );
			remove_meta_box( 'sp_modediv', 'sp_event', 'side' );
			remove_meta_box( 'sp_shortcodediv', 'sp_event', 'side' );
			remove_meta_box( 'sp_regiondiv', 'sp_event', 'side' );
			remove_meta_box( 'postimagediv', 'sp_event', 'side' ); // Featured Image
			remove_meta_box( 'postexcerpt', 'sp_event', 'normal' ); // Excerpt
			remove_meta_box( 'authordiv', 'sp_event', 'normal' ); // Author/User
			remove_meta_box( 'commentsdiv', 'sp_event', 'normal' ); // Comments
			remove_meta_box( 'commentstatusdiv', 'sp_event', 'normal' ); // Discussion
			remove_meta_box( 'trackbacksdiv', 'sp_event', 'normal' ); // Trackbacks
			remove_meta_box( 'slugdiv', 'sp_event', 'normal' ); // Slug
			remove_meta_box( 'pageparentdiv', 'sp_event', 'side' ); // Page Attributes
			
			// Hide module-specific meta boxes if they exist (remove from all contexts)
			foreach ( array( 'side', 'normal', 'advanced' ) as $context ) {
				remove_meta_box( 'sp_specsdiv', 'sp_event', $context ); // Event Specs
				remove_meta_box( 'sp_videodiv', 'sp_event', $context ); // Video
				remove_meta_box( 'sp_officialsdiv', 'sp_event', $context ); // Officials
			}
		}

		/**
		 * Render publish box (fallback if WordPress core function not available)
		 */
		public function render_publish_box( $post ) {
			post_submit_meta_box( $post );
		}

		/**
		 * Fallback: Ensure Publish box is registered after all meta boxes are added
		 * This runs in admin_head to directly manipulate the global if needed
		 */
		public function ensure_publish_box() {
			global $typenow, $pagenow;
			
			// Check if we're on the event edit screen
			$screen = get_current_screen();
			$is_event_screen = false;
			
			if ( $screen && 'sp_event' === $screen->post_type ) {
				$is_event_screen = true;
			} elseif ( 'sp_event' === $typenow && in_array( $pagenow, array( 'post.php', 'post-new.php' ), true ) ) {
				$is_event_screen = true;
			}
			
			if ( ! $is_event_screen ) {
				return;
			}

			global $wp_meta_boxes;
			
			// Check if submitdiv exists in normal context (check all priorities)
			$exists = false;
			foreach ( array( 'core', 'high', 'default', 'low' ) as $priority ) {
				if ( isset( $wp_meta_boxes['sp_event']['normal'][ $priority ]['submitdiv'] ) ) {
					$exists = true;
					break;
				}
			}
			
			// Remove unwanted meta boxes from global array
			foreach ( array( 'side', 'normal', 'advanced' ) as $context ) {
				if ( isset( $wp_meta_boxes['sp_event'][ $context ] ) ) {
					foreach ( array( 'core', 'high', 'default', 'low' ) as $priority ) {
						// Remove Specs and Video
						if ( isset( $wp_meta_boxes['sp_event'][ $context ][ $priority ]['sp_specsdiv'] ) ) {
							unset( $wp_meta_boxes['sp_event'][ $context ][ $priority ]['sp_specsdiv'] );
						}
						if ( isset( $wp_meta_boxes['sp_event'][ $context ][ $priority ]['sp_videodiv'] ) ) {
							unset( $wp_meta_boxes['sp_event'][ $context ][ $priority ]['sp_videodiv'] );
						}
					}
				}
			}
			
			// If it doesn't exist, add it directly to the global
			if ( ! $exists && function_exists( 'post_submit_meta_box' ) ) {
				// Remove from any other context first
				foreach ( array( 'side', 'normal', 'advanced' ) as $context ) {
					if ( isset( $wp_meta_boxes['sp_event'][ $context ] ) ) {
						foreach ( array( 'core', 'high', 'default', 'low' ) as $priority ) {
							if ( isset( $wp_meta_boxes['sp_event'][ $context ][ $priority ]['submitdiv'] ) ) {
								unset( $wp_meta_boxes['sp_event'][ $context ][ $priority ]['submitdiv'] );
							}
						}
					}
				}
				
				// Ensure arrays exist
				if ( ! isset( $wp_meta_boxes['sp_event'] ) ) {
					$wp_meta_boxes['sp_event'] = array();
				}
				if ( ! isset( $wp_meta_boxes['sp_event']['normal'] ) ) {
					$wp_meta_boxes['sp_event']['normal'] = array();
				}
				if ( ! isset( $wp_meta_boxes['sp_event']['normal']['high'] ) ) {
					$wp_meta_boxes['sp_event']['normal']['high'] = array();
				}
				
				// Add the meta box directly to global
				$wp_meta_boxes['sp_event']['normal']['high']['submitdiv'] = array(
					'id'       => 'submitdiv',
					'title'    => esc_attr__( 'Fixture', 'sportspress' ),
					'callback' => 'post_submit_meta_box',
					'args'     => null,
					'context'  => 'normal',
					'priority' => 'high',
				);
			}
		}

		/**
		 * Debug: Output registered meta boxes to help troubleshoot
		 * Remove this method after debugging
		 */
		public function debug_meta_boxes() {
			global $typenow, $pagenow, $wp_meta_boxes;
			
			// Only show on event edit screens
			$screen = get_current_screen();
			$is_event_screen = false;
			
			if ( $screen && 'sp_event' === $screen->post_type ) {
				$is_event_screen = true;
			} elseif ( 'sp_event' === $typenow && in_array( $pagenow, array( 'post.php', 'post-new.php' ), true ) ) {
				$is_event_screen = true;
			}
			
			if ( ! $is_event_screen ) {
				return;
			}
			
			// Only show to admins
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}
			
			?>
			<script type="text/javascript">
			console.log('=== SP_EVENT META BOXES DEBUG ===');
			console.log('Screen:', <?php echo json_encode( $screen ? $screen->id : 'null' ); ?>);
			console.log('Post Type:', <?php echo json_encode( $typenow ); ?>);
			console.log('Page:', <?php echo json_encode( $pagenow ); ?>);
			console.log('post_submit_meta_box exists:', <?php echo function_exists( 'post_submit_meta_box' ) ? 'true' : 'false'; ?>);
			
			<?php
			if ( isset( $wp_meta_boxes['sp_event'] ) ) {
				?>
				console.log('Registered Meta Boxes:', <?php echo json_encode( $wp_meta_boxes['sp_event'], JSON_PRETTY_PRINT ); ?>);
				<?php
				// Check specifically for submitdiv
				$found_submitdiv = false;
				foreach ( array( 'side', 'normal', 'advanced' ) as $context ) {
					if ( isset( $wp_meta_boxes['sp_event'][ $context ] ) ) {
						foreach ( array( 'core', 'high', 'default', 'low' ) as $priority ) {
							if ( isset( $wp_meta_boxes['sp_event'][ $context ][ $priority ]['submitdiv'] ) ) {
								$found_submitdiv = true;
								?>
								console.log('SUBMITDIV FOUND in context: <?php echo esc_js( $context ); ?>, priority: <?php echo esc_js( $priority ); ?>');
								console.log('Submitdiv details:', <?php echo json_encode( $wp_meta_boxes['sp_event'][ $context ][ $priority ]['submitdiv'], JSON_PRETTY_PRINT ); ?>);
								<?php
								break 2;
							}
						}
					}
				}
				if ( ! $found_submitdiv ) {
					?>
					console.error('SUBMITDIV NOT FOUND in registered meta boxes!');
					<?php
				}
			} else {
				?>
				console.error('No meta boxes registered for sp_event!');
				<?php
			}
			?>
			console.log('=== END DEBUG ===');
			</script>
			<?php
		}
	}

endif;

return new SP_Admin_CPT_Event();
