<?php
/**
 * Club Details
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
 * SP_Meta_Box_Club_Details
 */
class SP_Meta_Box_Club_Details {

	/**
	 * Output the metabox
	 */
	public static function output( $post ) {
		wp_nonce_field( 'sportspress_save_data', 'sportspress_meta_nonce' );

		$club_type = get_post_meta( $post->ID, 'sp_club_type', true );
		if ( ! $club_type ) {
			$club_type = 'club'; // Default to club
		}

		$league_id = get_post_meta( $post->ID, 'sp_league_id', true );
		$owns_league = get_post_meta( $post->ID, 'sp_owns_league', true );
		$owned_league_id = get_post_meta( $post->ID, 'sp_owned_league_id', true );

		// Get available leagues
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
					$leagues[ $term->term_id ] = $term->name;
				}
			}
		}
		?>

		<p><strong><?php esc_attr_e( 'Type', 'sportspress' ); ?></strong></p>
		<p>
			<select name="sp_club_type" id="sp_club_type" class="widefat">
				<option value="club" <?php selected( $club_type, 'club' ); ?>><?php esc_attr_e( 'Club', 'sportspress' ); ?></option>
				<option value="association" <?php selected( $club_type, 'association' ); ?>><?php esc_attr_e( 'Association', 'sportspress' ); ?></option>
			</select>
			<p class="description"><?php esc_attr_e( 'Clubs participate in leagues. Associations can run their own leagues.', 'sportspress' ); ?></p>
		</p>

		<div id="sp_club_league_fields" style="<?php echo 'club' === $club_type ? '' : 'display: none;'; ?>">
			<p><strong><?php esc_attr_e( 'League', 'sportspress' ); ?></strong></p>
			<p>
				<?php if ( ! empty( $leagues ) ) : ?>
					<select name="sp_league_id" id="sp_league_id" class="widefat">
						<option value=""><?php esc_attr_e( '&mdash; Select League &mdash;', 'sportspress' ); ?></option>
						<?php foreach ( $leagues as $term_id => $name ) : ?>
							<option value="<?php echo esc_attr( $term_id ); ?>" <?php selected( $league_id, $term_id ); ?>>
								<?php echo esc_html( $name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_attr_e( 'Select the league this club participates in.', 'sportspress' ); ?></p>
				<?php else : ?>
					<p class="description"><?php esc_attr_e( 'No leagues found. Create a league first.', 'sportspress' ); ?></p>
				<?php endif; ?>
			</p>
		</div>

		<div id="sp_association_league_fields" style="<?php echo 'association' === $club_type ? '' : 'display: none;'; ?>">
			<p><strong><?php esc_attr_e( 'Owns League', 'sportspress' ); ?></strong></p>
			<p>
				<label class="selectit">
					<input type="checkbox" name="sp_owns_league" value="1" <?php checked( $owns_league ); ?>>
					<?php esc_attr_e( 'This association runs its own league', 'sportspress' ); ?>
				</label>
			</p>
			<div id="sp_owned_league_select" style="<?php echo $owns_league ? '' : 'display: none;'; ?>">
				<p><strong><?php esc_attr_e( 'League', 'sportspress' ); ?></strong></p>
				<p>
					<?php if ( ! empty( $leagues ) ) : ?>
						<select name="sp_owned_league_id" id="sp_owned_league_id" class="widefat">
							<option value=""><?php esc_attr_e( '&mdash; Select League &mdash;', 'sportspress' ); ?></option>
							<?php foreach ( $leagues as $term_id => $name ) : ?>
								<option value="<?php echo esc_attr( $term_id ); ?>" <?php selected( $owned_league_id, $term_id ); ?>>
									<?php echo esc_html( $name ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_attr_e( 'Select the league this association runs.', 'sportspress' ); ?></p>
					<?php else : ?>
						<p class="description"><?php esc_attr_e( 'No leagues found. Create a league first.', 'sportspress' ); ?></p>
					<?php endif; ?>
				</p>
			</div>
		</div>

		<script type="text/javascript">
		jQuery(document).ready(function($) {
			$('#sp_club_type').on('change', function() {
				var type = $(this).val();
				if (type === 'club') {
					$('#sp_club_league_fields').show();
					$('#sp_association_league_fields').hide();
				} else {
					$('#sp_club_league_fields').hide();
					$('#sp_association_league_fields').show();
				}
			});

			$('input[name="sp_owns_league"]').on('change', function() {
				if ($(this).is(':checked')) {
					$('#sp_owned_league_select').show();
				} else {
					$('#sp_owned_league_select').hide();
				}
			});
		});
		</script>
		<?php
	}

	/**
	 * Save meta box data
	 */
	public static function save( $post_id, $post ) {
		update_post_meta( $post_id, 'sp_club_type', sanitize_text_field( sp_array_value( $_POST, 'sp_club_type', 'club', 'text' ) ) );
		update_post_meta( $post_id, 'sp_league_id', absint( sp_array_value( $_POST, 'sp_league_id', 0, 'int' ) ) );
		update_post_meta( $post_id, 'sp_owns_league', sp_array_value( $_POST, 'sp_owns_league', 0, 'int' ) );
		update_post_meta( $post_id, 'sp_owned_league_id', absint( sp_array_value( $_POST, 'sp_owned_league_id', 0, 'int' ) ) );

		// If association owns a league, set the league's owner
		if ( taxonomy_exists( 'sp_league' ) ) {
			$owns_league = sp_array_value( $_POST, 'sp_owns_league', 0, 'int' );
			$owned_league_id = absint( sp_array_value( $_POST, 'sp_owned_league_id', 0, 'int' ) );
			
			if ( $owns_league && $owned_league_id ) {
				update_term_meta( $owned_league_id, 'sp_league_owner', $post_id );
			}
		}
	}
}
