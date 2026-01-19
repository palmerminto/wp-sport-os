<?php
/**
 * Admin functions for the clubs post type
 *
 * @author      ThemeBoy
 * @category    Admin
 * @package     SportsPress/Admin/Post_Types
 * @version     2.6
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if ( ! class_exists( 'SP_Admin_CPT' ) ) {
	require 'class-sp-admin-cpt.php';
}

if ( ! class_exists( 'SP_Admin_CPT_Club' ) ) :

	/**
	 * SP_Admin_CPT_Club Class
	 */
	class SP_Admin_CPT_Club extends SP_Admin_CPT {

		/**
		 * Constructor
		 */
		public function __construct() {
			$this->type = 'sp_club';

			// Post title fields
			add_filter( 'enter_title_here', array( $this, 'enter_title_here' ), 1, 2 );

			// Admin Columns
			add_filter( 'manage_edit-sp_club_columns', array( $this, 'edit_columns' ) );
			add_action( 'manage_sp_club_posts_custom_column', array( $this, 'custom_columns' ), 2, 2 );

			// Filtering
			add_action( 'restrict_manage_posts', array( $this, 'filters' ) );

			// Add admin styles
			add_action( 'admin_head', array( $this, 'admin_styles' ) );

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
			if ( $post->post_type == 'sp_club' ) {
				return esc_attr__( 'Name', 'sportspress' );
			}

			return $text;
		}

		/**
		 * Change the columns shown in admin.
		 */
		public function edit_columns( $existing_columns ) {
			unset( $existing_columns['author'], $existing_columns['date'] );
			$columns = array_merge(
				array(
					'cb'              => '<input type="checkbox" />',
					'sp_icon'         => '<span class="dashicons sp-icon-shield sp-tip" title="' . esc_attr__( 'Logo', 'sportspress' ) . '"></span>',
					'title'           => null,
					'sp_type'         => esc_attr__( 'Type', 'sportspress' ),
					'sp_region'       => esc_attr__( 'Region', 'sportspress' ),
					'sp_league'       => esc_attr__( 'League', 'sportspress' ),
				),
				$existing_columns,
				array(
					'title' => esc_attr__( 'Club / Association', 'sportspress' ),
				)
			);
			return apply_filters( 'sportspress_club_admin_columns', $columns );
		}

		/**
		 * Define our custom columns shown in admin.
		 *
		 * @param  string $column
		 */
		public function custom_columns( $column, $post_id ) {
			switch ( $column ) :
				case 'sp_icon':
					if ( has_post_thumbnail( $post_id ) ) {
						$thumbnail = get_the_post_thumbnail( $post_id, 'thumbnail', array( 'style' => 'max-width: 40px; max-height: 40px; width: auto; height: auto;' ) );
						echo wp_kses_post( edit_post_link( $thumbnail, '', '', $post_id ) );
					}
					break;
				case 'sp_type':
					$club_type = get_post_meta( $post_id, 'sp_club_type', true );
					if ( 'association' === $club_type ) {
						echo esc_html__( 'Association', 'sportspress' );
					} else {
						echo esc_html__( 'Club', 'sportspress' );
					}
					break;
				case 'sp_region':
					$terms = get_the_terms( $post_id, 'sp_region' );
					echo ( $terms && ! is_wp_error( $terms ) ) ? wp_kses_post( implode( ', ', wp_list_pluck( $terms, 'name' ) ) ) : '&mdash;';
					break;
				case 'sp_league':
					$club_type = get_post_meta( $post_id, 'sp_club_type', true );
					if ( 'association' === $club_type ) {
						$owns_league = get_post_meta( $post_id, 'sp_owns_league', true );
						if ( $owns_league ) {
							$league_id = get_post_meta( $post_id, 'sp_owned_league_id', true );
							if ( $league_id && taxonomy_exists( 'sp_league' ) ) {
								$term = get_term( $league_id, 'sp_league' );
								echo $term ? esc_html( $term->name ) . ' ' . esc_html__( '(Owns)', 'sportspress' ) : '&mdash;';
							} else {
								echo '&mdash;';
							}
						} else {
							echo '&mdash;';
						}
					} else {
						$league_id = get_post_meta( $post_id, 'sp_league_id', true );
						if ( $league_id && taxonomy_exists( 'sp_league' ) ) {
							$term = get_term( $league_id, 'sp_league' );
							echo $term ? esc_html( $term->name ) : '&mdash;';
						} else {
							echo '&mdash;';
						}
					}
					break;
			endswitch;
		}

		/**
		 * Show a category filter box
		 */
		public function filters() {
			global $typenow, $wp_query;

			if ( $typenow != 'sp_club' ) {
				return;
			}

			$selected = isset( $_REQUEST['sp_region'] ) ? sanitize_key( $_REQUEST['sp_region'] ) : null;
			$args     = array(
				'show_option_all' => esc_attr__( 'Show all regions', 'sportspress' ),
				'taxonomy'        => 'sp_region',
				'name'            => 'sp_region',
				'selected'        => $selected,
			);
			sp_dropdown_taxonomies( $args );
		}

		/**
		 * Add admin styles for club list
		 */
		public function admin_styles() {
			global $typenow;
			if ( 'sp_club' !== $typenow ) {
				return;
			}
			?>
			<style type="text/css">
				.wp-list-table .column-sp_icon {
					width: 60px;
				}
				.wp-list-table .column-sp_icon img {
					max-width: 40px;
					max-height: 40px;
					width: auto;
					height: auto;
					border-radius: 4px;
				}
			</style>
			<?php
		}
	}

endif;

return new SP_Admin_CPT_Club();
