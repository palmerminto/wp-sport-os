<?php
/**
 * Setup menus in WP admin.
 *
 * @author      ThemeBoy
 * @category    Admin
 * @package     SportsPress/Admin
 * @version     2.7.9
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if ( ! class_exists( 'SP_Admin_Menus' ) ) :

	/**
	 * SP_Admin_Menus Class
	 */
	class SP_Admin_Menus {

		/**
		 * Hook in tabs.
		 */
		public function __construct() {
			add_filter( 'admin_menu', array( $this, 'menu_clean' ), 5 );
			add_action( 'admin_menu', array( $this, 'admin_menu' ), 6 );
			add_action( 'admin_menu', array( $this, 'config_menu' ), 7 );
			add_action( 'admin_menu', array( $this, 'competitions_menu' ), 8 );
			add_action( 'admin_menu', array( $this, 'leagues_menu' ), 20 );
		add_action( 'admin_menu', array( $this, 'seasons_menu' ), 21 );
		add_action( 'admin_menu', array( $this, 'regions_menu' ), 22 );
		add_action( 'admin_menu', array( $this, 'add_multiple_teams_menu' ), 25 );
		add_action( 'admin_menu', array( $this, 'bulk_create_fixtures_menu' ), 26 );

			add_action( 'admin_init', array( $this, 'redirect_competitions_page' ) );
			add_action( 'admin_head', array( $this, 'menu_highlight' ) );
			add_action( 'admin_head', array( $this, 'menu_rename' ) );
			add_action( 'parent_file', array( $this, 'parent_file' ) );
			add_filter( 'menu_order', array( $this, 'menu_order' ) );
			add_filter( 'custom_menu_order', array( $this, 'custom_menu_order' ) );
			add_filter( 'sportspress_sitemap_taxonomy_post_types', array( $this, 'sitemap_taxonomy_post_types' ), 10, 2 );
		}

		/**
		 * Add menu item
		 */
		public function admin_menu() {
			global $menu;

			if ( current_user_can( 'manage_sportspress' ) ) {
				$menu[] = array( '', 'read', 'separator-sport-os', '', 'wp-menu-separator sport-os' );
			}

			$main_page = add_menu_page( esc_attr__( 'Sport OS', 'sport-os' ), esc_attr__( 'Sport OS', 'sport-os' ), 'manage_sportspress', 'sport-os', array( $this, 'settings_page' ), apply_filters( 'sport-os_menu_icon', null ), '51.5' );
		}

		/**
		 * Add menu item
		 */
		public function config_menu() {
			add_submenu_page( 'sport-os', esc_attr__( 'Configure', 'sport-os' ), esc_attr__( 'Configure', 'sport-os' ), 'manage_sportspress', 'sportspress-config', array( $this, 'config_page' ) );
		}

		/**
		 * Add Leagues menu item
		 */
		public function competitions_menu() {
			add_menu_page( esc_attr__( 'Leagues', 'sport-os' ), esc_attr__( 'Leagues', 'sport-os' ), 'manage_sportspress', 'competitions', array( $this, 'competitions_page' ), 'dashicons-awards', '51.6' );
		}

		/**
		 * Add menu item
		 */
		public function leagues_menu() {
			add_submenu_page( 'competitions', esc_attr__( 'Leagues', 'sport-os' ), esc_attr__( 'Leagues', 'sport-os' ), 'manage_sportspress', 'edit-tags.php?taxonomy=sp_league' );
		}

		/**
		 * Add menu item
		 */
		public function seasons_menu() {
			add_submenu_page( 'sport-os', esc_attr__( 'Seasons', 'sport-os' ), esc_attr__( 'Seasons', 'sport-os' ), 'manage_sportspress', 'edit-tags.php?taxonomy=sp_season' );
		}

		/**
		 * Add menu item
		 */
		public function regions_menu() {
			add_submenu_page( 'sport-os', esc_attr__( 'Regions', 'sport-os' ), esc_attr__( 'Regions', 'sport-os' ), 'manage_sportspress', 'edit-tags.php?taxonomy=sp_region' );
		}

		/**
		 * Add menu item for Add Multiple Teams
		 */
		public function add_multiple_teams_menu() {
			add_submenu_page(
				'edit.php?post_type=sp_team',
				esc_attr__( 'Add Multiple Teams', 'sportspress' ),
				esc_attr__( 'Add Multiple Teams', 'sportspress' ),
				'edit_sp_teams',
				'sp-add-multiple-teams',
				array( $this, 'add_multiple_teams_page' )
			);
		}

		/**
		 * Add menu item for Create Fixtures
		 */
		public function bulk_create_fixtures_menu() {
			add_submenu_page(
				'edit.php?post_type=sp_event',
				esc_attr__( 'Create Fixtures', 'sportspress' ),
				esc_attr__( 'Create Fixtures', 'sportspress' ),
				'edit_sp_events',
				'sp-bulk-create-fixtures',
				array( $this, 'bulk_create_fixtures_page' )
			);
		}

		/**
		 * Highlights the correct top level admin menu item for post type add screens.
		 *
		 * @access public
		 * @return void
		 */
		public function menu_highlight() {
			global $typenow;
			$screen = get_current_screen();
			if ( ! is_object( $screen ) ) {
				return;
			}
			if ( $screen->id == 'sp_role' ) {
				$this->highlight_admin_menu( 'edit.php?post_type=sp_staff', 'edit-tags.php?taxonomy=sp_role&post_type=sp_staff' );
			} elseif ( is_sp_config_type( $typenow ) ) {
				$this->highlight_admin_menu( 'sport-os', 'sportspress-config' );
			} elseif ( $typenow == 'sp_calendar' ) {
				$this->highlight_admin_menu( 'edit.php?post_type=sp_event', 'edit.php?post_type=sp_calendar' );
			} elseif ( $typenow == 'sp_table' ) {
				$this->highlight_admin_menu( 'competitions', 'edit.php?post_type=sp_table' );
			} elseif ( $typenow == 'sp_list' ) {
				$this->highlight_admin_menu( 'edit.php?post_type=sp_player', 'edit.php?post_type=sp_list' );
			} elseif ( $screen->id == 'sp_team_page_sp-add-multiple-teams' ) {
				$this->highlight_admin_menu( 'edit.php?post_type=sp_team', 'sp-add-multiple-teams' );
			} elseif ( $screen->id == 'sp_event_page_sp-bulk-create-fixtures' ) {
				$this->highlight_admin_menu( 'edit.php?post_type=sp_event', 'sp-bulk-create-fixtures' );
			}
		}

		/**
		 * Renames admin menu items.
		 *
		 * @access public
		 * @return void
		 */
		public function menu_rename() {
			global $menu, $submenu;

			if ( isset( $submenu['sport-os'] ) && isset( $submenu['sport-os'][0] ) && isset( $submenu['sport-os'][0][0] ) ) {
				$submenu['sport-os'][0][0] = esc_attr__( 'Settings', 'sport-os' );
			}
		}

		public function parent_file( $parent_file ) {
			global $current_screen;
			$taxonomy = $current_screen->taxonomy;
			$post_type = $current_screen->post_type;
			if ( $taxonomy == 'sp_league' ) {
				$parent_file = 'competitions';
			} elseif ( in_array( $taxonomy, array( 'sp_season', 'sp_region' ) ) ) {
				$parent_file = 'sport-os';
			} elseif ( $post_type == 'sp_table' ) {
				$parent_file = 'competitions';
			}
			return $parent_file;
		}

		/**
		 * Reorder the SP menu items in admin.
		 *
		 * @param mixed $menu_order
		 * @return array
		 */
		public function menu_order( $menu_order ) {
			// Initialize our custom order array
			$sportspress_menu_order = array();

			// Get the index of our custom separator
			$sportspress_separator = array_search( 'separator-sport-os', $menu_order );

			// Get index of menu items
			$sportspress_event  = array_search( 'edit.php?post_type=sp_event', $menu_order );
			$sportspress_team   = array_search( 'edit.php?post_type=sp_team', $menu_order );
			$sportspress_player = array_search( 'edit.php?post_type=sp_player', $menu_order );
			$sportspress_staff  = array_search( 'edit.php?post_type=sp_staff', $menu_order );

			// Get index of competitions menu
			$sportspress_competitions = array_search( 'competitions', $menu_order );

			// Loop through menu order and do some rearranging
			foreach ( $menu_order as $index => $item ) :

				if ( ( ( 'sport-os' ) == $item ) ) :
					$sportspress_menu_order[] = 'separator-sport-os';
					$sportspress_menu_order[] = $item;
					$sportspress_menu_order[] = 'competitions';
					$sportspress_menu_order[] = 'edit.php?post_type=sp_event';
					$sportspress_menu_order[] = 'edit.php?post_type=sp_team';
					$sportspress_menu_order[] = 'edit.php?post_type=sp_player';
					$sportspress_menu_order[] = 'edit.php?post_type=sp_staff';
					unset( $menu_order[ $sportspress_separator ] );
					unset( $menu_order[ $sportspress_event ] );
					unset( $menu_order[ $sportspress_team ] );
					unset( $menu_order[ $sportspress_player ] );
					unset( $menu_order[ $sportspress_staff ] );
					if ( $sportspress_competitions !== false ) {
						unset( $menu_order[ $sportspress_competitions ] );
					}

					// Apply to added menu items
					$menu_items = apply_filters( 'sportspress_menu_items', array() );
					foreach ( $menu_items as $menu_item ) :
						$sportspress_menu_order[] = $menu_item;
						$index                    = array_search( $menu_item, $menu_order );
						unset( $menu_order[ $index ] );
					endforeach;

				elseif ( ! in_array( $item, array( 'separator-sport-os' ) ) ) :
					$sportspress_menu_order[] = $item;
				endif;

			endforeach;

			// Return order
			return $sportspress_menu_order;
		}

		/**
		 * custom_menu_order
		 *
		 * @return bool
		 */
		public function custom_menu_order() {
			if ( ! current_user_can( 'manage_sportspress' ) ) {
				return false;
			}
			return true;
		}

		/**
		 * Clean the SP menu items in admin.
		 */
		public function menu_clean() {
			global $menu, $submenu, $current_user;

			// Find where our separator is in the menu
			foreach ( $menu as $key => $data ) :
				if ( is_array( $data ) && array_key_exists( 2, $data ) && $data[2] == 'edit.php?post_type=sp_separator' ) {
					$separator_position = $key;
				}
			endforeach;

			// Swap our separator post type with a menu separator
			if ( isset( $separator_position ) ) :
				$menu[ $separator_position ] = array( '', 'read', 'separator-sport-os', '', 'wp-menu-separator sport-os' );
			endif;

			// Remove "Leagues", "Seasons", and "Regions" links from Fixtures submenu
			if ( isset( $submenu['edit.php?post_type=sp_event'] ) ) :
				$submenu['edit.php?post_type=sp_event'] = array_filter( $submenu['edit.php?post_type=sp_event'], array( $this, 'remove_leagues' ) );
				$submenu['edit.php?post_type=sp_event'] = array_filter( $submenu['edit.php?post_type=sp_event'], array( $this, 'remove_seasons' ) );
				$submenu['edit.php?post_type=sp_event'] = array_filter( $submenu['edit.php?post_type=sp_event'], array( $this, 'remove_regions' ) );
			endif;

			// Remove "Venues", "Leagues", "Seasons", and "Regions" links from Teams submenu
			if ( isset( $submenu['edit.php?post_type=sp_team'] ) ) :
				$submenu['edit.php?post_type=sp_team'] = array_filter( $submenu['edit.php?post_type=sp_team'], array( $this, 'remove_venues' ) );
				$submenu['edit.php?post_type=sp_team'] = array_filter( $submenu['edit.php?post_type=sp_team'], array( $this, 'remove_leagues' ) );
				$submenu['edit.php?post_type=sp_team'] = array_filter( $submenu['edit.php?post_type=sp_team'], array( $this, 'remove_seasons' ) );
				$submenu['edit.php?post_type=sp_team'] = array_filter( $submenu['edit.php?post_type=sp_team'], array( $this, 'remove_league_tables' ) );
				$submenu['edit.php?post_type=sp_team'] = array_filter( $submenu['edit.php?post_type=sp_team'], array( $this, 'remove_regions' ) );
			endif;

			// Remove "Leagues", "Seasons", and "Regions" links from Players submenu
			if ( isset( $submenu['edit.php?post_type=sp_player'] ) ) :
				$submenu['edit.php?post_type=sp_player'] = array_filter( $submenu['edit.php?post_type=sp_player'], array( $this, 'remove_leagues' ) );
				$submenu['edit.php?post_type=sp_player'] = array_filter( $submenu['edit.php?post_type=sp_player'], array( $this, 'remove_seasons' ) );
				$submenu['edit.php?post_type=sp_player'] = array_filter( $submenu['edit.php?post_type=sp_player'], array( $this, 'remove_regions' ) );
			endif;

			// Remove "Leagues", "Seasons", and "Regions" links from Staff submenu
			if ( isset( $submenu['edit.php?post_type=sp_staff'] ) ) :
				$submenu['edit.php?post_type=sp_staff'] = array_filter( $submenu['edit.php?post_type=sp_staff'], array( $this, 'remove_leagues' ) );
				$submenu['edit.php?post_type=sp_staff'] = array_filter( $submenu['edit.php?post_type=sp_staff'], array( $this, 'remove_seasons' ) );
				$submenu['edit.php?post_type=sp_staff'] = array_filter( $submenu['edit.php?post_type=sp_staff'], array( $this, 'remove_regions' ) );
			endif;

			// Remove "Regions" links from Clubs & Associations submenu
			if ( isset( $submenu['edit.php?post_type=sp_club'] ) ) :
				$submenu['edit.php?post_type=sp_club'] = array_filter( $submenu['edit.php?post_type=sp_club'], array( $this, 'remove_regions' ) );
			endif;

			$user_roles = $current_user->roles;
			$user_role  = array_shift( $user_roles );

			if ( in_array( $user_role, array( 'sp_player', 'sp_staff', 'sp_event_manager', 'sp_team_manager' ) ) ) :
				remove_menu_page( 'upload.php' );
				remove_menu_page( 'edit-comments.php' );
				remove_menu_page( 'tools.php' );
			endif;
		}

		/**
		 * Init the config page
		 */
		public function config_page() {
			include 'views/html-admin-config.php';
		}

		/**
		 * Redirect competitions page to leagues (runs early to avoid headers error)
		 */
		public function redirect_competitions_page() {
			if ( isset( $_GET['page'] ) && $_GET['page'] === 'competitions' ) {
				wp_safe_redirect( admin_url( 'edit-tags.php?taxonomy=sp_league' ) );
				exit;
			}
		}

		/**
		 * Init the competitions page
		 */
		public function competitions_page() {
			// This should not be reached due to redirect_competitions_page, but kept as fallback
			wp_safe_redirect( admin_url( 'edit-tags.php?taxonomy=sp_league' ) );
			exit;
		}

		/**
		 * Init the settings page
		 */
		public function settings_page() {
			include_once 'class-sp-admin-settings.php';
			SP_Admin_Settings::output();
		}

		/**
		 * Init the Add Multiple Teams page
		 */
		public function add_multiple_teams_page() {
			include_once 'class-sp-admin-add-multiple-teams.php';
			SP_Admin_Add_Multiple_Teams::output();
		}

		/**
		 * Init the Create Fixtures page
		 */
		public function bulk_create_fixtures_page() {
			include_once 'class-sp-admin-bulk-create-fixtures.php';
			SP_Admin_Bulk_Create_Fixtures::output();
		}

		public function remove_add_new( $arr = array() ) {
			return $arr[0] != esc_attr__( 'Add New', 'sport-os' );
		}

		public function remove_leagues( $arr = array() ) {
			return $arr[0] != esc_attr__( 'Leagues', 'sport-os' );
		}

		public function remove_positions( $arr = array() ) {
			return $arr[0] != esc_attr__( 'Positions', 'sport-os' );
		}

		public function remove_seasons( $arr = array() ) {
			return $arr[0] != esc_attr__( 'Seasons', 'sport-os' );
		}

		public function remove_regions( $arr = array() ) {
			return $arr[0] != esc_attr__( 'Regions', 'sportspress' ) && $arr[0] != esc_attr__( 'Regions', 'sport-os' );
		}

		public function remove_venues( $arr = array() ) {
			return $arr[0] != esc_attr__( 'Venues', 'sport-os' );
		}

		public function remove_league_tables( $arr = array() ) {
			return $arr[0] != esc_attr__( 'League Tables', 'sportspress' );
		}

		public static function highlight_admin_menu( $p = 'sport-os', $s = 'sport-os' ) {
			global $parent_file, $submenu_file;
			$parent_file  = $p;
			$submenu_file = $s;
		}

		public static function sitemap_taxonomy_post_types( $post_types = array(), $taxonomy = 'sp_venue' ) {
			$post_types = array_intersect( $post_types, sp_primary_post_types() );
			// Remove teams from venues taxonomy post type array
			if ( $taxonomy === 'sp_venue' && ( $key = array_search( 'sp_team', $post_types ) ) !== false ) :
				unset( $post_types[ $key ] );
			endif;

			return $post_types;
		}
	}

endif;

return new SP_Admin_Menus();
