<?php
/**
 * Add Multiple Teams Admin Page
 *
 * @author      ThemeBoy
 * @category    Admin
 * @package     SportsPress/Admin
 * @version     2.7.9
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if ( ! class_exists( 'SP_Admin_Add_Multiple_Teams' ) ) :

	/**
	 * SP_Admin_Add_Multiple_Teams Class
	 */
	class SP_Admin_Add_Multiple_Teams {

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

			// Get clubs/associations with league information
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
					
					// Get league information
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

			// Get all leagues for the dropdown with region and owner info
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

			include 'views/html-admin-add-multiple-teams.php';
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
			if ( ! isset( $_POST['sp_add_multiple_teams'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sp_add_multiple_teams'] ), 'sp_add_multiple_teams_action' ) ) {
				return $results;
			}

			// Check permissions
			if ( ! current_user_can( 'edit_sp_teams' ) ) {
				$results['errors'][] = esc_attr__( 'You do not have permission to create teams.', 'sportspress' );
				return $results;
			}

			// Get region
			$region_id = isset( $_POST['sp_region'] ) ? absint( $_POST['sp_region'] ) : 0;
			if ( ! $region_id || ! taxonomy_exists( 'sp_region' ) ) {
				$results['errors'][] = esc_attr__( 'Please select a region.', 'sportspress' );
				return $results;
			}

			// Get club/association
			$club_id = isset( $_POST['sp_club_id'] ) ? absint( $_POST['sp_club_id'] ) : 0;
			if ( ! $club_id ) {
				$results['errors'][] = esc_attr__( 'Please select a club or association.', 'sportspress' );
				return $results;
			}

			// Get league (optional - can be set manually or from club/association)
			$league_id = isset( $_POST['sp_league_id'] ) ? absint( $_POST['sp_league_id'] ) : 0;

			// Get team names
			$team_names = isset( $_POST['sp_team_names'] ) ? sanitize_textarea_field( wp_unslash( $_POST['sp_team_names'] ) ) : '';
			if ( empty( $team_names ) ) {
				$results['errors'][] = esc_attr__( 'Please enter at least one team name.', 'sportspress' );
				return $results;
			}

			// Split team names by line
			$team_names_array = array_filter( array_map( 'trim', explode( "\n", $team_names ) ) );
			if ( empty( $team_names_array ) ) {
				$results['errors'][] = esc_attr__( 'Please enter at least one team name.', 'sportspress' );
				return $results;
			}

			// Create teams
			$created_count = 0;
			$skipped_count = 0;

			foreach ( $team_names_array as $team_name ) {
				$team_name = trim( $team_name );
				if ( empty( $team_name ) ) {
					continue;
				}

				// Check if team already exists
				$existing = get_page_by_path( sanitize_title( $team_name ), OBJECT, 'sp_team' );
				if ( $existing ) {
					$results['errors'][] = sprintf( esc_attr__( 'Team "%s" already exists.', 'sportspress' ), esc_html( $team_name ) );
					$skipped_count++;
					continue;
				}

				// Create the team
				$team_data = array(
					'post_title'  => $team_name,
					'post_type'   => 'sp_team',
					'post_status' => 'publish',
				);

				$team_id = wp_insert_post( $team_data );

				if ( is_wp_error( $team_id ) ) {
					$results['errors'][] = sprintf( esc_attr__( 'Error creating team "%s": %s', 'sportspress' ), esc_html( $team_name ), $team_id->get_error_message() );
					continue;
				}

				if ( $team_id ) {
					// Assign region
					wp_set_post_terms( $team_id, array( $region_id ), 'sp_region' );

					// Assign club/association
					update_post_meta( $team_id, 'sp_club_id', $club_id );

					// Assign league if provided
					if ( $league_id && taxonomy_exists( 'sp_league' ) ) {
						wp_set_post_terms( $team_id, array( $league_id ), 'sp_league' );
					}

					$results['success'][] = sprintf( esc_attr__( 'Team "%s" created successfully.', 'sportspress' ), esc_html( $team_name ) );
					$created_count++;
				} else {
					$results['errors'][] = sprintf( esc_attr__( 'Error creating team "%s".', 'sportspress' ), esc_html( $team_name ) );
				}
			}

			// Add summary message
			if ( $created_count > 0 ) {
				$results['summary'] = sprintf(
					esc_attr__( 'Successfully created %d team(s).', 'sportspress' ),
					$created_count
				);
			}

			if ( $skipped_count > 0 ) {
				$results['summary'] .= ' ' . sprintf(
					esc_attr__( 'Skipped %d team(s) that already exist.', 'sportspress' ),
					$skipped_count
				);
			}

			return $results;
		}
	}

endif;
