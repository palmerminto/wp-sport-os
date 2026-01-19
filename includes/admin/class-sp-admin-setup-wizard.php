<?php
/**
 * Setup Wizard Class
 *
 * Takes new users through some basic steps to setup their club website.
 *
 * Adapted from code in WooCommerce (Copyright (c) 2017, Automattic).
 *
 * @author      WooThemes
 * @category    Admin
 * @package     SportsPress/Admin
 * @version     2.7.13
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SP_Admin_Setup_Wizard class.
 */
class SP_Admin_Setup_Wizard {

	/** @var string Current Step */
	private $step = '';

	/** @var array Steps for the setup wizard */
	private $steps = array();

	/** @var array Tweets user can optionally send after install */
	private $tweets = array(
		'Someone give me a high five, I just set up a new sports data website with #SportsPress and #WordPress!',
	);

	/**
	 * Hook in tabs.
	 */
	public function __construct() {
		if ( apply_filters( 'sportspress_enable_setup_wizard', true ) && current_user_can( 'manage_sportspress' ) ) {
			add_action( 'admin_menu', array( $this, 'admin_menus' ) );
			add_action( 'admin_init', array( $this, 'setup_wizard' ) );
		}
	}

	/**
	 * Add admin menus/screens.
	 */
	public function admin_menus() {
		add_dashboard_page( '', '', 'manage_options', 'sp-setup', '' );
	}

	/**
	 * Show the setup wizard.
	 */
	public function setup_wizard() {
		if ( empty( $_GET['page'] ) || 'sp-setup' !== $_GET['page'] ) {
			return;
		}
		$this->steps = array(
			'introduction'  => array(
				'name'    => esc_attr__( 'Introduction', 'sportspress' ),
				'view'    => array( $this, 'sp_setup_introduction' ),
				'handler' => '',
			),
			'basics'        => array(
				'name'    => esc_attr__( 'Basic Setup', 'sportspress' ),
				'view'    => array( $this, 'sp_setup_basics' ),
				'handler' => array( $this, 'sp_setup_basics_save' ),
			),
			'teams'         => array(
				'name'    => esc_attr__( 'Teams', 'sportspress' ),
				'view'    => array( $this, 'sp_setup_teams' ),
				'handler' => array( $this, 'sp_setup_teams_save' ),
			),
			'players_staff' => array(
				'name'    => esc_attr__( 'Players', 'sportspress' ) . ' &amp; ' . esc_attr__( 'Staff', 'sportspress' ),
				'view'    => array( $this, 'sp_setup_players_staff' ),
				'handler' => array( $this, 'sp_setup_players_staff_save' ),
			),
			'venue'         => array(
				'name'    => esc_attr__( 'Venue', 'sportspress' ),
				'view'    => array( $this, 'sp_setup_venue' ),
				'handler' => array( $this, 'sp_setup_venue_save' ),
			),
			'pages'         => array(
				'name'    => esc_attr__( 'Pages', 'sportspress' ),
				'view'    => array( $this, 'sp_setup_pages' ),
				'handler' => array( $this, 'sp_setup_pages_save' ),
			),
			'next_steps'    => array(
				'name'    => esc_attr__( 'Ready!', 'sportspress' ),
				'view'    => array( $this, 'sp_setup_ready' ),
				'handler' => '',
			),
		);
		$this->step  = isset( $_GET['step'] ) ? sanitize_key( $_GET['step'] ) : current( array_keys( $this->steps ) );
		$suffix      = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';

		wp_enqueue_style( 'jquery-chosen', SP()->plugin_url() . '/assets/css/chosen.css', array(), '1.1.0' );
		wp_enqueue_style( 'sportspress-admin', SP()->plugin_url() . '/assets/css/admin.css', array(), SP_VERSION );
		wp_enqueue_style( 'sportspress-setup', SP()->plugin_url() . '/assets/css/setup.css', array( 'dashicons', 'install' ), SP_VERSION );

		wp_enqueue_script( 'chosen', SP()->plugin_url() . '/assets/js/chosen.jquery.min.js', array( 'jquery' ), '1.1.0', true );
		wp_enqueue_script( 'jquery-tiptip', SP()->plugin_url() . '/assets/js/jquery.tipTip.min.js', array( 'jquery' ), '1.3', true );
		wp_enqueue_script( 'jquery-ui-sortable' );
		wp_enqueue_script( 'sportspress-setup', SP()->plugin_url() . '/assets/js/admin/sportspress-setup.js', array( 'jquery', 'chosen', 'jquery-tiptip', 'jquery-ui-sortable' ), SP_VERSION, true );

		do_action( 'sp_setup_geocoder_scripts' );

		$strings = apply_filters(
			'sportspress_localized_strings',
			array(
				'none'        => esc_attr__( 'None', 'sportspress' ),
				'remove_text' => esc_attr__( '&mdash; Remove &mdash;', 'sportspress' ),
			)
		);

		// Localize scripts
		wp_localize_script( 'sportspress-setup', 'localized_strings', $strings );

		if ( ! empty( $_POST['save_step'] ) && isset( $this->steps[ $this->step ]['handler'] ) ) {
			call_user_func( $this->steps[ $this->step ]['handler'] );
		}

		ob_start();
		$this->setup_wizard_header();
		$this->setup_wizard_steps();
		$this->setup_wizard_content();
		$this->setup_wizard_footer();
		exit;
	}

	public function get_next_step_link() {
		$keys = array_keys( $this->steps );
		return add_query_arg( 'step', $keys[ array_search( $this->step, array_keys( $this->steps ) ) + 1 ] );
	}

	/**
	 * Setup Wizard Header.
	 */
	public function setup_wizard_header() {
		?>
	<!DOCTYPE html>
	<html <?php language_attributes(); ?>>
	<head>
	  <meta name="viewport" content="width=device-width" />
	  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	  <title><?php esc_html_e( 'SportsPress', 'sportspress' ); ?> &rsaquo; <?php echo esc_html( $this->steps[ $this->step ]['name'] ); ?></title>
		<?php do_action( 'admin_print_styles' ); ?>
	</head>
	<body class="sp-setup wp-core-ui">
	  <h1 id="sp-logo"><?php echo wp_kses_post( apply_filters( 'sportspress_logo', '<img src="' . plugin_dir_url( SP_PLUGIN_FILE ) . 'assets/images/modules/sportspress' . ( class_exists( 'SportsPress_Pro' ) ? '-pro' : '' ) . '.png" alt="' . esc_attr__( 'SportsPress', 'sportspress' ) . '">' ) ); ?></h1>
		<?php
	}

