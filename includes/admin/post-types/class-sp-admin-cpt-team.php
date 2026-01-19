<?php
/**
 * Admin functions for the teams post type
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

if ( ! class_exists( 'SP_Admin_CPT_Team' ) ) :

	/**
	 * SP_Admin_CPT_Team Class
	 */
	class SP_Admin_CPT_Team extends SP_Admin_CPT {

		/**
		 * Constructor
		 */
		public function __construct() {
			$this->type = 'sp_team';

			// Post title fields
			add_filter( 'enter_title_here', array( $this, 'enter_title_here' ), 1, 2 );

			// Admin Columns
			add_filter( 'manage_edit-sp_team_columns', array( $this, 'edit_columns' ) );
			add_action( 'manage_sp_team_posts_custom_column', array( $this, 'custom_columns' ), 2, 2 );

			// Filtering
			add_action( 'restrict_manage_posts', array( $this, 'filters' ) );

			// UX Improvements
			add_action( 'add_meta_boxes', array( $this, 'hide_empty_meta_boxes' ), 5 );
			add_action( 'edit_form_after_title', array( $this, 'add_help_text' ) );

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
			if ( $post->post_type == 'sp_team' ) {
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
					'sp_short_name'   => esc_attr__( 'Short Name', 'sportspress' ),
					'sp_abbreviation' => esc_attr__( 'Abbreviation', 'sportspress' ),
					'sp_league'       => esc_attr__( 'Leagues', 'sportspress' ),
					'sp_season'       => esc_attr__( 'Seasons', 'sportspress' ),
				),
				$existing_columns,
				array(
					'title' => esc_attr__( 'Team', 'sportspress' ),
				)
			);
			return apply_filters( 'sportspress_team_admin_columns', $columns );
		}

		/**
		 * Define our custom columns shown in admin.
		 *
		 * @param  string $column
		 */
		public function custom_columns( $column, $post_id ) {
			switch ( $column ) :
				case 'sp_icon':
					echo has_post_thumbnail( $post_id ) ? wp_kses_post( edit_post_link( get_the_post_thumbnail( $post_id, 'sportspress-fit-mini' ), '', '', $post_id ) ) : '';
					break;
				case 'sp_short_name':
					$short_name = get_post_meta( $post_id, 'sp_short_name', true );
					echo $short_name ? esc_html( $short_name ) : '&mdash;';
					break;
				case 'sp_abbreviation':
					$abbreviation = get_post_meta( $post_id, 'sp_abbreviation', true );
					echo $abbreviation ? esc_html( $abbreviation ) : '&mdash;';
					break;
				case 'sp_league':
					$terms = get_the_terms( $post_id, 'sp_league' );
					echo ( $terms && ! is_wp_error( $terms ) ) ? wp_kses_post( implode( ', ', wp_list_pluck( $terms, 'name' ) ) ) : '&mdash;';
					break;
				case 'sp_season':
					$terms = get_the_terms( $post_id, 'sp_season' );
					echo ( $terms && ! is_wp_error( $terms ) ) ? wp_kses_post( implode( ', ', wp_list_pluck( $terms, 'name' ) ) ) : '&mdash;';
					break;
			endswitch;
		}

		/**
		 * Show a category filter box
		 */
		public function filters() {
			global $typenow, $wp_query;

			if ( $typenow != 'sp_team' ) {
				return;
			}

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
		}

		/**
		 * Hide empty meta boxes on new team posts
		 */
		public function hide_empty_meta_boxes() {
			global $pagenow, $post;

			if ( ( 'post-new.php' !== $pagenow && 'post.php' !== $pagenow ) || ! $post || 'sp_team' !== $post->post_type ) {
				return;
			}

			// Remove Slug meta box
			remove_meta_box( 'slugdiv', 'sp_team', 'normal' ); // Slug

			if ( 'post-new.php' === $pagenow ) {
				// Hide Staff meta box on new posts (shows "No results found")
				remove_meta_box( 'sp_staffdiv', 'sp_team', 'normal' );

				// Hide League Tables meta box on new posts (if module is active)
				remove_meta_box( 'sp_tablesdiv', 'sp_team', 'normal' );

				// Hide Player Lists meta box on new posts (if module is active)
				remove_meta_box( 'sp_listsdiv', 'sp_team', 'normal' );
			}
		}

		/**
		 * Add contextual help text for new team creation
		 */
		public function add_help_text() {
			global $pagenow, $post;

			if ( 'post-new.php' !== $pagenow || ! $post || ! is_object( $post ) || 'sp_team' !== $post->post_type ) {
				return;
			}

			?>
			<div class="sp-team-help-notice" style="background: #f0f6fc; border-left: 4px solid #2271b1; padding: 12px; margin: 20px 0; border-radius: 4px;">
				<p style="margin: 0; color: #1d2327;">
					<strong><?php esc_html_e( 'Quick Start:', 'sportspress' ); ?></strong>
					<?php esc_html_e( 'Enter the team name, select a region, and optionally add a logo. You can add more details like leagues, seasons, and staff after saving.', 'sportspress' ); ?>
				</p>
			</div>
			<?php
		}

	}

endif;

return new SP_Admin_CPT_Team();
