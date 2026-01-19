<?php
/**
 * Team Details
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
 * SP_Meta_Box_Team_Details
 */
class SP_Meta_Box_Team_Details {

	/**
	 * Output the metabox
	 */
	public static function output( $post ) {
		wp_nonce_field( 'sportspress_save_data', 'sportspress_meta_nonce' );

		if ( taxonomy_exists( 'sp_league' ) ) :
			$leagues    = get_the_terms( $post->ID, 'sp_league' );
			$league_ids = array();
			if ( $leagues ) :
				foreach ( $leagues as $league ) :
					$league_ids[] = $league->term_id;
				endforeach;
			endif;
		endif;

		if ( taxonomy_exists( 'sp_season' ) ) :
			$seasons    = get_the_terms( $post->ID, 'sp_season' );
			$season_ids = array();
			if ( $seasons ) :
				foreach ( $seasons as $season ) :
					$season_ids[] = $season->term_id;
				endforeach;
			endif;
		endif;

		if ( taxonomy_exists( 'sp_venue' ) ) :
			$venues    = get_the_terms( $post->ID, 'sp_venue' );
			$venue_ids = array();
			if ( $venues ) :
				foreach ( $venues as $venue ) :
					$venue_ids[] = $venue->term_id;
				endforeach;
			endif;
		endif;

		$short_name   = get_post_meta( $post->ID, 'sp_short_name', true );
		$abbreviation = get_post_meta( $post->ID, 'sp_abbreviation', true );
		$redirect     = get_post_meta( $post->ID, 'sp_redirect', true );
		$url          = get_post_meta( $post->ID, 'sp_url', true );
		$club_id      = get_post_meta( $post->ID, 'sp_club_id', true );

		// Get available clubs/associations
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
				$clubs[ $club->ID ] = $club->post_title . ' (' . $type_label . ')';
			}
		}
		?>

		<p><strong><?php esc_attr_e( 'Club / Association', 'sportspress' ); ?></strong></p>
		<p>
			<?php if ( ! empty( $clubs ) ) : ?>
				<select name="sp_club_id" id="sp_club_id" class="widefat">
					<option value=""><?php esc_attr_e( '&mdash; Select Club / Association &mdash;', 'sportspress' ); ?></option>
					<?php foreach ( $clubs as $id => $name ) : ?>
						<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $club_id, $id ); ?>>
							<?php echo esc_html( $name ); ?>
						</option>
					<?php endforeach; ?>
				</select>
				<p class="description"><?php esc_attr_e( 'Select the club or association this team belongs to.', 'sportspress' ); ?></p>
			<?php else : ?>
				<p class="description"><?php esc_attr_e( 'No clubs or associations found. Create one first.', 'sportspress' ); ?></p>
			<?php endif; ?>
		</p>

		<?php if ( taxonomy_exists( 'sp_league' ) ) { ?>
		<p><strong><?php esc_attr_e( 'Leagues', 'sportspress' ); ?></strong></p>
		<p>
			<?php
			$args = array(
				'taxonomy'    => 'sp_league',
				'name'        => 'tax_input[sp_league][]',
				'selected'    => $league_ids,
				'values'      => 'term_id',
				'placeholder' => sprintf( esc_attr__( 'Select %s', 'sportspress' ), esc_attr__( 'Leagues', 'sportspress' ) ),
				'class'       => 'widefat',
				'property'    => 'multiple',
				'chosen'      => true,
			);
			sp_dropdown_taxonomies( $args );
			?>
		</p>
		<?php } ?>

		<?php if ( taxonomy_exists( 'sp_season' ) ) { ?>
		<p><strong><?php esc_attr_e( 'Seasons', 'sportspress' ); ?></strong></p>
		<p>
			<?php
			$args = array(
				'taxonomy'    => 'sp_season',
				'name'        => 'tax_input[sp_season][]',
				'selected'    => $season_ids,
				'values'      => 'term_id',
				'placeholder' => sprintf( esc_attr__( 'Select %s', 'sportspress' ), esc_attr__( 'Seasons', 'sportspress' ) ),
				'class'       => 'widefat',
				'property'    => 'multiple',
				'chosen'      => true,
			);
			sp_dropdown_taxonomies( $args );
			?>
		</p>
		<?php } ?>

		<details class="sp-team-advanced-details" style="margin-top: 15px;">
			<summary style="cursor: pointer; font-weight: 600; color: #2271b1; margin-bottom: 10px;"><?php esc_attr_e( 'Advanced Options', 'sportspress' ); ?></summary>
			
			<p style="margin-top: 10px;"><strong><?php esc_attr_e( 'Short Name', 'sportspress' ); ?></strong></p>
			<p><input type="text" id="sp_short_name" name="sp_short_name" value="<?php echo esc_attr( $short_name ); ?>" class="widefat"></p>

			<p><strong><?php esc_attr_e( 'Abbreviation', 'sportspress' ); ?></strong></p>
			<p><input type="text" id="sp_abbreviation" name="sp_abbreviation" value="<?php echo esc_attr( $abbreviation ); ?>" class="widefat"></p>

			<?php if ( taxonomy_exists( 'sp_venue' ) ) { ?>
			<p><strong><?php esc_attr_e( 'Home', 'sportspress' ); ?></strong></p>
			<p>
				<?php
				$args = array(
					'taxonomy'    => 'sp_venue',
					'name'        => 'tax_input[sp_venue][]',
					'selected'    => $venue_ids,
					'values'      => 'term_id',
					'placeholder' => sprintf( esc_attr__( 'Select %s', 'sportspress' ), esc_attr__( 'Venue', 'sportspress' ) ),
					'class'       => 'widefat',
					'property'    => 'multiple',
					'chosen'      => true,
				);
				sp_dropdown_taxonomies( $args );
				?>
			</p>
			<?php } ?>

			<p><strong><?php esc_attr_e( 'Site URL', 'sportspress' ); ?></strong></p>
			<p><input type="text" class="widefat" id="sp_url" name="sp_url" value="<?php echo esc_url( $url ); ?>"></p>
			<p><label class="selectit"><input type="checkbox" name="sp_redirect" value="1" <?php checked( $redirect ); ?>> <?php esc_attr_e( 'Redirect', 'sportspress' ); ?></label></p>
		</details>
		<?php
	}

	/**
	 * Save meta box data
	 */
	public static function save( $post_id, $post ) {
		update_post_meta( $post_id, 'sp_url', esc_url( sp_array_value( $_POST, 'sp_url', '', 'text' ) ) );
		update_post_meta( $post_id, 'sp_redirect', sp_array_value( $_POST, 'sp_redirect', 0, 'int' ) );
		update_post_meta( $post_id, 'sp_short_name', esc_attr( sp_array_value( $_POST, 'sp_short_name', '', 'text' ) ) );
		update_post_meta( $post_id, 'sp_abbreviation', esc_attr( sp_array_value( $_POST, 'sp_abbreviation', '', 'text' ) ) );
		update_post_meta( $post_id, 'sp_club_id', absint( sp_array_value( $_POST, 'sp_club_id', 0, 'int' ) ) );
	}
}
