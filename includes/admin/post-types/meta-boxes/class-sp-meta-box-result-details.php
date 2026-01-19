<?php
/**
 * Result Details
 *
 * @author      ThemeBoy
 * @category    Admin
 * @package     SportsPress/Admin/Meta_Boxes
 * @version     2.7.9
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if ( ! class_exists( 'SP_Meta_Box_Config' ) ) {
	require 'class-sp-meta-box-config.php';
}

/**
 * SP_Meta_Box_Result_Details
 */
class SP_Meta_Box_Result_Details extends SP_Meta_Box_Config {

	/**
	 * Output the metabox
	 */
	public static function output( $post ) {
		wp_nonce_field( 'sportspress_save_data', 'sportspress_meta_nonce' );
		$precision = get_post_meta( $post->ID, 'sp_precision', true );
		$equation = get_post_meta( $post->ID, 'sp_equation', true );
		global $pagenow;
		if ( 'post.php' == $pagenow && 'draft' !== get_post_status() ) {
			$readonly = true;
		} else {
			$readonly = false;
		}
		?>
		<p><strong><?php esc_attr_e( 'Variable', 'sportspress' ); ?></strong></p>
		<p>
			<input name="sp_default_key" type="hidden" id="sp_default_key" value="<?php echo esc_attr( $post->post_name ); ?>">
			<input name="sp_key" type="text" id="sp_key" value="<?php echo esc_attr( $post->post_name ); ?>"
																	   <?php
																		if ( $readonly ) {
																			?>
				 readonly="readonly"<?php } ?>> <span class="description">(for, against)</span>
		</p>
		<p><strong><?php esc_attr_e( 'Equation', 'sportspress' ); ?></strong> <span class="dashicons dashicons-editor-help sp-desc-tip" title="<?php esc_attr_e( 'Enter equation using variables like $firsthalf, $secondhalf, etc. Use +, -, *, / operators. Example: $firsthalf + $secondhalf', 'sportspress' ); ?>"></span></p>
		<p>
			<input name="sp_equation" type="text" id="sp_equation" value="<?php echo esc_attr( $equation ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'e.g., $firsthalf + $secondhalf', 'sportspress' ); ?>">
			<span class="description"><?php esc_attr_e( 'Leave empty if this result should be entered manually', 'sportspress' ); ?></span>
		</p>
		<p><strong><?php esc_attr_e( 'Decimal Places', 'sportspress' ); ?></strong></p>
		<p class="sp-precision-selector">
			<input name="sp_precision" type="text" size="4" id="sp_precision" value="<?php echo esc_attr( $precision ); ?>" placeholder="0">
		</p>
		<?php
	}

	/**
	 * Save meta box data
	 */
	public static function save( $post_id, $post ) {
		self::delete_duplicate( $_POST );
		update_post_meta( $post_id, 'sp_precision', (int) sp_array_value( $_POST, 'sp_precision', 1, 'int' ) );
		// Note: Equation is saved by SP_Meta_Box_Result_Equation::save() which handles both string and array formats
	}
}
