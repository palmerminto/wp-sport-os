<?php
/**
 * SportsPress National Settings
 *
 * @author      ThemeBoy
 * @category    Admin
 * @package     SportsPress/Admin
 * @version     2.7
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if ( ! class_exists( 'SP_Settings_National' ) ) :

	/**
	 * SP_Settings_National
	 */
	class SP_Settings_National extends SP_Settings_Page {

		/**
		 * Constructor
		 */
		public function __construct() {
			$this->id    = 'national';
			$this->label = esc_attr__( 'National', 'sportspress' );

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
			// Sync from organization structure to option
			$structure = SP_Organization::get_structure();
			$national_name = isset( $structure['national']['name'] ) ? $structure['national']['name'] : '';
			if ( ! empty( $national_name ) ) {
				update_option( 'sportspress_national_name', $national_name );
			}

			$settings = array_merge(
				array(
					array(
						'title' => esc_attr__( 'National Organization', 'sportspress' ),
						'type'  => 'title',
						'desc'  => esc_attr__( 'Configure the national organization settings.', 'sportspress' ),
						'id'    => 'national_options',
					),
				),
				apply_filters(
					'sportspress_national_options',
					array(
						array(
							'title'       => esc_attr__( 'Organization Name', 'sportspress' ),
							'desc'        => esc_attr__( 'The name of the national organization (e.g., Scottish Touch).', 'sportspress' ),
							'id'          => 'sportspress_national_name',
							'default'     => $national_name,
							'type'        => 'text',
							'placeholder' => esc_attr__( 'e.g., Scottish Touch', 'sportspress' ),
						),
					)
				),
				array(
					array(
						'type' => 'sectionend',
						'id'   => 'national_options',
					),
				)
			);

			return apply_filters( 'sportspress_national_settings', $settings );
		}

		/**
		 * Save settings
		 */
		public function save() {
			$settings = $this->get_settings();
			SP_Admin_Settings::save_fields( $settings );

			// Save to organization structure
			$national_name = isset( $_POST['sportspress_national_name'] ) ? sanitize_text_field( wp_unslash( $_POST['sportspress_national_name'] ) ) : '';
			
			$structure = SP_Organization::get_structure();
			if ( ! is_array( $structure ) ) {
				$structure = array();
			}

			if ( ! empty( $national_name ) ) {
				$structure['national'] = array(
					'name' => $national_name,
					'id'   => 'national',
				);
			} else {
				unset( $structure['national'] );
			}

			SP_Organization::save_structure( $structure );
		}
	}

endif;

return new SP_Settings_National();