	/**
	 * Setup Wizard Footer.
	 */
	public function setup_wizard_footer() {
		?>
		<?php if ( 'next_steps' === $this->step ) : ?>
		<p class="sp-return-to-dashboard"><a href="<?php echo esc_url( admin_url( 'index.php?page=sp-about' ) ); ?>"><?php esc_html_e( 'Return to the WordPress Dashboard', 'sportspress' ); ?></a></p>
	  <?php endif; ?>
		<?php 
		// Output scripts manually for standalone HTML page
		// wp_print_scripts() and do_items() don't work in standalone HTML, so we output script tags directly
		global $wp_scripts;
		if ( ! ( $wp_scripts instanceof WP_Scripts ) ) {
			$wp_scripts = new WP_Scripts();
		}
		
		// Get script URLs and output them in dependency order
		$scripts_to_load = array( 'jquery', 'chosen', 'jquery-tiptip', 'jquery-ui-sortable', 'sportspress-setup' );
		
		foreach ( $scripts_to_load as $handle ) {
			$script = $wp_scripts->query( $handle );
			if ( $script ) {
				$src = $script->src;
				// Handle relative URLs
				if ( ! preg_match( '|^(https?:)?//|', $src ) && ! preg_match( '|^/|', $src ) ) {
					$src = $wp_scripts->base_url . $src;
				} elseif ( ! preg_match( '|^(https?:)?//|', $src ) ) {
					$src = home_url( $src );
				}
				$ver = $script->ver ? $script->ver : get_bloginfo( 'version' );
				echo '<script type="text/javascript" src="' . esc_url( $src ) . '?ver=' . esc_attr( $ver ) . '"></script>' . "\n";
			}
		}
		
		// Output localized data for sportspress-setup
		if ( wp_script_is( 'sportspress-setup', 'enqueued' ) || wp_script_is( 'sportspress-setup', 'registered' ) ) {
			$strings = apply_filters(
				'sportspress_localized_strings',
				array(
					'none'        => esc_attr__( 'None', 'sportspress' ),
					'remove_text' => esc_attr__( '&mdash; Remove &mdash;', 'sportspress' ),
				)
			);
			echo '<script type="text/javascript">' . "\n";
			echo 'var localized_strings = ' . wp_json_encode( $strings ) . ';' . "\n";
			echo '</script>' . "\n";
		}
		?>
	  </body>
	</html>
		<?php
	}

	/**
	 * Output the steps.
	 */
	public function setup_wizard_steps() {
		$ouput_steps = $this->steps;
		array_shift( $ouput_steps );
		?>
	<ol class="sp-setup-steps">
		<?php foreach ( $ouput_steps as $step_key => $step ) : ?>
		<li class="
			<?php
			if ( $step_key === $this->step ) {
				echo 'active';
			} elseif ( array_search( $this->step, array_keys( $this->steps ) ) > array_search( $step_key, array_keys( $this->steps ) ) ) {
				echo 'done';
			}
			?>
		"><?php echo esc_html( $step['name'] ); ?></li>
	  <?php endforeach; ?>
	</ol>
		<?php
	}

	/**
	 * Output the content for the current step.
	 */
	public function setup_wizard_content() {
		echo '<div class="sp-setup-content">';
		call_user_func( $this->steps[ $this->step ]['view'] );
		echo '</div>';
	}

	/**
	 * Introduction Step.
	 */
	public function sp_setup_introduction() {
		?>
	<h1><?php esc_html_e( 'Welcome to SportsPress', 'sportspress' ); ?></h1>
	<p><?php echo wp_kses_post( __( 'Thank you for choosing SportsPress to power your sports website! This quick setup wizard will help you configure the basic settings. <strong>It’s completely optional and shouldn’t take longer than five minutes.</strong>', 'sportspress' ) ); ?></p>
	<p><?php esc_html_e( 'No time right now? If you don’t want to go through the wizard, you can skip and return to the WordPress dashboard. Come back anytime if you change your mind!', 'sportspress' ); ?></p>
	<p class="sp-setup-actions step">
	  <a href="<?php echo esc_url( $this->get_next_step_link() ); ?>" class="button-primary button button-large button-next"><?php esc_html_e( 'Let\'s Go!', 'sportspress' ); ?></a>
	  <a href="<?php echo esc_url( admin_url( 'index.php?page=sp-about' ) ); ?>" class="button button-large button-muted"><?php esc_html_e( 'Not right now', 'sportspress' ); ?></a>
	</p>
		<?php
	}

