<?php
/**
 * Organization Hierarchy Class
 *
 * Handles organization hierarchy (National -> Region -> Local) and permissions
 *
 * @class       SP_Organization
 * @package     SportsPress/Classes
 * @category    Class
 * @author      Sport OS
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SP_Organization {

	/**
	 * Organization levels
	 */
	const LEVEL_NATIONAL = 'national';
	const LEVEL_REGION   = 'region';
	const LEVEL_LOCAL    = 'local';

	/**
	 * Get organization structure
	 *
	 * @return array
	 */
	public static function get_structure() {
		return get_option( 'sportspress_organization_structure', array() );
	}

	/**
	 * Save organization structure
	 *
	 * @param array $structure
	 * @return void
	 */
	public static function save_structure( $structure ) {
		update_option( 'sportspress_organization_structure', $structure );
	}

	/**
	 * Get user's organization level
	 *
	 * @param int $user_id
	 * @return string|false
	 */
	public static function get_user_level( $user_id = null ) {
		if ( ! $user_id ) {
			$user_id = get_current_user_id();
		}
		return get_user_meta( $user_id, 'sp_organization_level', true );
	}

	/**
	 * Get user's organization IDs
	 *
	 * @param int $user_id
	 * @return array
	 */
	public static function get_user_organizations( $user_id = null ) {
		if ( ! $user_id ) {
			$user_id = get_current_user_id();
		}
		$orgs = get_user_meta( $user_id, 'sp_organization_ids', true );
		return is_array( $orgs ) ? $orgs : array();
	}

	/**
	 * Set user's organization level and IDs
	 *
	 * @param int    $user_id
	 * @param string $level
	 * @param array  $organization_ids
	 * @return void
	 */
	public static function set_user_organizations( $user_id, $level, $organization_ids = array() ) {
		update_user_meta( $user_id, 'sp_organization_level', $level );
		update_user_meta( $user_id, 'sp_organization_ids', $organization_ids );
	}

	/**
	 * Check if user can access organization
	 *
	 * @param int    $organization_id
	 * @param string $level
	 * @param int    $user_id
	 * @return bool
	 */
	public static function user_can_access( $organization_id, $level = null, $user_id = null ) {
		if ( ! $user_id ) {
			$user_id = get_current_user_id();
		}

		// Administrators can access everything
		if ( user_can( $user_id, 'manage_options' ) ) {
			return true;
		}

		$user_level = self::get_user_level( $user_id );
		if ( ! $user_level ) {
			return false;
		}

		$user_orgs = self::get_user_organizations( $user_id );
		$structure = self::get_structure();

		// National users can access everything
		if ( $user_level === self::LEVEL_NATIONAL ) {
			return true;
		}

		// Check if organization is in user's accessible organizations
		if ( in_array( $organization_id, $user_orgs ) ) {
			return true;
		}

		// Region users can access their regions and child locals
		if ( $user_level === self::LEVEL_REGION ) {
			// Check if organization is one of user's regions
			if ( in_array( $organization_id, $user_orgs ) ) {
				return true;
			}
			// Check if organization is a local under one of user's regions
			foreach ( $user_orgs as $region_id ) {
				if ( isset( $structure['regions'][ $region_id ]['locals'] ) ) {
					if ( in_array( $organization_id, $structure['regions'][ $region_id ]['locals'] ) ) {
						return true;
					}
				}
			}
		}

		return false;
	}

	/**
	 * Get all organization IDs user can access
	 *
	 * @param int $user_id
	 * @return array
	 */
	public static function get_accessible_organization_ids( $user_id = null ) {
		if ( ! $user_id ) {
			$user_id = get_current_user_id();
		}

		// Administrators can access everything
		if ( user_can( $user_id, 'manage_options' ) ) {
			return array(); // Empty array means all
		}

		$user_level = self::get_user_level( $user_id );
		if ( ! $user_level ) {
			return array();
		}

		$user_orgs = self::get_user_organizations( $user_id );
		$structure = self::get_structure();
		$accessible = array();

		// National users can access everything
		if ( $user_level === self::LEVEL_NATIONAL ) {
			return array(); // Empty array means all
		}

		// Region users can access their regions and child locals
		if ( $user_level === self::LEVEL_REGION ) {
			$accessible = $user_orgs; // Add regions
			foreach ( $user_orgs as $region_id ) {
				if ( isset( $structure['regions'][ $region_id ]['locals'] ) ) {
					$accessible = array_merge( $accessible, $structure['regions'][ $region_id ]['locals'] );
				}
			}
		}

		// Local users can only access their locals
		if ( $user_level === self::LEVEL_LOCAL ) {
			$accessible = $user_orgs;
		}

		return array_unique( $accessible );
	}

	/**
	 * Get organization name by ID
	 *
	 * @param int    $organization_id
	 * @param string $level
	 * @return string
	 */
	public static function get_organization_name( $organization_id, $level ) {
		$structure = self::get_structure();
		
		if ( $level === self::LEVEL_NATIONAL ) {
			return isset( $structure['national']['name'] ) ? $structure['national']['name'] : '';
		} elseif ( $level === self::LEVEL_REGION ) {
			return isset( $structure['regions'][ $organization_id ]['name'] ) ? $structure['regions'][ $organization_id ]['name'] : '';
		} elseif ( $level === self::LEVEL_LOCAL ) {
			return isset( $structure['locals'][ $organization_id ]['name'] ) ? $structure['locals'][ $organization_id ]['name'] : '';
		}
		
		return '';
	}

	/**
	 * Get all organizations for a level
	 *
	 * @param string $level
	 * @return array
	 */
	public static function get_organizations_by_level( $level ) {
		$structure = self::get_structure();
		
		if ( $level === self::LEVEL_NATIONAL ) {
			return isset( $structure['national'] ) ? array( 'national' => $structure['national'] ) : array();
		} elseif ( $level === self::LEVEL_REGION ) {
			return isset( $structure['regions'] ) ? $structure['regions'] : array();
		} elseif ( $level === self::LEVEL_LOCAL ) {
			return isset( $structure['locals'] ) ? $structure['locals'] : array();
		}
		
		return array();
	}
}
