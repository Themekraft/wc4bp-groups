<?php

/**
 * @package        WordPress
 * @subpackage     BuddyPress, Woocommerce, WC4BP
 * @author         ThemKraft Dev Team
 * @copyright      2017, Themekraft
 * @link           http://themekraft.com/store/woocommerce-buddypress-integration-wordpress-plugin/
 * @license        http://www.opensource.org/licenses/gpl-2.0.php GPL License
 */
if (!defined('ABSPATH')) {
	exit;
}

class wc4bp_groups_manager
{
	private static $plugin_slug = 'wc4bp_groups';
	protected static $version = '1.4.15';

	public function __construct()
	{
		require_once WC4BP_GROUP_CLASSES_PATH . 'wc4bp_groups_log.php';
		new wc4bp_groups_log();
		try {
			// loading_dependency
			require_once WC4BP_GROUP_CLASSES_PATH . 'wc4bp_groups_woo_base.php';
			require_once WC4BP_GROUP_CLASSES_PATH . 'wc4bp_groups_model.php';
			require_once WC4BP_GROUP_CLASSES_PATH . 'wc4bp_groups_woo.php';
			new wc4bp_groups_model();
			new wc4bp_groups_woo();
			if (wc4bp_groups_required::is_woo_subscription_active()) {
				require_once WC4BP_GROUP_CLASSES_PATH . 'wc4bp_groups_woo_subscription.php';
				new wc4bp_groups_woo_subscription();
			}

			add_action('admin_enqueue_scripts', array($this, 'enqueue_js'));
			add_action('admin_enqueue_scripts', array($this, 'enqueue_style'));

			add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));

			if (wc4bp_groups_required::is_woo_elem_active()) {
				require_once WC4BP_GROUP_CLASSES_PATH . 'wc4bp_groups_woo_elem_integration.php';
				new wc4bp_groups_woo_elem_integration();
			}
		} catch (Exception $ex) {
			wc4bp_groups_log::log(array(
				'action' => get_class($this),
				'object_type' => wc4bp_groups_manager::getSlug(),
				'object_subtype' => 'loading_dependency',
				'object_name' => $ex->getMessage(),
			));
		}
	}

	/**
	 * Add scripts to the frontend in the product page.
	 *
	 * @param $hook
	 */
	public function enqueue_scripts($hook)
	{
		global $post;
		if (isset($post) && isset($post->post_type) && $post->post_type == 'product') {
			wp_register_script('wc4bp_groups_frontend', WC4BP_GROUP_JS_PATH . 'wc4bp-groups-frontend.js', array('jquery'), wc4bp_groups_manager::getVersion());
			wp_enqueue_script('wc4bp_groups_frontend');
		}
	}

	/**
	 * Include styles in admin
	 *
	 * @param $hook
	 * @param bool $force
	 */
	public static function enqueue_style($hook, $force = false)
	{
		global $post;
		if ((($hook == 'post.php' || $hook == 'post-new.php') && $post->post_type == 'product') || $force) {
			wp_enqueue_style('jquery');
			wp_enqueue_style('wc4bp-groups', WC4BP_GROUP_CSS_PATH . 'wc4bp-groups.css', array(), wc4bp_groups_manager::getVersion());
		}
	}

	/**
	 * Include script
	 *
	 * @param $hook
	 * @param bool $force
	 */
	public static function enqueue_js($hook, $force = false)
	{
		global $post;
		if ((($hook == 'post.php' || $hook == 'post-new.php') && $post->post_type == 'product') || $force) {
			wp_register_script('wc4bp_groups', WC4BP_GROUP_JS_PATH . 'wc4bp-groups.js', array('jquery'), wc4bp_groups_manager::getVersion());
			wp_enqueue_script('wc4bp_groups');
			wp_localize_script('wc4bp_groups', 'wc4bp_groups', array(
				'ajax_url' => admin_url('admin-ajax.php'),
				// The BuddyForms submission screen in wp-admin renders product forms without a global post.
				'post_id' => ($post instanceof WP_Post) ? $post->ID : 0,
				'search_groups_nonce' => wp_create_nonce('wc4bp-nonce'),
				'is_force' => $force,
				'general_error' => wc4bp_groups_manager::translation('General Error, contact the admin. #1'),
				'remove' => wc4bp_groups_manager::translation('General Error, contact the admin. #2'),
			));
		}
	}

	/**
	 * Get plugins version
	 *
	 * @return mixed
	 */
	static function getVersion()
	{
		return self::$version;
	}

	/**
	 * Get plugins slug
	 *
	 * @return string
	 */
	static function getSlug()
	{
		return self::$plugin_slug;
	}

	/**
	 * Retrieve the translation for the plugins. Wrapper for @param $str
	 *
	 * @return string
	 * @see __()
	 */
	public static function translation($str)
	{
		return __($str, 'wc4bp_groups');
	}

	/**
	 * Display the translation for the plugins. Wrapper for @param $str
	 * @see _e()
	 */
	public static function echo_translation($str)
	{
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Bypass this.
		_e($str, 'wc4bp_groups');
	}

	/**
	 * Display the translation for the plugins.
	 *
	 * @param $str
	 */
	public static function echo_esc_attr_translation($str)
	{
		echo esc_attr(self::translation($str));
	}
}