	/**
	 * Basic Setup.
	 */
	public function sp_setup_basics() {
		$class = 'chosen-select' . ( is_rtl() ? ' chosen-rtl' : '' );
		?>
	<h1><?php esc_html_e( 'Basic Setup', 'sportspress' ); ?></h1>
	<form method="post">
	  <p><?php esc_html_e( 'Select your timezone and sport to get started.', 'sportspress' ); ?></p>
	  <table class="form-table" cellspacing="0">
		<tr>
		  <th scope="row"><?php esc_html_e( 'Timezone', 'sportspress' ); ?> <i class="dashicons dashicons-editor-help sp-desc-tip" title="<?php esc_attr_e( 'Choose a city in the same timezone as you.', 'sportspress' ); ?>"></i></th>
		  <td>
			<select id="timezone_string" name="timezone_string" class="<?php echo esc_attr( $class ); ?>">
			  <?php
				$current_offset = get_option( 'gmt_offset' );
				$tzstring       = get_option( 'timezone_string' );

				$check_zone_info = true;

				// Remove old Etc mappings. Fallback to gmt_offset.
				if ( false !== strpos( $tzstring, 'Etc/GMT' ) ) {
					$tzstring = '';
				}

				if ( empty( $tzstring ) ) { // Create a UTC+- zone if no timezone string exists
					$check_zone_info = false;
					if ( 0 == $current_offset ) {
						$tzstring = 'UTC+0';
					} elseif ( $current_offset < 0 ) {
						$tzstring = 'UTC' . $current_offset;
					} else {
						$tzstring = 'UTC+' . $current_offset;
					}
				}
				echo wp_kses( wp_timezone_choice( $tzstring ), array( 'option' => array( 'value' => array(), 'selected' => array() ) ) );
				?>
			</select>
		  </td>
		</tr>
		<tr>
		  <th scope="row"><?php echo esc_html_x( 'Sport', 'Page title', 'sportspress' ); ?></th>
		  <td>
			  <?php
				$options = SP_Admin_Sports::get_preset_options();
				$default = apply_filters( 'sportspress_default_sport', 'soccer' );
				$sport   = get_option( 'sportspress_sport', $default );
				if ( 'none' === $sport ) {
					$sport = $default;
				}
				$categories = SP_Admin_Sports::sport_category_names();
				?>
			<select name="sport" id="sport" class="sp-select-sport <?php echo esc_attr( $class ); ?>">
			  <?php
				foreach ( $options as $group => $options ) {
					?>
				<optgroup label="<?php echo esc_attr( sp_array_value( $categories, $group, $group ) ); ?>">
					<?php
					foreach ( $options as $key => $val ) {
						?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $sport, $key ); ?>><?php echo esc_html( $val ); ?></option>
						<?php
					}
					?>
				</optgroup>
					<?php
				}
				?>
			</select>
		  </td>
		</tr>
		<tr>
		  <th scope="row"><?php esc_html_e( 'Main League', 'sportspress' ); ?> <i class="dashicons dashicons-editor-help sp-desc-tip" title="<?php esc_attr_e( 'The name of a league or division.', 'sportspress' ); ?>"></i></th>
		  <td>
			<input name="league" type="text" class="widefat" value="<?php echo esc_attr_x( 'Primary League', 'example', 'sportspress' ); ?>">
		  </td>
		</tr>
		<tr>
		  <th scope="row"><?php esc_html_e( 'Current Season', 'sportspress' ); ?></th>
		  <td>
			<input name="season" type="text" class="widefat" value="<?php echo esc_attr( date( 'Y' ) ); ?>">
		  </td>
		</tr>
		<tr>
		  <th scope="row" colspan="2">
			<h2><?php esc_html_e( 'Organization Structure', 'sportspress' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Define your organization hierarchy. This will be used to manage permissions and access control.', 'sportspress' ); ?></p>
		  </th>
		</tr>
		<tr>
		  <th scope="row"><?php esc_html_e( 'National Organization', 'sportspress' ); ?> <i class="dashicons dashicons-editor-help sp-desc-tip" title="<?php esc_attr_e( 'The top-level national organization (e.g., Scottish Touch).', 'sportspress' ); ?>"></i></th>
		  <td>
			<?php
			$structure = SP_Organization::get_structure();
			$national_name = isset( $structure['national']['name'] ) ? $structure['national']['name'] : '';
			?>
			<input name="organization_national" type="text" class="widefat" value="<?php echo esc_attr( $national_name ); ?>" placeholder="<?php esc_attr_e( 'e.g., Scottish Touch', 'sportspress' ); ?>">
		  </td>
		</tr>
		<tr>
		  <th scope="row"><?php esc_html_e( 'Regions', 'sportspress' ); ?> <i class="dashicons dashicons-editor-help sp-desc-tip" title="<?php esc_attr_e( 'Add regional organizations (e.g., Edinburgh). Separate multiple regions with commas.', 'sportspress' ); ?>"></i></th>
		  <td>
			<?php
			$regions = isset( $structure['regions'] ) ? $structure['regions'] : array();
			$region_names = array();
			foreach ( $regions as $region ) {
				if ( isset( $region['name'] ) ) {
					$region_names[] = $region['name'];
				}
			}
			?>
			<input name="organization_regions" type="text" id="organization_regions_input" class="widefat" value="<?php echo esc_attr( implode( ', ', $region_names ) ); ?>" placeholder="<?php esc_attr_e( 'e.g., Edinburgh, Glasgow', 'sportspress' ); ?>">
			<p class="description"><?php esc_html_e( 'Separate multiple regions with commas.', 'sportspress' ); ?></p>
		  </td>
		</tr>
		<tr>
		  <th scope="row"><?php esc_html_e( 'Local Associations', 'sportspress' ); ?> <i class="dashicons dashicons-editor-help sp-desc-tip" title="<?php esc_attr_e( 'Add local associations (e.g., Colinton). Separate multiple associations with commas.', 'sportspress' ); ?>"></i></th>
		  <td>
			<?php
			$locals = isset( $structure['locals'] ) ? $structure['locals'] : array();
			$local_names = array();
			$local_assignments = array();
			foreach ( $locals as $local_id => $local ) {
				if ( isset( $local['name'] ) ) {
					$local_names[] = $local['name'];
					// Get which region this local belongs to
					$assigned_region = '';
					if ( isset( $structure['regions'] ) ) {
						foreach ( $structure['regions'] as $region_id => $region ) {
							if ( isset( $region['locals'] ) && in_array( $local_id, $region['locals'] ) ) {
								$assigned_region = isset( $region['name'] ) ? $region['name'] : '';
								break;
							}
						}
					}
					$local_assignments[ $local['name'] ] = $assigned_region;
				}
			}
			?>
			<input name="organization_locals" type="text" id="organization_locals_input" class="widefat" value="<?php echo esc_attr( implode( ', ', $local_names ) ); ?>" placeholder="<?php esc_attr_e( 'e.g., Colinton, Leith', 'sportspress' ); ?>">
			<p class="description"><?php esc_html_e( 'Separate multiple local associations with commas.', 'sportspress' ); ?></p>
			
			<div id="organization_hierarchy" style="margin-top: 20px; display: none;">
				<h4 style="margin-bottom: 15px;"><?php esc_html_e( 'Organization Hierarchy', 'sportspress' ); ?></h4>
				<p class="description" style="margin-bottom: 15px;"><?php esc_html_e( 'Drag local associations to move them between regions. Drag regions to reorder them.', 'sportspress' ); ?></p>
				<div id="regions_container" style="margin-bottom: 20px;"></div>
				<div id="unassigned_locals_container" style="margin-top: 20px; padding-top: 20px; border-top: 2px dashed #ddd;">
					<h5 style="margin-bottom: 10px; color: #666;"><?php esc_html_e( 'Unassigned Local Associations', 'sportspress' ); ?></h5>
					<ul id="unassigned_locals_list" class="locals-list" style="min-height: 50px; padding: 10px; background: #f9f9f9; border: 1px solid #ddd; border-radius: 3px;"></ul>
				</div>
				<input type="hidden" name="local_region_assignments" id="local_region_assignments" value="">
			</div>
		  </td>
		</tr>
	  </table>

	  <p class="sp-setup-actions step">
		<input type="submit" class="button-primary button button-large button-next" value="<?php esc_attr_e( 'Continue', 'sportspress' ); ?>" name="save_step" />
		<a href="<?php echo esc_url( $this->get_next_step_link() ); ?>" class="button button-large button-next button-muted"><?php esc_html_e( 'Skip this step', 'sportspress' ); ?></a>
		  <?php wp_nonce_field( 'sp-setup' ); ?>
	  </p>
	</form>
	
	<style type="text/css">
		.region-box {
			margin-bottom: 20px;
			padding: 15px;
			background: #fff;
			border: 2px solid #2271b1;
			border-radius: 5px;
			position: relative;
		}
		.region-header {
			display: flex;
			align-items: center;
			margin-bottom: 10px;
			padding-bottom: 10px;
			border-bottom: 1px solid #ddd;
		}
		.region-title {
			flex: 1;
			font-weight: 600;
			font-size: 16px;
			color: #2271b1;
		}
		.region-handle {
			cursor: move;
			color: #666;
			margin-right: 10px;
		}
		.locals-list {
			list-style: none;
			margin: 0;
			padding: 10px;
			min-height: 60px;
			background: #f9f9f9;
			border: 1px dashed #ccc;
			border-radius: 3px;
		}
		.locals-list li {
			background: #fff;
			padding: 8px 12px;
			margin: 5px 0;
			border: 1px solid #ddd;
			border-radius: 3px;
			cursor: move;
			display: flex;
			align-items: center;
			justify-content: space-between;
		}
		.locals-list li:hover {
			background: #f0f6fc;
			border-color: #2271b1;
		}
		.locals-list li .dashicons {
			color: #666;
			font-size: 16px;
			width: 16px;
			height: 16px;
		}
		.locals-list.ui-sortable-helper {
			box-shadow: 0 2px 8px rgba(0,0,0,0.2);
		}
		.region-box.ui-sortable-helper {
			box-shadow: 0 2px 8px rgba(0,0,0,0.2);
		}
		.empty-message {
			color: #999;
			font-style: italic;
			padding: 10px;
			text-align: center;
		}
	</style>
	<script type="text/javascript">
	jQuery(document).ready(function($) {
		var regionsInput = $('#organization_regions_input');
		var localsInput = $('#organization_locals_input');
		var hierarchyContainer = $('#organization_hierarchy');
		var regionsContainer = $('#regions_container');
		var unassignedContainer = $('#unassigned_locals_list');
		var assignmentsInput = $('#local_region_assignments');
		var assignments = <?php echo wp_json_encode( $local_assignments ); ?>;
		var regionBoxes = {};

		function updateHierarchy() {
			var regionsText = regionsInput.val().trim();
			var localsText = localsInput.val().trim();

			var regions = regionsText.split(',').map(function(r) { return r.trim(); }).filter(function(r) { return r.length > 0; });
			var locals = localsText.split(',').map(function(l) { return l.trim(); }).filter(function(l) { return l.length > 0; });

			if (regions.length === 0 && locals.length === 0) {
				hierarchyContainer.hide();
				return;
			}

			// Show hierarchy interface
			hierarchyContainer.show();
			regionsContainer.empty();
			unassignedContainer.empty();
			regionBoxes = {};

			// Create region boxes
			regions.forEach(function(region, index) {
				var regionBox = $('<div class="region-box" data-region="' + region.replace(/"/g, '&quot;') + '"></div>');
				var header = $('<div class="region-header"></div>');
				header.append($('<span class="dashicons dashicons-move region-handle"></span>'));
				header.append($('<span class="region-title"></span>').text(region));
				regionBox.append(header);
				
				var localsList = $('<ul class="locals-list" data-region="' + region.replace(/"/g, '&quot;') + '"></ul>');
				regionBox.append(localsList);
				
				regionsContainer.append(regionBox);
				regionBoxes[region] = localsList;
			});

			// Assign locals to regions or unassigned
			locals.forEach(function(local) {
				var assignedRegion = assignments[local] || '';
				if (assignedRegion && regionBoxes[assignedRegion]) {
					var localItem = createLocalItem(local);
					regionBoxes[assignedRegion].append(localItem);
				} else {
					var localItem = createLocalItem(local);
					unassignedContainer.append(localItem);
				}
			});

			// Add empty message if no locals in a region
			Object.keys(regionBoxes).forEach(function(region) {
				if (regionBoxes[region].children().length === 0) {
					regionBoxes[region].append($('<li class="empty-message"><?php echo esc_js( __( 'No local associations assigned', 'sportspress' ) ); ?></li>'));
				}
			});

			if (unassignedContainer.children().length === 0) {
				unassignedContainer.append($('<li class="empty-message"><?php echo esc_js( __( 'All local associations are assigned', 'sportspress' ) ); ?></li>'));
			}

			// Initialize sortable
			initializeSortable();
			updateAssignments();
		}

		function createLocalItem(local) {
			var item = $('<li data-local="' + local.replace(/"/g, '&quot;') + '"></li>');
			item.append($('<span></span>').text(local));
			item.append($('<span class="dashicons dashicons-move"></span>'));
			return item;
		}

		function initializeSortable() {
			// Make regions sortable
			regionsContainer.sortable({
				handle: '.region-handle, .region-title',
				items: '.region-box',
				placeholder: 'region-box ui-state-highlight',
				tolerance: 'pointer',
				update: function() {
					updateAssignments();
				}
			});

			// Make each region's locals list sortable and connect to unassigned
			$('.locals-list').sortable({
				connectWith: '.locals-list',
				handle: '.dashicons-move, li',
				placeholder: 'ui-state-highlight',
				tolerance: 'pointer',
				receive: function(event, ui) {
					// Remove empty message if present
					$(this).find('.empty-message').remove();
					updateAssignments();
				},
				remove: function(event, ui) {
					// Add empty message if list is now empty
					if ($(this).children().length === 0) {
						$(this).append($('<li class="empty-message"><?php echo esc_js( __( 'No local associations assigned', 'sportspress' ) ); ?></li>'));
					}
					updateAssignments();
				},
				update: function() {
					updateAssignments();
				}
			});

			// Update unassigned container when items are added/removed
			unassignedContainer.on('sortreceive', function() {
				$(this).find('.empty-message').remove();
			});
			unassignedContainer.on('sortremove', function() {
				if ($(this).children().length === 0) {
					$(this).append($('<li class="empty-message"><?php echo esc_js( __( 'All local associations are assigned', 'sportspress' ) ); ?></li>'));
				}
			});
		}

		function updateAssignments() {
			var data = {};
			
			// Get assignments from each region
			$('.locals-list').each(function() {
				var region = $(this).data('region');
				if (!region) return; // Skip unassigned container
				
				$(this).find('li[data-local]').each(function() {
					var local = $(this).data('local');
					if (local) {
						data[local] = region;
					}
				});
			});
			
			assignmentsInput.val(JSON.stringify(data));
		}

		// Update hierarchy when regions or locals change
		regionsInput.on('input change', updateHierarchy);
		localsInput.on('input change', updateHierarchy);

		// Initial update
		updateHierarchy();
	});
	</script>
		<?php
	}

	/**
	 * Save Basic Settings.
	 */
	public function sp_setup_basics_save() {
		check_admin_referer( 'sp-setup' );

		// Update timezone
		$timezone_string = sanitize_text_field( wp_unslash( $_POST['timezone_string'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! empty( $timezone_string ) && preg_match( '/^UTC[+-]/', $timezone_string ) ) {
			$gmt_offset      = $timezone_string;
			if ( null !== $gmt_offset && '' !== $gmt_offset ) {
				$gmt_offset = preg_replace( '/UTC\+?/', '', $gmt_offset );
			}
			$timezone_string = '';
		}

		if ( isset( $timezone_string ) ) {
			update_option( 'timezone_string', $timezone_string );
		}

		if ( isset( $gmt_offset ) ) {
			update_option( 'gmt_offset', $gmt_offset );
		}

		// Update sport
		$sport = sanitize_text_field( wp_unslash( $_POST['sport'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! empty( $sport ) && get_option( 'sportspress_sport', null ) !== $sport ) {
			SP_Admin_Sports::apply_preset( $sport );
		}
		update_option( 'sportspress_sport', $sport );

		// Insert league
		$league = sanitize_text_field( wp_unslash( $_POST['league'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! is_string( $league ) || empty( $league ) ) {
			$league = _x( 'Primary League', 'example', 'sportspress' );
		}
		$inserted = wp_insert_term( $league, 'sp_league' );
		if ( ! is_wp_error( $inserted ) ) {
			update_option( 'sportspress_league', sp_array_value( $inserted, 'term_id', null ) );
		}

		// Insert season
		$season = sanitize_text_field( wp_unslash( $_POST['season'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! is_string( $season ) || empty( $season ) ) {
			$season = date( 'Y' );
		}
		$inserted = wp_insert_term( $season, 'sp_season' );
		if ( ! is_wp_error( $inserted ) ) {
			update_option( 'sportspress_season', sp_array_value( $inserted, 'term_id', null ) );
		}

		// Save organization structure
		$structure = array();
		
		// National
		$national_name = isset( $_POST['organization_national'] ) ? sanitize_text_field( wp_unslash( $_POST['organization_national'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! empty( $national_name ) ) {
			$structure['national'] = array(
				'name' => $national_name,
				'id' => 'national',
			);
		}
		
		// Regions - preserve order from the UI
		$regions_input = isset( $_POST['organization_regions'] ) ? sanitize_text_field( wp_unslash( $_POST['organization_regions'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! empty( $regions_input ) ) {
			$region_names = array_map( 'trim', explode( ',', $regions_input ) );
			$structure['regions'] = array();
			foreach ( $region_names as $index => $region_name ) {
				if ( ! empty( $region_name ) ) {
					$region_id = 'region_' . $index;
					$structure['regions'][ $region_id ] = array(
						'name' => $region_name,
						'id' => $region_id,
						'locals' => array(),
					);
				}
			}
		}
		
		// Local Associations
		$locals_input = isset( $_POST['organization_locals'] ) ? sanitize_text_field( wp_unslash( $_POST['organization_locals'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! empty( $locals_input ) ) {
			$local_names = array_map( 'trim', explode( ',', $locals_input ) );
			$structure['locals'] = array();
			
			// Get local to region assignments
			$assignments_json = isset( $_POST['local_region_assignments'] ) ? wp_unslash( $_POST['local_region_assignments'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$assignments = array();
			if ( ! empty( $assignments_json ) ) {
				$assignments = json_decode( $assignments_json, true );
				if ( ! is_array( $assignments ) ) {
					$assignments = array();
				}
			}
			
			// Create a map of region names to region IDs
			$region_name_to_id = array();
			if ( isset( $structure['regions'] ) ) {
				foreach ( $structure['regions'] as $region_id => $region_data ) {
					if ( isset( $region_data['name'] ) ) {
						$region_name_to_id[ $region_data['name'] ] = $region_id;
					}
				}
			}
			
			foreach ( $local_names as $index => $local_name ) {
				if ( ! empty( $local_name ) ) {
					$local_id = 'local_' . $index;
					$structure['locals'][ $local_id ] = array(
						'name' => $local_name,
						'id' => $local_id,
					);
					
					// Link local to assigned region
					if ( isset( $assignments[ $local_name ] ) && isset( $region_name_to_id[ $assignments[ $local_name ] ] ) ) {
						$assigned_region_id = $region_name_to_id[ $assignments[ $local_name ] ];
						$structure['regions'][ $assigned_region_id ]['locals'][] = $local_id;
					} elseif ( ! empty( $structure['regions'] ) ) {
						// Fallback: Link to first region if no assignment
						$first_region_id = key( $structure['regions'] );
						$structure['regions'][ $first_region_id ]['locals'][] = $local_id;
					}
				}
			}
		}
		
		if ( ! empty( $structure ) ) {
			SP_Organization::save_structure( $structure );
		}

		wp_redirect( esc_url_raw( $this->get_next_step_link() ) );
		exit;
	}

	/**
	 * Team Setup.
	 */
	public function sp_setup_teams() {
		$class = 'chosen-select' . ( is_rtl() ? ' chosen-rtl' : '' );
		?>
	<h1><?php esc_html_e( 'Team Setup', 'sportspress' ); ?></h1>
	<form method="post">
	  <p><?php esc_html_e( "Great! Now let's add some teams.", 'sportspress' ); ?></p>
	  <table class="form-table" cellspacing="0">
		<tr>
		  <th scope="row"><?php esc_html_e( 'Home Team', 'sportspress' ); ?></th>
		  <td>
			<input name="home_team" type="text" class="widefat" placeholder="<?php esc_html_e( 'What is your team called?', 'sportspress' ); ?>">
		  </td>
		</tr>
		<tr>
		  <th scope="row"><?php esc_html_e( 'Rival Team', 'sportspress' ); ?></th>
		  <td>
			<input name="away_team" type="text" class="widefat" placeholder="<?php esc_html_e( 'Who are you playing against next?', 'sportspress' ); ?>">
			<p class="description"><?php esc_html_e( 'You can add more teams later.', 'sportspress' ); ?></p>
		  </td>
		</tr>
	  </table>

	  <p class="sp-setup-actions step">
		<input type="submit" class="button-primary button button-large button-next" value="<?php esc_attr_e( 'Continue', 'sportspress' ); ?>" name="save_step" />
		<a href="<?php echo esc_url( $this->get_next_step_link() ); ?>" class="button button-large button-next button-muted"><?php esc_html_e( 'Skip this step', 'sportspress' ); ?></a>
		<?php wp_nonce_field( 'sp-setup' ); ?>
	  </p>
	</form>
		<?php
	}

	/**
	 * Save Team Settings.
	 */
	public function sp_setup_teams_save() {
		check_admin_referer( 'sp-setup' );

		// Add away team
		$post['post_title']  = sanitize_text_field( wp_unslash( $_POST['away_team'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$post['post_type']   = 'sp_team';
		$post['post_status'] = 'publish';
		$post['tax_input']   = array();
		$taxonomies          = array( 'sp_league', 'sp_season' );
		foreach ( $taxonomies as $taxonomy ) {
			$post['tax_input'][ $taxonomy ] = get_terms(
				$taxonomy,
				array(
					'hide_empty' => 0,
					'fields'     => 'ids',
				)
			);
		}
		wp_insert_post( $post );

		// Add home team
		$post['post_title'] = sanitize_text_field( wp_unslash( $_POST['home_team'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		wp_insert_post( $post );

		wp_redirect( esc_url_raw( $this->get_next_step_link() ) );
		exit;
	}

	/**
	 * Players & Staff Setup.
	 */
	public function sp_setup_players_staff() {
		$positions = (array) get_terms(
			'sp_position',
			array(
				'hide_empty' => 0,
				'orderby'    => 'slug',
				'fields'     => 'names',
			)
		)
		?>
	<h1><?php esc_html_e( 'Player & Staff Setup', 'sportspress' ); ?></h1>
	<form method="post">
	  <p><?php esc_html_e( "Let's add players and a staff member.", 'sportspress' ); ?></p>
	  <table class="form-table" cellspacing="0">
		<tr>
		  <th scope="row"><?php esc_html_e( 'Players', 'sportspress' ); ?> <i class="dashicons dashicons-editor-help sp-desc-tip" title="<?php esc_attr_e( 'Enter a squad number, name, and position for each player.', 'sportspress' ); ?>"></i></th>
		  <td>
			<ul>
			  <?php for ( $i = 0; $i < 3; $i++ ) { ?>
				<li class="player"><input name="players[<?php echo esc_attr( $i ); ?>][number]" type="text" class="player-number" placeholder="#" value="<?php echo esc_attr( $i + 1 ); ?>"> <input name="players[<?php echo esc_attr( $i ); ?>][name]" type="text" placeholder="<?php esc_attr_e( 'Name', 'sportspress' ); ?>"> <input name="players[<?php echo esc_attr( $i ); ?>][position]" type="text" placeholder="<?php esc_attr_e( 'Position', 'sportspress' ); ?>" 
																   <?php
																	if ( sizeof( $positions ) ) {
																		?>
					 value="<?php echo esc_attr( $positions[ $i % sizeof( $positions ) ] ); ?>"<?php } ?>></li>
			  <?php } ?>
			</ul>
			<p class="description"><?php esc_html_e( 'You can add more players later.', 'sportspress' ); ?></p>
		  </td>
		</tr>
		<tr>
		  <th scope="row"><?php esc_html_e( 'Staff', 'sportspress' ); ?></th>
		  <td>
			<ul>
			  <li class="staff"><input name="staff" type="text" class="staff-name" placeholder="<?php esc_attr_e( 'Name', 'sportspress' ); ?>"> <input name="role" type="text" placeholder="<?php esc_attr_e( 'Job', 'sportspress' ); ?>" value="Coach"></li>
			</ul>
		  </td>
		</tr>
	  </table>

	  <p class="sp-setup-actions step">
		<input type="submit" class="button-primary button button-large button-next" value="<?php esc_attr_e( 'Continue', 'sportspress' ); ?>" name="save_step" />
		<a href="<?php echo esc_url( $this->get_next_step_link() ); ?>" class="button button-large button-next button-muted"><?php esc_html_e( 'Skip this step', 'sportspress' ); ?></a>
		<?php wp_nonce_field( 'sp-setup' ); ?>
	  </p>
	</form>
		<?php
	}

	/**
	 * Save Player & Staff Settings.
	 */
	public function sp_setup_players_staff_save() {
		check_admin_referer( 'sp-setup' );

		// Get home team
		$teams = (array) get_posts(
			array(
				'posts_per_page' => 1,
				'post_type'      => 'sp_team',
				'fields'         => 'ids',
			)
		);
		$team  = reset( $teams );

		// Add players
		$post['post_type']   = 'sp_player';
		$post['post_status'] = 'publish';
		$post['tax_input']   = array();
		$taxonomies          = array( 'sp_league', 'sp_season' );
		foreach ( $taxonomies as $taxonomy ) {
			$post['tax_input'][ $taxonomy ] = get_terms(
				$taxonomy,
				array(
					'hide_empty' => 0,
					'fields'     => 'ids',
				)
			);
		}
		if ( is_array( $_POST['players'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			foreach ( $_POST['players'] as $i => $player ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				if ( empty( $player['name'] ) ) {
					continue;
				}

				$post['post_title'] = $player['name'];
				$id                 = wp_insert_post( $post );

				// Add squad number
				$number = sanitize_text_field( sp_array_value( $player, 'number' ) );
				update_post_meta( $id, 'sp_number', $number );

				// Add position
				wp_set_object_terms( $id, sp_array_value( $player, 'position', esc_attr__( 'Position', 'sportspress' ) ), 'sp_position', false );

				// Add team
				if ( $team ) {
					update_post_meta( $id, 'sp_team', $team );
					update_post_meta( $id, 'sp_current_team', $team );
				}
			}
		}

		// Add staff
		if ( ! empty( $_POST['staff'] ) ) {

			$post['post_type']  = 'sp_staff';
			$post['post_title'] = sanitize_text_field( wp_unslash( $_POST['staff'] ) );
			$id                 = wp_insert_post( $post );

			// Add role
			wp_set_object_terms( $id, sp_array_value( $_POST, 'role', 'Coach' ), 'sp_role', false );

			// Add team
			if ( $team ) {
				update_post_meta( $id, 'sp_team', $team );
				update_post_meta( $id, 'sp_current_team', $team );
			}
		}

		wp_redirect( esc_url_raw( $this->get_next_step_link() ) );
		exit;
	}

	/**
	 * Venue Step.
	 */
	public function sp_setup_venue() {
		do_action( 'sp_setup_venue_geocoder_scripts' );
		?>
	<h1><?php esc_html_e( 'Venue Setup', 'sportspress' ); ?></h1>
	<form method="post">
	  <p><?php esc_html_e( 'Enter the details of your home venue.', 'sportspress' ); ?></p>
	  <table class="form-table" cellspacing="0">
		<tr>
		  <th scope="row"><?php esc_html_e( 'Name', 'sportspress' ); ?></th>
		  <td>
			<input name="venue" type="text" placeholder="<?php esc_attr_e( 'Venue', 'sportspress' ); ?>">
		  </td>
		</tr>
		<tr>
		  <th scope="row"><?php esc_html_e( 'Address', 'sportspress' ); ?></th>
		  <td>
			<input name="address" id="sp_address" class="sp-address" type="text" value="Marvel Stadium, Melbourne">
			<div id="sp-location-picker" class="sp-location-picker" style="width: 95%; height: 320px"></div>
			<p class="description"><?php esc_html_e( "Drag the marker to the venue's location.", 'sportspress' ); ?></p>
			<input name="latitude" id="sp_latitude" class="sp-latitude" type="hidden" value="-37.8165647">
			<input name="longitude" id="sp_longitude" class="sp-longitude" type="hidden" value="144.9475055">
		  </td>
		</tr>
	  </table>

	  <p class="sp-setup-actions step">
		<input type="submit" class="button-primary button button-large button-next" value="<?php esc_attr_e( 'Continue', 'sportspress' ); ?>" name="save_step" />
		<a href="<?php echo esc_url( $this->get_next_step_link() ); ?>" class="button button-large button-next button-muted"><?php esc_html_e( 'Skip this step', 'sportspress' ); ?></a>
		<?php wp_nonce_field( 'sp-setup' ); ?>
	  </p>
	</form>
		<?php
		do_action( 'sp_admin_geocoder_scripts' );
	}

	/**
	 * Venue Settings.
	 */
	public function sp_setup_venue_save() {
		check_admin_referer( 'sp-setup' );

		// Get home team
		$teams = (array) get_posts(
			array(
				'posts_per_page' => 1,
				'post_type'      => 'sp_team',
				'fields'         => 'ids',
			)
		);
		$team  = reset( $teams );

		// Insert venue
		$venue = sanitize_text_field( wp_unslash( $_POST['venue'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! is_string( $venue ) || empty( $venue ) ) {
			$venue = sp_array_value( $_POST, 'address', esc_attr__( 'Venue', 'sportspress' ) );
		}
		$inserted = wp_insert_term( $venue, 'sp_venue' );

		// Add address and coordinates to venue
		if ( ! is_wp_error( $inserted ) ) {
			$t_id = sp_array_value( $inserted, 'term_id', 1 );

			if ( $team ) {
				wp_set_object_terms( $team, $t_id, 'sp_venue', true );
			}

			$meta = array(
				'sp_address'   => sanitize_text_field( sp_array_value( $_POST, 'address' ) ),
				'sp_latitude'  => sanitize_text_field( sp_array_value( $_POST, 'latitude' ) ),
				'sp_longitude' => sanitize_text_field( sp_array_value( $_POST, 'longitude' ) ),
			);
			update_option( "taxonomy_$t_id", $meta );
		}

		wp_redirect( esc_url_raw( $this->get_next_step_link() ) );
		exit;
	}

	/**
	 * Pages Step.
	 */
	public function sp_setup_pages() {
		$pages = apply_filters(
			'sportspress_setup_pages',
			array(
				'sp_calendar' => esc_attr__( 'Organize and publish calendars using different layouts.', 'sportspress' ),
				'sp_table'    => esc_attr__( 'Create automated league tables to keep track of team standings.', 'sportspress' ),
				'sp_list'     => esc_attr__( 'Create team rosters, player galleries, and ranking charts.', 'sportspress' ),
			)
		);
		?>
	<h1><?php esc_html_e( 'Pages', 'sportspress' ); ?></h1>
	<form method="post">
	  <p><?php printf( esc_html__( 'The following will be created automatically (if they do not already exist):', 'sportspress' ), '<a href="' . esc_url( admin_url( 'edit.php?post_type=page' ) ) . '" target="_blank">', '</a>' ); ?></p>
	  <table class="form-table" cellspacing="0">
		<?php foreach ( $pages as $post_type => $description ) { ?>
			<?php
			$obj = get_post_type_object( $post_type );
			if ( ! is_object( $obj ) ) {
				continue;
			}
			?>
		  <tr>
			<th scope="row"><?php echo esc_html( $obj->labels->singular_name ); ?></th>
			<td><?php echo wp_kses_post( $description ); ?></td>
		  </tr>
		<?php } ?>
	  </table>

	  <p><?php printf( esc_html__( 'Once created, these pages can be managed from your admin dashboard.', 'sportspress' ), '<a href="' . esc_url( admin_url( 'edit.php?post_type=page' ) ) . '" target="_blank">', '</a>', '<a href="' . esc_url( admin_url( 'nav-menus.php' ) ) . '" target="_blank">', '</a>' ); ?></p>

	  <p class="sp-setup-actions step">
		<input type="submit" class="button-primary button button-large button-next" value="<?php esc_attr_e( 'Continue', 'sportspress' ); ?>" name="save_step" />
		<a href="<?php echo esc_url( $this->get_next_step_link() ); ?>" class="button button-large button-next button-muted"><?php esc_html_e( 'Skip this step', 'sportspress' ); ?></a>
		  <?php wp_nonce_field( 'sp-setup' ); ?>
	  </p>
	</form>
		<?php
	}

	/**
	 * Pages Settings.
	 */
	public function sp_setup_pages_save() {
		check_admin_referer( 'sp-setup' );

		$pages = apply_filters(
			'sportspress_setup_pages',
			array(
				'sp_calendar' => esc_attr__( 'Organize and publish calendars using different layouts.', 'sportspress' ),
				'sp_table'    => esc_attr__( 'Create automated league tables to keep track of team standings.', 'sportspress' ),
				'sp_list'     => esc_attr__( 'Create team rosters, player galleries, and ranking charts.', 'sportspress' ),
			)
		);

		// Initialize post
		$post           = array( 'post_status' => 'publish' );
		$sample_content = _x( 'This is an example %1$s. As a new SportsPress user, you should go to <a href=\"%3$s\">your dashboard</a> to delete this %1$s and create new %2$s for your content. Have fun!', 'example', 'sportspress' );

		// Insert posts
		foreach ( $pages as $post_type => $description ) {
			$obj = get_post_type_object( $post_type );
			if ( ! is_object( $obj ) ) {
				continue;
			}

			// Skip if post exists
			$posts = get_posts(
				array(
					'posts_per_page' => 1,
					'post_type'      => $post_type,
				)
			);
			if ( $posts ) {
				continue;
			}

			// Add post args
			$post['post_title']   = $obj->labels->singular_name;
			$post['post_type']    = $post_type;
			$post['post_content'] = sprintf( $sample_content, $obj->labels->singular_name, $obj->labels->name, add_query_arg( 'post_type', $post_type, admin_url( 'edit.php' ) ) );

			// Insert post
			$id = wp_insert_post( $post );

			// Flag as sample
			update_post_meta( $id, '_sp_sample', 1 );
		}

		wp_redirect( esc_url_raw( $this->get_next_step_link() ) );
		exit;
	}

	/**
	 * Actions on the final step.
	 */
	private function sp_setup_ready_actions() {
		delete_option( '_sp_needs_welcome' );
		update_option( 'sportspress_installed', 1 );
		update_option( 'sportspress_completed_setup', 1 );
		delete_transient( '_sp_activation_redirect' );

		// Check if first event already exists
		$events = get_posts(
			array(
				'post_type'      => 'sp_event',
				'posts_per_page' => 1,
				'post_status'    => 'draft',
				'meta_query'     => array(
					array(
						'key'   => '_sp_first',
						'value' => 1,
					),
				),
			)
		);

		if ( $events ) {
			$event = reset( $events );
			return $event->ID;
		}

		// Get teams
		$team_post_type = 'sp_team';
		if ( 'player' === get_option( 'sportspress_mode', 'team' ) ) {
			$team_post_type = 'sp_player';
		}
		$teams = get_posts(
			array(
				'posts_per_page' => 2,
				'post_type'      => $team_post_type,
			)
		);

		// Get players
		$players = (array) get_posts(
			array(
				'posts_per_page' => 3,
				'post_type'      => 'sp_player',
				'fields'         => 'ids',
			)
		);

		// Get staff
		$staff = (array) get_posts(
			array(
				'posts_per_page' => 1,
				'post_type'      => 'sp_staff',
				'fields'         => 'ids',
			)
		);

		// Initialize post
		$post['post_type']   = 'sp_event';
		$post['post_status'] = 'draft';
		$post['tax_input']   = array();

		// Add taxonomies
		$taxonomies = array( 'sp_league', 'sp_season', 'sp_venue' );
		foreach ( $taxonomies as $taxonomy ) {
			$post['tax_input'][ $taxonomy ] = get_terms(
				$taxonomy,
				array(
					'hide_empty' => 0,
					'fields'     => 'ids',
					'number'     => 1,
				)
			);
		}

		// Add post title
		if ( is_array( $teams ) && sizeof( $teams ) ) {
			$team_names = array();
			foreach ( $teams as $team ) {
				if ( ! $team ) {
					continue;
				}
				$team_names[] = $team->post_title;
			}
			$post['post_title'] = implode( ' ' . get_option( 'sportspress_event_teams_delimiter', 'vs' ) . ' ', $team_names );
		} else {
			$post['post_title'] = esc_attr__( 'Fixture', 'sportspress' );
		}

		// Insert event
		$id = wp_insert_post( $post );

		// Add teams
		if ( is_array( $teams ) && sizeof( $teams ) ) {
			foreach ( $teams as $team ) {
				if ( ! $team ) {
					continue;
				}
				add_post_meta( $id, 'sp_team', $team->ID );
			}
		}

		// Add players
		add_post_meta( $id, 'sp_player', 0 );
		foreach ( $players as $player ) {
			if ( ! $player ) {
				continue;
			}
			add_post_meta( $id, 'sp_player', $player );
		}
		add_post_meta( $id, 'sp_player', 0 );

		update_post_meta( $id, '_sp_first', 1 );

		return $id;
	}

	/**
	 * Final step.
	 */
	public function sp_setup_ready() {
		$id = $this->sp_setup_ready_actions();
		shuffle( $this->tweets );

		$steps = apply_filters(
			'sportspress_setup_wizard_next_steps',
			array(
				'first' => array(
					'label'   => esc_attr__( 'Next Steps', 'sportspress' ),
					'content' => '<a class="button button-primary button-large button-first-event" href="' . esc_url( admin_url( 'post.php?post=' . $id . '&action=edit' ) ) . '">' . esc_attr__( 'Schedule your first event!', 'sportspress' ) . '</a>',
				),
				'last'  => array(
					'label'   => esc_attr__( 'Upgrade to Pro', 'sportspress' ),
					'content' => esc_attr__( 'Get SportsPress Pro to get access to all modules. You can upgrade any time without losing any of your data.', 'sportspress' ) . ' <a href="' . apply_filters( 'sportspress_pro_url', 'http://tboy.co/pro' ) . '" target="_blank">' . esc_attr__( 'Learn more', 'sportspress' ) . '</a>',
				),
			)
		);
		?>
	<a href="https://twitter.com/share" class="twitter-share-button" data-url="http://tboy.co/sp" data-text="<?php echo esc_attr( $this->tweets[0] ); ?>" data-via="ThemeBoy" data-size="large">Tweet</a>
	<script>!function(d,s,id){var js,fjs=d.getElementsByTagName(s)[0];if(!d.getElementById(id)){js=d.createElement(s);js.id=id;js.src="//platform.twitter.com/widgets.js";fjs.parentNode.insertBefore(js,fjs);}}(document,"script","twitter-wjs");</script>

	<h1><?php esc_html_e( 'Thanks for installing!', 'sportspress' ); ?></h1>

	<div class="sp-banner"><img src="//ps.w.org/sportspress/assets/banner-772x250.png"></div>

	<div class="sp-setup-next-steps">
		<?php foreach ( $steps as $class => $step ) { ?>
		<div class="sp-setup-next-steps-<?php echo esc_attr( $class ); ?>">
		  <h2><?php echo esc_html( $step['label'] ); ?></h2>
		  <ul>
			<li><?php echo wp_kses_post( $step['content'] ); ?></li>
		  </ul>
		</div>
	  <?php } ?>
	</div>
		<?php
	}
}

new SP_Admin_Setup_Wizard();
