<?php
/**
 * Permissions Class
 *
 * Handles permission checking and filtering based on organization hierarchy
 *
 * @class       SP_Permissions
 * @package     SportsPress/Classes
 * @category    Class
 * @author      Sport OS
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SP_Permissions {

	/**
	 * Flag to prevent recursive filtering
	 *
	 * @var bool
	 */
	private static $filtering = false;

	/**
	 * Flag to prevent recursive capability checking
	 *
	 * @var bool
	 */
	private static $checking_caps = false;

	/**
	 * Initialize permissions system
	 */
	public static function init() {
		// Filter post queries to show only accessible content
		add_action( 'pre_get_posts', array( __CLASS__, 'filter_posts_query' ), 999, 1 );
		
		// Filter user capabilities
		add_filter( 'user_has_cap', array( __CLASS__, 'filter_user_capabilities' ), 10, 4 );
		
		// Filter post edit/delete capabilities
		add_filter( 'map_meta_cap', array( __CLASS__, 'filter_meta_capabilities' ), 10, 4 );
		
		// Add user profile fields
		add_action( 'show_user_profile', array( __CLASS__, 'add_user_profile_fields' ) );
		add_action( 'edit_user_profile', array( __CLASS__, 'add_user_profile_fields' ) );
		add_action( 'personal_options_update', array( __CLASS__, 'save_user_profile_fields' ) );
		add_action( 'edit_user_profile_update', array( __CLASS__, 'save_user_profile_fields' ) );
	}

	/**
	 * Filter posts query based on user permissions
	 *
	 * @param WP_Query $query
	 * @return void
	 */
	public static function filter_posts_query( $query ) {
		// Prevent recursive calls
		if ( self::$filtering ) {
			return;
		}

		// Only filter in admin area
		if ( ! is_admin() ) {
			return;
		}

		// Skip AJAX requests to avoid conflicts
		if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
			return;
		}

		// Skip if query is suppressed
		if ( $query->get( 'suppress_filters' ) ) {
			return;
		}

		// Don't filter for administrators
		if ( current_user_can( 'manage_options' ) ) {
			return;
		}

		// Get post type(s) - can be string or array
		$query_post_type = $query->get( 'post_type' );
		if ( empty( $query_post_type ) ) {
			return;
		}

		// Normalize to array for checking
		$post_types = is_array( $query_post_type ) ? $query_post_type : array( $query_post_type );
		
		// Only filter SportsPress post types
		$sp_post_types = array( 'sp_team', 'sp_player', 'sp_staff', 'sp_event', 'sp_list', 'sp_table' );
		$has_sp_type = false;
		foreach ( $post_types as $pt ) {
			if ( in_array( $pt, $sp_post_types, true ) ) {
				$has_sp_type = true;
				break;
			}
		}

		if ( ! $has_sp_type ) {
			return;
		}

		// Set flag to prevent recursion
		self::$filtering = true;

		try {
			$user_id = get_current_user_id();
			if ( ! $user_id ) {
				return;
			}

			$user_level = SP_Organization::get_user_level( $user_id );

			// If user has no organization level, hide all posts
			if ( ! $user_level ) {
				$query->set( 'post__in', array( 0 ) );
				return;
			}

			// National users can see everything (no filtering needed)
			if ( $user_level === SP_Organization::LEVEL_NATIONAL ) {
				return;
			}

			// Get accessible organization IDs
			$accessible_ids = SP_Organization::get_accessible_organization_ids( $user_id );

			// If empty array, user can see all (shouldn't happen for non-national, but just in case)
			if ( empty( $accessible_ids ) ) {
				return;
			}

			// Filter by organization ID meta field
			// Teams, players, staff, and events can have organization_id meta
			$meta_query = $query->get( 'meta_query' );
			if ( ! is_array( $meta_query ) ) {
				$meta_query = array();
			}

			// Add organization filter
			$org_meta_query = array(
				'relation' => 'OR',
				array(
					'key'     => 'sp_organization_id',
					'value'   => $accessible_ids,
					'compare' => 'IN',
				),
			);

			// If user is region level, also show posts with no organization (for backward compatibility)
			if ( $user_level === SP_Organization::LEVEL_REGION ) {
				$org_meta_query[] = array(
					'key'     => 'sp_organization_id',
					'compare' => 'NOT EXISTS',
				);
			}

			$meta_query[] = $org_meta_query;

			$query->set( 'meta_query', $meta_query );
		} finally {
			// Always reset flag
			self::$filtering = false;
		}
	}

	/**
	 * Filter user capabilities based on organization
	 *
	 * @param array   $caps
	 * @param string  $cap
	 * @param int     $user_id
	 * @param array   $args
	 * @return array
	 */
	public static function filter_user_capabilities( $caps, $cap, $user_id, $args ) {
		// Prevent recursive calls
		if ( self::$checking_caps ) {
			return $caps;
		}

		// Administrators have all capabilities - check directly without triggering filters
		$user = get_userdata( $user_id );
		if ( $user && in_array( 'administrator', $user->roles, true ) ) {
			return $caps;
		}

		// Check if this is a SportsPress capability
		// $cap can be a string or array, so we need to handle both
		$cap_string = is_array( $cap ) ? ( isset( $cap[0] ) ? $cap[0] : '' ) : $cap;
		if ( ! is_string( $cap_string ) ) {
			return $caps;
		}

		// Don't block general management capabilities - allow manage_sportspress to pass through
		// This is needed for accessing settings pages and general admin functions
		if ( strpos( $cap_string, 'manage_sportspress' ) !== false ) {
			return $caps;
		}

		// Only filter specific post-type capabilities (sp_team, sp_player, etc.)
		// Not general capabilities
		if ( strpos( $cap_string, 'sp_' ) !== 0 ) {
			return $caps;
		}

		// For specific post capabilities, check organization level
		$user_level = SP_Organization::get_user_level( $user_id );

		// If user has no organization level, allow them to keep their base capabilities
		// Organization restrictions only apply to content access, not base capabilities
		if ( ! $user_level ) {
			return $caps;
		}

		// National users have all capabilities
		if ( $user_level === SP_Organization::LEVEL_NATIONAL ) {
			return $caps;
		}

		// For region and local users, we'll check specific permissions in filter_meta_capabilities
		// Don't block base capabilities here - only restrict access to specific posts
		return $caps;
	}

	/**
	 * Filter meta capabilities for post editing
	 *
	 * @param array  $caps
	 * @param string $cap
	 * @param int    $user_id
	 * @param array  $args
	 * @return array
	 */
	public static function filter_meta_capabilities( $caps, $cap, $user_id, $args ) {
		// Prevent recursive calls
		if ( self::$checking_caps ) {
			return $caps;
		}

		// Set flag to prevent recursion
		self::$checking_caps = true;

		try {
			// Administrators have all capabilities - check directly without triggering filters
			$user = get_userdata( $user_id );
			if ( $user && in_array( 'administrator', $user->roles, true ) ) {
				return $caps;
			}

			// Only check for edit/delete capabilities on SportsPress post types
			if ( ! in_array( $cap, array( 'edit_post', 'delete_post', 'edit_sp_team', 'delete_sp_team', 'edit_sp_player', 'delete_sp_player', 'edit_sp_staff', 'delete_sp_staff', 'edit_sp_event', 'delete_sp_event' ), true ) ) {
				return $caps;
			}

			// Get post ID from args
			$post_id = isset( $args[0] ) ? $args[0] : 0;
			if ( ! $post_id ) {
				return $caps;
			}

			$post = get_post( $post_id );
			if ( ! $post ) {
				return $caps;
			}

			// Only check SportsPress post types
			$post_types = array( 'sp_team', 'sp_player', 'sp_staff', 'sp_event', 'sp_list', 'sp_table' );
			if ( ! in_array( $post->post_type, $post_types, true ) ) {
				return $caps;
			}

			$user_level = SP_Organization::get_user_level( $user_id );

			// If user has no organization level, deny
			if ( ! $user_level ) {
				return array( 'do_not_allow' );
			}

			// National users can edit everything
			if ( $user_level === SP_Organization::LEVEL_NATIONAL ) {
				return $caps;
			}

			// Check if post belongs to user's accessible organizations
			$post_org_id = get_post_meta( $post_id, 'sp_organization_id', true );
			if ( ! $post_org_id ) {
				// If post has no organization, allow for now (you may want to change this)
				return $caps;
			}

			$accessible_ids = SP_Organization::get_accessible_organization_ids( $user_id );

			// If user can access this organization, allow
			if ( in_array( $post_org_id, $accessible_ids ) ) {
				return $caps;
			}

			// Otherwise, deny
			return array( 'do_not_allow' );
		} finally {
			// Always reset flag
			self::$checking_caps = false;
		}
	}

	/**
	 * Add organization fields to user profile
	 *
	 * @param WP_User $user
	 * @return void
	 */
	public static function add_user_profile_fields( $user ) {
		// Only show to administrators or users with manage_sportspress capability
		if ( ! current_user_can( 'manage_sportspress' ) && ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$user_level = SP_Organization::get_user_level( $user->ID );
		$user_orgs = SP_Organization::get_user_organizations( $user->ID );
		$structure = SP_Organization::get_structure();
		?>
		<h2><?php esc_html_e( 'Organization Permissions', 'sportspress' ); ?></h2>
		<table class="form-table">
			<tr>
				<th><label for="sp_organization_level"><?php esc_html_e( 'Organization Level', 'sportspress' ); ?></label></th>
				<td>
					<select name="sp_organization_level" id="sp_organization_level">
						<option value=""><?php esc_html_e( 'None', 'sportspress' ); ?></option>
						<option value="<?php echo esc_attr( SP_Organization::LEVEL_NATIONAL ); ?>" <?php selected( $user_level, SP_Organization::LEVEL_NATIONAL ); ?>><?php esc_html_e( 'National', 'sportspress' ); ?></option>
						<option value="<?php echo esc_attr( SP_Organization::LEVEL_REGION ); ?>" <?php selected( $user_level, SP_Organization::LEVEL_REGION ); ?>><?php esc_html_e( 'Region', 'sportspress' ); ?></option>
						<option value="<?php echo esc_attr( SP_Organization::LEVEL_LOCAL ); ?>" <?php selected( $user_level, SP_Organization::LEVEL_LOCAL ); ?>><?php esc_html_e( 'Local', 'sportspress' ); ?></option>
					</select>
					<p class="description"><?php esc_html_e( 'Select the organization level for this user. National users can manage everything, Region users can manage their regions and local associations, Local users can only manage their local associations.', 'sportspress' ); ?></p>
				</td>
			</tr>
			<tr id="sp_organization_regions_row" style="<?php echo $user_level === SP_Organization::LEVEL_REGION ? '' : 'display:none;'; ?>">
				<th><label for="sp_organization_regions"><?php esc_html_e( 'Regions', 'sportspress' ); ?></label></th>
				<td>
					<?php
					$regions = isset( $structure['regions'] ) ? $structure['regions'] : array();
					foreach ( $regions as $region_id => $region ) {
						$checked = in_array( $region_id, $user_orgs ) ? 'checked' : '';
						?>
						<label>
							<input type="checkbox" name="sp_organization_ids[]" value="<?php echo esc_attr( $region_id ); ?>" <?php echo esc_attr( $checked ); ?>>
							<?php echo esc_html( $region['name'] ); ?>
						</label><br>
						<?php
					}
					?>
					<p class="description"><?php esc_html_e( 'Select which regions this user can manage.', 'sportspress' ); ?></p>
				</td>
			</tr>
			<tr id="sp_organization_locals_row" style="<?php echo $user_level === SP_Organization::LEVEL_LOCAL ? '' : 'display:none;'; ?>">
				<th><label for="sp_organization_locals"><?php esc_html_e( 'Local Associations', 'sportspress' ); ?></label></th>
				<td>
					<?php
					$locals = isset( $structure['locals'] ) ? $structure['locals'] : array();
					foreach ( $locals as $local_id => $local ) {
						$checked = in_array( $local_id, $user_orgs ) ? 'checked' : '';
						?>
						<label>
							<input type="checkbox" name="sp_organization_ids[]" value="<?php echo esc_attr( $local_id ); ?>" <?php echo esc_attr( $checked ); ?>>
							<?php echo esc_html( $local['name'] ); ?>
						</label><br>
						<?php
					}
					?>
					<p class="description"><?php esc_html_e( 'Select which local associations this user can manage.', 'sportspress' ); ?></p>
				</td>
			</tr>
		</table>
		<script type="text/javascript">
		jQuery(document).ready(function($) {
			$('#sp_organization_level').on('change', function() {
				var level = $(this).val();
				if (level === '<?php echo esc_js( SP_Organization::LEVEL_REGION ); ?>') {
					$('#sp_organization_regions_row').show();
					$('#sp_organization_locals_row').hide();
				} else if (level === '<?php echo esc_js( SP_Organization::LEVEL_LOCAL ); ?>') {
					$('#sp_organization_regions_row').hide();
					$('#sp_organization_locals_row').show();
				} else {
					$('#sp_organization_regions_row').hide();
					$('#sp_organization_locals_row').hide();
				}
			});
		});
		</script>
		<?php
	}

	/**
	 * Save organization fields from user profile
	 *
	 * @param int $user_id
	 * @return void
	 */
	public static function save_user_profile_fields( $user_id ) {
		// Check permissions
		if ( ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}

		// Only allow administrators to set organization levels
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'manage_sportspress' ) ) {
			return;
		}

		$level = isset( $_POST['sp_organization_level'] ) ? sanitize_text_field( wp_unslash( $_POST['sp_organization_level'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$org_ids = isset( $_POST['sp_organization_ids'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['sp_organization_ids'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

		SP_Organization::set_user_organizations( $user_id, $level, $org_ids );
	}
}

