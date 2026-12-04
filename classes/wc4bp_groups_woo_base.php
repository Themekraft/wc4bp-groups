<?php
/**
 * @package        WordPress
 * @subpackage     BuddyPress, Woocommerce, WC4BP
 * @author         ThemKraft Dev Team
 * @copyright      2017, Themekraft
 * @link           http://themekraft.com/store/woocommerce-buddypress-integration-wordpress-plugin/
 * @license        http://www.opensource.org/licenses/gpl-2.0.php GPL License
 */

class wc4bp_groups_woo_base {
	/**
	 * Get the groups configured associated to a product
	 *
	 * @param $product_id
	 *
	 * @return array
	 */
	protected function get_product_groups( $product_id ) {
		$product = wc_get_product( $product_id );
		if ( empty( $product ) ) {
			return array();
		}
		$type   = $product->get_type();
		$groups = array();
		if ( $type === 'variable' && $product instanceof WC_Product_Variable ) {
			$variations = $product->get_available_variations();
			foreach ( $variations as $variation ) {
				$variation_id = $variation['variation_id'];
				$groups_json  = get_post_meta( $variation_id, '_wc4bp_groups_json', true );

				if ( ! empty( $groups_json ) ) {
					$groups[] = json_decode( html_entity_decode( $groups_json ) );
				}
			}
		} else {
			$groups_json = get_post_meta( $product_id, '_wc4bp_groups_json', true );
			$groups_json = html_entity_decode( $groups_json );
			if ( ! empty( $groups_json ) ) {
				$groups = json_decode( $groups_json );
			}

		}

		$result = array();

		if ( is_array( $groups ) ) {
			$result = $groups;
		}


		return $result;
	}

	/**
	 * Get the groups configured to a product not optionals
	 *
	 * @param $product_id
	 *
	 * @return array
	 */
	protected function get_product_groups_not_optional( $product_id ) {
		$groups_json = get_post_meta( $product_id, '_wc4bp_groups_json', true );
		$groups_json = html_entity_decode( $groups_json );
		$result      = array();
		if ( ! empty( $groups_json ) ) {
			$groups = json_decode( $groups_json );
			if ( is_array( $groups ) ) {
				foreach ( $groups as $group ) {
					if ( ! isset( $group->is_optional ) || $group->is_optional == '0' ) {
						$result[ $group->group_id ] = $group;
					}
				}
			}
		}

		return $result;
	}

	/**
	 * Whether the current user can choose any group for a product, or only the groups they administer.
	 *
	 * Front-end product forms (BuddyForms WooCommerce Form Elements) also save the groups, for users who cannot edit products in the admin.
	 *
	 * @return bool
	 */
	public static function current_user_can_assign_any_group() {
		return current_user_can( 'edit_products' );
	}

	/**
	 * Whether the current user can add the given group to a product.
	 *
	 * @param int $group_id Group ID.
	 *
	 * @return bool
	 */
	public static function current_user_can_assign_group( $group_id ) {
		if ( self::current_user_can_assign_any_group() ) {
			return true;
		}

		$user_id  = get_current_user_id();
		$group_id = absint( $group_id );
		if ( empty( $user_id ) || empty( $group_id ) || ! function_exists( 'groups_is_user_admin' ) ) {
			return false;
		}

		return (bool) groups_is_user_admin( $user_id, $group_id );
	}

	/**
	 * Keep only the submitted group settings the current user may save.
	 *
	 * Users who can edit products keep every group. Other users keep the groups they administer, and the settings already
	 * saved on the product for any other group stay as they were.
	 *
	 * @param mixed $groups     Decoded group settings, as submitted.
	 * @param int   $product_id Product ID.
	 *
	 * @return array
	 */
	public static function filter_submitted_groups( $groups, $product_id ) {
		if ( ! is_array( $groups ) ) {
			return array();
		}

		if ( self::current_user_can_assign_any_group() ) {
			return $groups;
		}

		$saved   = self::get_saved_group_settings( $product_id );
		$allowed = array();
		foreach ( $groups as $group ) {
			if ( ! is_object( $group ) || empty( $group->group_id ) ) {
				continue;
			}
			$key = self::get_group_setting_key( $group );
			if ( self::current_user_can_assign_group( $group->group_id ) ) {
				$allowed[] = $group;
			} elseif ( isset( $saved[ $key ] ) ) {
				$allowed[] = $saved[ $key ];
			}
		}

		return $allowed;
	}

	/**
	 * Group settings saved on a product and its variations, keyed by group and variation.
	 *
	 * @param int $product_id Product ID.
	 *
	 * @return array
	 */
	private static function get_saved_group_settings( $product_id ) {
		$post_ids = array( absint( $product_id ) );
		$product  = wc_get_product( $product_id );
		if ( ! empty( $product ) && $product->is_type( 'variable' ) ) {
			$post_ids = array_merge( $post_ids, $product->get_children() );
		}

		$saved = array();
		foreach ( $post_ids as $post_id ) {
			$groups_json = get_post_meta( $post_id, '_wc4bp_groups_json', true );
			if ( empty( $groups_json ) ) {
				continue;
			}
			$groups = json_decode( html_entity_decode( $groups_json ) );
			if ( ! is_array( $groups ) ) {
				continue;
			}
			foreach ( $groups as $group ) {
				if ( is_object( $group ) && ! empty( $group->group_id ) ) {
					$saved[ self::get_group_setting_key( $group ) ] = $group;
				}
			}
		}

		return $saved;
	}

	/**
	 * Key of a group setting: the group and, for variations, the variation.
	 *
	 * @param stdClass $group Group setting.
	 *
	 * @return string
	 */
	private static function get_group_setting_key( $group ) {
		$variation = isset( $group->variation ) ? absint( $group->variation ) : 0;

		return absint( $group->group_id ) . ':' . $variation;
	}

	/**
	 * Get group save in the configuration by his id belong to product
	 *
	 * @param $product_id
	 * @param $group_id
	 *
	 * @return bool|stdClass
	 */
	protected function get_product_group( $product_id, $group_id ) {
		$option_groups = $this->get_product_groups( $product_id );
		foreach ( $option_groups as $option_group ) {
			if ( intval( $option_group->group_id ) === intval( $group_id ) ) {
				return $option_group;
			}
		}

		return false;
	}
}