<?php
/**
 * SportsPress Region Settings
 *
 * @author      ThemeBoy
 * @category    Admin
 * @package     SportsPress/Admin
 * @version     2.7
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if ( ! class_exists( 'SP_Settings_Region' ) ) :

	/**
	 * SP_Settings_Region
	 */
	class SP_Settings_Region extends SP_Settings_Page {

		/**
		 * Constructor
		 */
		public function __construct() {
			$this->id    = 'region';
			$this->label = esc_attr__( 'Region', 'sportspress' );

			add_filter( 'sportspress_settings_tabs_array', array( $this, 'add_settings_page' ), 20 );
			add_action( 'sportspress_settings_' . $this->id, array( $this, 'output' ) );
			add_action( 'sportspress_settings_save_' . $this->id, array( $this, 'save' ) );
		}

		/**
		 * Get settings array
		 *
		 * @return array
		 */
		public function get_settings() {
			$settings = array_merge(
				array(
					array(
						'title' => esc_attr__( 'Regions & Local Associations', 'sportspress' ),
						'type'  => 'title',
						'desc'  => esc_attr__( 'Manage regions and local associations. Regions are top-level terms, and Local Associations are child terms of their parent Region. This hierarchical structure allows for better organization and permissioning.', 'sportspress' ),
						'id'    => 'region_options',
					),
				),
				apply_filters(
					'sportspress_region_options',
					array()
				),
				array(
					array(
						'type' => 'sectionend',
						'id'   => 'region_options',
					),
				)
			);

			return apply_filters( 'sportspress_region_settings', $settings );
		}

		/**
		 * Output the settings
		 */
		public function output() {
			$settings = $this->get_settings();
			SP_Admin_Settings::output_fields( $settings );

			// Get current regions and their children
			$top_level_regions = array();
			$all_regions = array();
			
			if ( taxonomy_exists( 'sp_region' ) ) {
				$terms = get_terms(
					array(
						'taxonomy'   => 'sp_region',
						'hide_empty' => false,
						'parent'     => 0,
					)
				);
				
				if ( $terms && ! is_wp_error( $terms ) ) {
					foreach ( $terms as $term ) {
						$top_level_regions[] = $term;
						$children = get_terms(
							array(
								'taxonomy'   => 'sp_region',
								'hide_empty' => false,
								'parent'     => $term->term_id,
							)
						);
						$all_regions[ $term->term_id ] = array(
							'term'     => $term,
							'children' => $children && ! is_wp_error( $children ) ? $children : array(),
						);
					}
				}
			}

			?>
			<div class="sp-settings-section">
				<h3><?php esc_html_e( 'Manage Regions & Local Associations', 'sportspress' ); ?></h3>
				<p>
					<a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=sp_region' ) ); ?>" class="button button-primary">
						<?php esc_html_e( 'Manage Regions', 'sportspress' ); ?>
					</a>
				</p>
				<p class="description">
					<?php esc_html_e( 'Click the button above to manage regions and local associations using the standard WordPress taxonomy interface. When adding a Local Association, select its parent Region from the "Parent" dropdown.', 'sportspress' ); ?>
				</p>

				<?php if ( ! empty( $all_regions ) ) : ?>
					<h3 style="margin-top: 30px;"><?php esc_html_e( 'Current Structure', 'sportspress' ); ?></h3>
					<table class="wp-list-table widefat fixed striped">
						<thead>
							<tr>
								<th style="width: 40%;"><?php esc_html_e( 'Region', 'sportspress' ); ?></th>
								<th style="width: 60%;"><?php esc_html_e( 'Local Associations', 'sportspress' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php
							foreach ( $all_regions as $region_data ) {
								$region = $region_data['term'];
								$children = $region_data['children'];
								?>
								<tr>
									<td><strong><?php echo esc_html( $region->name ); ?></strong></td>
									<td>
										<?php
										if ( ! empty( $children ) ) {
											$child_names = array();
											foreach ( $children as $child ) {
												$child_names[] = esc_html( $child->name );
											}
											echo esc_html( implode( ', ', $child_names ) );
										} else {
											echo '<em>' . esc_html__( 'No local associations', 'sportspress' ) . '</em>';
										}
										?>
									</td>
								</tr>
								<?php
							}
							?>
						</tbody>
					</table>
				<?php else : ?>
					<p class="description">
						<?php esc_html_e( 'No regions have been created yet. Click "Manage Regions" above to get started.', 'sportspress' ); ?>
					</p>
				<?php endif; ?>
			</div>
			<?php
		}

		/**
		 * Save settings
		 */
		public function save() {
			$settings = $this->get_settings();
			SP_Admin_Settings::save_fields( $settings );
		}
	}

endif;

return new SP_Settings_Region();
