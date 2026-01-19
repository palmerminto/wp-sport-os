<?php
/**
 * Create Fixtures Admin Page
 *
 * @author      ThemeBoy
 * @category    Admin
 * @package     SportsPress/Admin
 * @version     2.7.9
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if ( ! class_exists( 'SP_Admin_Bulk_Create_Fixtures' ) ) :

	/**
	 * SP_Admin_Bulk_Create_Fixtures Class
	 */
	class SP_Admin_Bulk_Create_Fixtures {

		/**
		 * Output the page
		 */
		public static function output() {
			// Process form submission
			$results = self::process_form();

			// Get regions
			$regions = array();
			if ( taxonomy_exists( 'sp_region' ) ) {
				$terms = get_terms(
					array(
						'taxonomy'   => 'sp_region',
						'hide_empty' => false,
					)
				);
				if ( $terms && ! is_wp_error( $terms ) ) {
					foreach ( $terms as $term ) {
						$regions[ $term->term_id ] = $term->name;
					}
				}
			}

			// Get clubs/associations
			$clubs = array();
			$clubs_query = get_posts(
				array(
					'post_type'      => 'sp_club',
					'posts_per_page' => -1,
					'post_status'    => 'publish',
					'orderby'        => 'title',
					'order'          => 'ASC',
				)
			);
			if ( $clubs_query ) {
				foreach ( $clubs_query as $club ) {
					$club_type = get_post_meta( $club->ID, 'sp_club_type', true );
					$type_label = ( 'association' === $club_type ) ? esc_attr__( 'Association', 'sportspress' ) : esc_attr__( 'Club', 'sportspress' );
					
					// Get league information for filtering
					$league_id = 0;
					if ( 'association' === $club_type ) {
						$owns_league = get_post_meta( $club->ID, 'sp_owns_league', true );
						if ( $owns_league ) {
							$league_id = get_post_meta( $club->ID, 'sp_owned_league_id', true );
						}
					} else {
						$league_id = get_post_meta( $club->ID, 'sp_league_id', true );
					}
					
					$clubs[ $club->ID ] = array(
						'name' => $club->post_title,
						'type' => $type_label,
						'league_id' => $league_id ? absint( $league_id ) : 0,
					);
				}
			}

			// Get all leagues with region and owner info
			$leagues = array();
			if ( taxonomy_exists( 'sp_league' ) ) {
				$terms = get_terms(
					array(
						'taxonomy'   => 'sp_league',
						'hide_empty' => false,
					)
				);
				if ( $terms && ! is_wp_error( $terms ) ) {
					foreach ( $terms as $term ) {
						$region_id = get_term_meta( $term->term_id, 'sp_league_region', true );
						$is_national = get_term_meta( $term->term_id, 'sp_league_is_national', true );
						$owner_id = get_term_meta( $term->term_id, 'sp_league_owner', true );
						
						$leagues[ $term->term_id ] = array(
							'name' => $term->name,
							'region_id' => $region_id ? absint( $region_id ) : 0,
							'is_national' => $is_national ? 1 : 0,
							'owner_id' => $owner_id ? absint( $owner_id ) : 0,
						);
					}
				}
			}

			// Get all seasons
			$seasons = array();
			if ( taxonomy_exists( 'sp_season' ) ) {
				$terms = get_terms(
					array(
						'taxonomy'   => 'sp_season',
						'hide_empty' => false,
					)
				);
				if ( $terms && ! is_wp_error( $terms ) ) {
					foreach ( $terms as $term ) {
						$seasons[ $term->term_id ] = $term->name;
					}
				}
			}

			// Get all teams with region and club info for filtering
			$teams = array();
			$teams_query = get_posts(
				array(
					'post_type'      => 'sp_team',
					'posts_per_page' => -1,
					'post_status'    => 'publish',
					'orderby'        => 'title',
					'order'          => 'ASC',
				)
			);
			if ( $teams_query ) {
				foreach ( $teams_query as $team ) {
					$team_region_ids = wp_get_post_terms( $team->ID, 'sp_region', array( 'fields' => 'ids' ) );
					$team_region_id = ! empty( $team_region_ids ) ? $team_region_ids[0] : 0;
					$team_club_id = get_post_meta( $team->ID, 'sp_club_id', true );
					
					$teams[ $team->ID ] = array(
						'name' => $team->post_title,
						'region_id' => $team_region_id ? absint( $team_region_id ) : 0,
						'club_id' => $team_club_id ? absint( $team_club_id ) : 0,
					);
				}
			}

			include 'views/html-admin-bulk-create-fixtures.php';
		}

		/**
		 * Process the form submission
		 *
		 * @return array Results with success/error messages
		 */
		private static function process_form() {
			$results = array(
				'success' => array(),
				'errors'  => array(),
			);

			// Check if form was submitted
			if ( ! isset( $_POST['sp_bulk_create_fixtures'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sp_bulk_create_fixtures'] ), 'sp_bulk_create_fixtures_action' ) ) {
				return $results;
			}

			// Check permissions
			if ( ! current_user_can( 'edit_sp_events' ) ) {
				$results['errors'][] = esc_attr__( 'You do not have permission to create fixtures.', 'sportspress' );
				return $results;
			}

			// Get filter type and ID
			$filter_type = isset( $_POST['sp_team_filter_type'] ) ? sanitize_text_field( wp_unslash( $_POST['sp_team_filter_type'] ) ) : '';
			$filter_id = 0;
			if ( 'region' === $filter_type ) {
				$filter_id = isset( $_POST['sp_team_filter_region'] ) ? absint( $_POST['sp_team_filter_region'] ) : 0;
			} elseif ( 'club' === $filter_type ) {
				$filter_id = isset( $_POST['sp_team_filter_club'] ) ? absint( $_POST['sp_team_filter_club'] ) : 0;
			}

			// Get other required fields
			$league_id = isset( $_POST['sp_league'] ) ? absint( $_POST['sp_league'] ) : 0;
			$season_id = isset( $_POST['sp_season'] ) ? absint( $_POST['sp_season'] ) : 0;
			$round = isset( $_POST['sp_round'] ) ? sanitize_text_field( wp_unslash( $_POST['sp_round'] ) ) : '';
			$date = isset( $_POST['sp_date'] ) ? sanitize_text_field( wp_unslash( $_POST['sp_date'] ) ) : '';

			if ( ! $league_id ) {
				$results['errors'][] = esc_attr__( 'Please select a league.', 'sportspress' );
				return $results;
			}

			if ( ! $season_id ) {
				$results['errors'][] = esc_attr__( 'Please select a season.', 'sportspress' );
				return $results;
			}

			if ( empty( $date ) ) {
				$results['errors'][] = esc_attr__( 'Please enter a date.', 'sportspress' );
				return $results;
			}

			// Get fixture pairs from dropdowns
			$team_1_array = isset( $_POST['sp_fixture_team_1'] ) ? array_map( 'absint', wp_unslash( $_POST['sp_fixture_team_1'] ) ) : array();
			$team_2_array = isset( $_POST['sp_fixture_team_2'] ) ? array_map( 'absint', wp_unslash( $_POST['sp_fixture_team_2'] ) ) : array();
			$time_array = isset( $_POST['sp_fixture_time'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['sp_fixture_time'] ) ) : array();
			
			if ( empty( $team_1_array ) || empty( $team_2_array ) ) {
				$results['errors'][] = esc_attr__( 'Please select at least one fixture pair.', 'sportspress' );
				return $results;
			}
			
			// Validate that we have matching pairs
			$pair_count = min( count( $team_1_array ), count( $team_2_array ) );
			if ( $pair_count === 0 ) {
				$results['errors'][] = esc_attr__( 'Please select at least one fixture pair.', 'sportspress' );
				return $results;
			}

			// Create fixtures
			$created_count = 0;
			$event_limit = get_option( 'sportspress_event_teams', 2 );

			for ( $i = 0; $i < $pair_count; $i++ ) {
				$team_1_id = isset( $team_1_array[ $i ] ) ? absint( $team_1_array[ $i ] ) : 0;
				$team_2_id = isset( $team_2_array[ $i ] ) ? absint( $team_2_array[ $i ] ) : 0;
				$time = isset( $time_array[ $i ] ) ? sanitize_text_field( wp_unslash( $time_array[ $i ] ) ) : '';
				
				// Skip if either team is not selected
				if ( ! $team_1_id || ! $team_2_id ) {
					continue;
				}
				
				// Skip if both teams are the same
				if ( $team_1_id === $team_2_id ) {
					$results['errors'][] = esc_attr__( 'A fixture cannot have the same team for both sides.', 'sportspress' );
					continue;
				}
				
				// Build team IDs array
				$team_ids = array( $team_1_id, $team_2_id );
				
				// Limit to event limit
				$team_ids = array_slice( $team_ids, 0, $event_limit );

				// Create fixture title
				$event_title = implode( ' vs ', array_map( function( $id ) {
					return get_the_title( $id );
				}, $team_ids ) );
				
				// Get team names for error messages
				$team_1_name = get_the_title( $team_1_id );
				$team_2_name = get_the_title( $team_2_id );

				// Get league and season from teams if available
				$team_league_id = $league_id; // Default to form value
				$team_season_id = $season_id; // Default to form value
				
				if ( taxonomy_exists( 'sp_league' ) ) {
					// Get leagues from both teams
					$team_1_leagues = get_the_terms( $team_1_id, 'sp_league' );
					$team_2_leagues = get_the_terms( $team_2_id, 'sp_league' );
					
					$team_1_league_ids = array();
					$team_2_league_ids = array();
					
					if ( $team_1_leagues && ! is_wp_error( $team_1_leagues ) ) {
						$team_1_league_ids = wp_list_pluck( $team_1_leagues, 'term_id' );
					}
					if ( $team_2_leagues && ! is_wp_error( $team_2_leagues ) ) {
						$team_2_league_ids = wp_list_pluck( $team_2_leagues, 'term_id' );
					}
					
					// Find common league between teams, or use first team's league
					$common_leagues = array_intersect( $team_1_league_ids, $team_2_league_ids );
					if ( ! empty( $common_leagues ) ) {
						$team_league_id = reset( $common_leagues );
					} elseif ( ! empty( $team_1_league_ids ) ) {
						$team_league_id = reset( $team_1_league_ids );
					} elseif ( ! empty( $team_2_league_ids ) ) {
						$team_league_id = reset( $team_2_league_ids );
					}
				}
				
				if ( taxonomy_exists( 'sp_season' ) ) {
					// Get seasons from both teams
					$team_1_seasons = get_the_terms( $team_1_id, 'sp_season' );
					$team_2_seasons = get_the_terms( $team_2_id, 'sp_season' );
					
					$team_1_season_ids = array();
					$team_2_season_ids = array();
					
					if ( $team_1_seasons && ! is_wp_error( $team_1_seasons ) ) {
						$team_1_season_ids = wp_list_pluck( $team_1_seasons, 'term_id' );
					}
					if ( $team_2_seasons && ! is_wp_error( $team_2_seasons ) ) {
						$team_2_season_ids = wp_list_pluck( $team_2_seasons, 'term_id' );
					}
					
					// Find common season between teams, or use first team's season
					$common_seasons = array_intersect( $team_1_season_ids, $team_2_season_ids );
					if ( ! empty( $common_seasons ) ) {
						$team_season_id = reset( $common_seasons );
					} elseif ( ! empty( $team_1_season_ids ) ) {
						$team_season_id = reset( $team_1_season_ids );
					} elseif ( ! empty( $team_2_season_ids ) ) {
						$team_season_id = reset( $team_2_season_ids );
					}
				}

				// Combine date and time (time is per fixture now)
				$datetime = $date;
				if ( ! empty( $time ) ) {
					$datetime .= ' ' . $time;
				}

				// Create the fixture
				$event_data = array(
					'post_title'  => $event_title,
					'post_type'   => 'sp_event',
					'post_status' => 'publish',
					'post_date'   => date( 'Y-m-d H:i:s', strtotime( $datetime ) ),
				);

				$event_id = wp_insert_post( $event_data );

				if ( is_wp_error( $event_id ) ) {
					$results['errors'][] = sprintf( esc_attr__( 'Error creating fixture for "%s vs %s": %s', 'sportspress' ), esc_html( $team_1_name ), esc_html( $team_2_name ), $event_id->get_error_message() );
					continue;
				}

				if ( $event_id ) {
					// Assign teams
					sp_update_post_meta_recursive( $event_id, 'sp_team', $team_ids );

					// Assign league (use team's league if available, otherwise use form value)
					$final_league_id = $team_league_id ? $team_league_id : $league_id;
					if ( $final_league_id && taxonomy_exists( 'sp_league' ) ) {
						wp_set_post_terms( $event_id, array( $final_league_id ), 'sp_league' );
					}

					// Assign season (use team's season if available, otherwise use form value)
					$final_season_id = $team_season_id ? $team_season_id : $season_id;
					if ( $final_season_id && taxonomy_exists( 'sp_season' ) ) {
						wp_set_post_terms( $event_id, array( $final_season_id ), 'sp_season' );
					}

					// Assign region
					$region_ids = array();
					if ( 'region' === $filter_type && $filter_id && taxonomy_exists( 'sp_region' ) ) {
						// Direct region filter
						$region_ids[] = $filter_id;
					} elseif ( 'club' === $filter_type && $filter_id && taxonomy_exists( 'sp_region' ) ) {
						// Get region from club/association
						$club_regions = wp_get_post_terms( $filter_id, 'sp_region', array( 'fields' => 'ids' ) );
						if ( $club_regions && ! is_wp_error( $club_regions ) && ! empty( $club_regions ) ) {
							$region_ids = $club_regions;
						}
					}
					
					// Assign region(s) to event if we have any
					if ( ! empty( $region_ids ) && taxonomy_exists( 'sp_region' ) ) {
						wp_set_post_terms( $event_id, $region_ids, 'sp_region' );
					}

					// Assign round/match day if provided
					if ( ! empty( $round ) ) {
						update_post_meta( $event_id, 'sp_day', $round );
					}

					// Save filter settings
					if ( $filter_type && $filter_id ) {
						update_post_meta( $event_id, 'sp_team_filter_type', $filter_type );
						update_post_meta( $event_id, 'sp_team_filter_id', $filter_id );
					}

					// Update teams with League and Season from the form
					// Use the league and season IDs selected in the form
					foreach ( $team_ids as $team_id ) {
						if ( $league_id && taxonomy_exists( 'sp_league' ) ) {
							// Append league to team (preserve existing leagues)
							wp_set_post_terms( $team_id, array( $league_id ), 'sp_league', true );
						}
						
						if ( $season_id && taxonomy_exists( 'sp_season' ) ) {
							// Append season to team (preserve existing seasons)
							wp_set_post_terms( $team_id, array( $season_id ), 'sp_season', true );
						}
					}

					$results['success'][] = sprintf( esc_attr__( 'Fixture "%s" created successfully.', 'sportspress' ), esc_html( $event_title ) );
					$created_count++;
				} else {
					$results['errors'][] = sprintf( esc_attr__( 'Error creating fixture for "%s vs %s".', 'sportspress' ), esc_html( $team_1_name ), esc_html( $team_2_name ) );
				}
			}

			// Add summary message
			if ( $created_count > 0 ) {
				$results['summary'] = sprintf(
					esc_attr__( 'Successfully created %d fixture(s).', 'sportspress' ),
					$created_count
				);
			}

			return $results;
		}
	}

endif;
