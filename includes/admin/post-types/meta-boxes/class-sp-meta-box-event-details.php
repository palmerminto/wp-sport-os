<?php
/**
 * Event Details
 *
 * @author      ThemeBoy
 * @category    Admin
 * @package     SportsPress/Admin/Meta_Boxes
 * @version     2.7.9
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
 * SP_Meta_Box_Event_Details
 */
class SP_Meta_Box_Event_Details {

	/**
	 * Output the metabox
	 */
	public static function output( $post ) {
		$day        = get_post_meta( $post->ID, 'sp_day', true );
		$taxonomies = get_object_taxonomies( 'sp_event' );
		$minutes    = get_post_meta( $post->ID, 'sp_minutes', true );
		$team_filter_type = get_post_meta( $post->ID, 'sp_team_filter_type', true );
		$team_filter_id   = get_post_meta( $post->ID, 'sp_team_filter_id', true );
		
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
				$clubs[ $club->ID ] = array(
					'name' => $club->post_title,
					'type' => $type_label,
				);
			}
		}
		?>
		<?php do_action( 'sportspress_event_details_meta_box', $post ); ?>
		<div class="sp-event-team-filter-field">
			<p><strong><?php esc_attr_e( 'Filter Teams By', 'sportspress' ); ?></strong> <span class="dashicons dashicons-editor-help sp-desc-tip" title="<?php esc_attr_e( 'Filter team dropdowns by Region or Club/Association to make fixture entry easier', 'sportspress' ); ?>"></span></p>
			<p>
				<select name="sp_team_filter_type" id="sp_team_filter_type" class="medium-text">
					<option value=""><?php esc_attr_e( '&mdash; No Filter &mdash;', 'sportspress' ); ?></option>
					<option value="region" <?php selected( $team_filter_type, 'region' ); ?>><?php esc_attr_e( 'Region', 'sportspress' ); ?></option>
					<option value="club" <?php selected( $team_filter_type, 'club' ); ?>><?php esc_attr_e( 'Club / Association', 'sportspress' ); ?></option>
				</select>
			</p>
			<p id="sp_team_filter_region_wrapper" style="<?php echo 'region' === $team_filter_type ? '' : 'display: none;'; ?>">
				<select name="sp_team_filter_region" id="sp_team_filter_region" class="medium-text">
					<option value=""><?php esc_attr_e( '&mdash; Select Region &mdash;', 'sportspress' ); ?></option>
					<?php foreach ( $regions as $region_id => $region_name ) : ?>
						<option value="<?php echo esc_attr( $region_id ); ?>" <?php selected( $team_filter_id, $region_id ); ?>>
							<?php echo esc_html( $region_name ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</p>
			<p id="sp_team_filter_club_wrapper" style="<?php echo 'club' === $team_filter_type ? '' : 'display: none;'; ?>">
				<select name="sp_team_filter_club" id="sp_team_filter_club" class="medium-text">
					<option value=""><?php esc_attr_e( '&mdash; Select Club / Association &mdash;', 'sportspress' ); ?></option>
					<?php foreach ( $clubs as $club_id => $club_data ) : ?>
						<option value="<?php echo esc_attr( $club_id ); ?>" <?php selected( $team_filter_id, $club_id ); ?>>
							<?php echo esc_html( $club_data['name'] ); ?> (<?php echo esc_html( $club_data['type'] ); ?>)
						</option>
					<?php endforeach; ?>
				</select>
			</p>
			<p class="description"><?php esc_attr_e( 'Select a Region or Club/Association to filter the team dropdowns below. This makes it easier to set up fixtures for your organization.', 'sportspress' ); ?></p>
		</div>
		<script type="text/javascript">
		jQuery(document).ready(function($) {
			var $filterType = $('#sp_team_filter_type');
			var $regionWrapper = $('#sp_team_filter_region_wrapper');
			var $clubWrapper = $('#sp_team_filter_club_wrapper');
			var $regionSelect = $('#sp_team_filter_region');
			var $clubSelect = $('#sp_team_filter_club');
			
			// Show/hide filter selectors based on filter type
			$filterType.on('change', function() {
				var filterType = $(this).val();
				if (filterType === 'region') {
					$regionWrapper.show();
					$clubWrapper.hide();
					$clubSelect.val('');
				} else if (filterType === 'club') {
					$regionWrapper.hide();
					$clubWrapper.show();
					$regionSelect.val('');
				} else {
					$regionWrapper.hide();
					$clubWrapper.hide();
					$regionSelect.val('');
					$clubSelect.val('');
				}
			});
			
			// Trigger change on page load
			$filterType.trigger('change');
		});
		</script>
		<div class="sp-event-day-field">
			<p><strong><?php esc_attr_e( 'Match Day', 'sportspress' ); ?></strong> <span class="dashicons dashicons-editor-help sp-desc-tip" title="<?php esc_attr_e( 'Optional', 'sportspress' ); ?>"></span></p>
			<p>
				<input name="sp_day" type="text" class="medium-text" placeholder="<?php esc_attr_e( 'Default', 'sportspress' ); ?>" value="<?php echo esc_attr( $day ); ?>">
			</p>
		</div>
		<div class="sp-event-minutes-field">
			<p><strong><?php esc_attr_e( 'Full Time', 'sportspress' ); ?></strong></p>
			<p>
				<input name="sp_minutes" type="number" step="1" min="0" class="small-text" placeholder="<?php echo esc_attr( get_option( 'sportspress_event_minutes', 90 ) ); ?>" value="<?php echo esc_attr( $minutes ); ?>">
				<?php esc_attr_e( 'mins', 'sportspress' ); ?>
			</p>
		</div>
		<?php
		foreach ( $taxonomies as $taxonomy ) {
			if ( 'sp_venue' == $taxonomy ) {
				continue;
			}
			sp_taxonomy_field( $taxonomy, $post, true, true, esc_attr__( 'None', 'sportspress' ) );
		}
		?>
		<div class="sp-event-sp_venue-field">
			<p><strong><?php esc_attr_e( 'Venue', 'sportspress' ); ?></strong></p>
			<p>
				<?php
				$terms = get_the_terms( $post->ID, 'sp_venue' );
				$args  = array(
					'taxonomy'         => 'sp_venue',
					'name'             => 'tax_input[sp_venue][]',
					'class'            => 'sp-has-dummy',
					'selected'         => sp_get_the_term_id_or_meta( $post->ID, 'sp_venue' ),
					'values'           => 'term_id',
					'show_option_none' => esc_attr__( '&mdash; Not set &mdash;', 'sportspress' ),
					'chosen'           => true,
				);
				if ( in_array( 'sp_venue', apply_filters( 'sportspress_event_auto_taxonomies', array( 'sp_venue' ) ) ) ) {
					$args['show_option_all'] = esc_attr__( '(Auto)', 'sportspress' );
				}
				if ( ! sp_dropdown_taxonomies( $args ) ) {
					sp_taxonomy_adder( 'sp_venue', 'sp_event', esc_attr__( 'Add New', 'sportspress' ) );
				}
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Save meta box data
	 */
	public static function save( $post_id, $post ) {
		update_post_meta( $post_id, 'sp_day', sp_array_value( $_POST, 'sp_day', null, 'text' ) );
		update_post_meta( $post_id, 'sp_minutes', sp_array_value( $_POST, 'sp_minutes', get_option( 'sportspress_event_minutes', 90 ), 'int' ) );
		
		// Save team filter settings
		$filter_type = sp_array_value( $_POST, 'sp_team_filter_type', '', 'text' );
		$filter_id = 0;
		if ( 'region' === $filter_type ) {
			$filter_id = absint( sp_array_value( $_POST, 'sp_team_filter_region', 0, 'int' ) );
		} elseif ( 'club' === $filter_type ) {
			$filter_id = absint( sp_array_value( $_POST, 'sp_team_filter_club', 0, 'int' ) );
		}
		
		if ( $filter_type && $filter_id ) {
			update_post_meta( $post_id, 'sp_team_filter_type', $filter_type );
			update_post_meta( $post_id, 'sp_team_filter_id', $filter_id );
		} else {
			delete_post_meta( $post_id, 'sp_team_filter_type' );
			delete_post_meta( $post_id, 'sp_team_filter_id' );
		}
		
		$venues = array_filter( sp_array_value( sp_array_value( $_POST, 'tax_input', array() ), 'sp_venue', array() ) );
		if ( empty( $venues ) ) {
			$teams = sp_array_value( $_POST, 'sp_team', array(), 'int' );
			$team  = reset( $teams );
			$venue = sp_get_the_term_id( $team, 'sp_venue' );
			wp_set_post_terms( $post_id, $venue, 'sp_venue' );
		}
	}
}
