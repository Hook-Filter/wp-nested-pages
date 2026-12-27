<?php
namespace NestedPages\Entities\ProNotices;

/**
* Messages about Nested Pages Pro, shown only to people who can install plugins. The listing's
* messages are each hidden for good once dismissed (per user). Nothing is shown elsewhere in
* the admin, apart from two links in the plugin's row on the Plugins screen ("Upgrade to Pro" under
* its name and "Upgrade to Nested Pages Pro" under its description) and the Pro panel on the
* settings page (Views/settings/settings-general.php).
*
* - footer: a quiet line under the listing
* - large_site: above the listing, when it has more than 1,000 items
* - activate: above the listing, when Nested Pages Pro is installed but not active. It replaces
*   the other messages, and the settings panel and Plugins screen link change to match.
*
* To turn them all off (for client sites, for example):
* add_filter('nestedpages_pro_notices', '__return_false');
*/
class ProNotices
{
	/**
	* User meta with the dismissed message keys
	*/
	const DISMISSED_META = 'nestedpages_pro_notices_dismissed';

	/**
	* The messages people can dismiss
	*/
	const KEYS = ['footer', 'large_site', 'activate'];

	/**
	* Nested Pages Pro's page
	*/
	const URL = 'https://hookandfilter.com/products/nested-pages-pro';

	/**
	* The Pro page's URL with UTM parameters, so visits can be told apart by where the link was
	* @param string $placement utm_content: plugins-screen, settings, listing-footer or listing-large-site
	*/
	public static function url($placement)
	{
		return add_query_arg([
			'utm_source' => 'wp-nested-pages',
			'utm_medium' => 'plugin',
			'utm_campaign' => 'pro-upgrade',
			'utm_content' => $placement,
		], self::URL);
	}

	/**
	* The listing's post type
	* @var WP_Post_Type
	*/
	private $post_type;

	public function __construct($post_type)
	{
		$this->post_type = $post_type;
	}

	/**
	* Whether to show any message to the current user
	*/
	public function enabled()
	{
		if ( !current_user_can('install_plugins') ) return false;
		return (bool) apply_filters('nestedpages_pro_notices', true, $this->post_type);
	}

	/**
	* Whether the current user hid a message
	*/
	public function dismissed($key)
	{
		$dismissed = get_user_meta(get_current_user_id(), self::DISMISSED_META, true);
		return is_array($dismissed) && in_array($key, $dismissed, true);
	}

	/**
	* Hide a message for the current user, for good
	*/
	public static function dismiss($key)
	{
		if ( !in_array($key, self::KEYS, true) ) return false;
		$user_id = get_current_user_id();
		$dismissed = get_user_meta($user_id, self::DISMISSED_META, true);
		if ( !is_array($dismissed) ) $dismissed = [];
		if ( !in_array($key, $dismissed, true) ) $dismissed[] = $key;
		return (bool) update_user_meta($user_id, self::DISMISSED_META, $dismissed);
	}

	/**
	* Nested Pages Pro's plugin file (folder/file.php) if it's installed but not active, or null
	*/
	public static function inactivePro()
	{
		static $file = false;
		if ( $file !== false ) return $file;
		$file = null;
		if ( !function_exists('get_plugins') ) require_once ABSPATH . 'wp-admin/includes/plugin.php';
		foreach ( get_plugins() as $path => $data ){
			$is_pro = ( isset($data['TextDomain']) && $data['TextDomain'] === 'nested-pages-pro' ) || ( isset($data['Name']) && $data['Name'] === 'Nested Pages Pro' );
			if ( $is_pro && !is_plugin_active($path) && !is_plugin_active_for_network($path) ) return $file = $path;
		}
		return $file;
	}

	/**
	* Where "Activate Nested Pages Pro" goes: activates it in one click on single sites (Pro then
	* switches this plugin off), or the Plugins screen on multisite, where it may need network activation
	*/
	public static function activateUrl()
	{
		$file = self::inactivePro();
		if ( !$file || is_multisite() || !current_user_can('activate_plugin', $file) ) return admin_url('plugins.php');
		return wp_nonce_url(admin_url('plugins.php?action=activate&plugin=' . rawurlencode($file)), 'activate-plugin_' . $file);
	}

	/**
	* "Upgrade to Pro" in the plugin's row on the Plugins screen, after Settings
	* (plugin_action_links filter). Not when Pro is installed: its own row has Activate.
	*/
	public static function pluginsScreenLink($links)
	{
		if ( !current_user_can('install_plugins') || !apply_filters('nestedpages_pro_notices', true, null) ) return $links;
		if ( self::inactivePro() ) return $links;
		$link = '<a href="' . esc_url(self::url('plugins-screen')) . '" target="_blank" rel="noopener" style="font-weight:600;">' . esc_html__('Upgrade to Pro', 'wp-nested-pages') . '<span class="screen-reader-text"> ' . esc_html__('(opens in a new tab)', 'wp-nested-pages') . '</span></a>';
		array_splice($links, 1, 0, [$link]);
		return $links;
	}

	/**
	* "Upgrade to Nested Pages Pro" in the line under the plugin's description on the Plugins
	* screen (plugin_row_meta filter). Not when Pro is installed, like the link above.
	*/
	public static function pluginsScreenMeta($links, $file)
	{
		if ( !defined('NESTEDPAGES_URI') || $file !== plugin_basename(NESTEDPAGES_URI) ) return $links;
		if ( !current_user_can('install_plugins') || !apply_filters('nestedpages_pro_notices', true, null) ) return $links;
		if ( self::inactivePro() ) return $links;
		$links[] = '<a href="' . esc_url(self::url('plugins-row-meta')) . '" target="_blank" rel="noopener">' . esc_html__('Upgrade to Nested Pages Pro', 'wp-nested-pages') . '<span class="screen-reader-text"> ' . esc_html__('(opens in a new tab)', 'wp-nested-pages') . '</span></a>';
		return $links;
	}

	/**
	* The message above the listing, if one applies
	*/
	public function top()
	{
		if ( !$this->enabled() ) return '';
		if ( self::inactivePro() ) return $this->dismissed('activate') ? '' : $this->activate();
		if ( $this->showLargeSite() ) return $this->largeSite();
		return '';
	}

	/**
	* The line under the listing
	*/
	public function footer()
	{
		if ( !$this->enabled() || $this->dismissed('footer') || self::inactivePro() ) return '';
		$text = sprintf(
			/* translators: %s: Nested Pages Pro */
			esc_html__('%s adds undo, structure history, automatic redirects and a listing built for large sites.', 'wp-nested-pages'),
			'<strong>Nested Pages Pro</strong>'
		);
		$out = '<div class="np-pro-footer" data-np-pro-notice="footer">';
		$out .= '<p>' . $text . ' ' . $this->link(__('See what’s in Pro', 'wp-nested-pages'), 'listing-footer') . '</p>';
		$out .= $this->dismissButton(__('Hide', 'wp-nested-pages'));
		$out .= '</div>';
		return $out;
	}

	/**
	* Above the listing when it's long: the free listing slows down with thousands of rows
	*/
	private function showLargeSite()
	{
		if ( $this->dismissed('large_site') ) return false;
		return $this->itemCount() > (int) apply_filters('nestedpages_pro_notice_large_site', 1000);
	}

	private function largeSite()
	{
		$text = sprintf(
			/* translators: %s: the number of items in the list, such as 1,250 */
			esc_html__('This list has %s items. Nested Pages Pro’s listing is built for sites this size: in our tests with 5,000 pages, it was ready to use in about 1.5 seconds, instead of about 30.', 'wp-nested-pages'),
			esc_html(number_format_i18n($this->itemCount()))
		);
		return $this->box('large_site', $text);
	}

	/**
	* Above the listing when Pro is installed but not active: bought and uploaded, not switched on
	*/
	private function activate()
	{
		$out = '<div class="np-pro-notice" data-np-pro-notice="activate">';
		$out .= '<p>' . esc_html__('Nested Pages Pro is installed but not active. Activate it to replace this version: your settings carry over.', 'wp-nested-pages') . ' ';
		$out .= '<a href="' . esc_url(self::activateUrl()) . '">' . esc_html__('Activate Nested Pages Pro', 'wp-nested-pages') . '</a></p>';
		$out .= $this->dismissButton(__('Dismiss', 'wp-nested-pages'));
		$out .= '</div>';
		return $out;
	}

	/**
	* Published, scheduled, draft, pending and private items of the post type
	*/
	private function itemCount()
	{
		static $counts = [];
		$name = $this->post_type->name;
		if ( isset($counts[$name]) ) return $counts[$name];
		$by_status = wp_count_posts($name);
		$total = 0;
		foreach ( ['publish', 'future', 'draft', 'pending', 'private'] as $status ){
			if ( isset($by_status->$status) ) $total += (int) $by_status->$status;
		}
		return $counts[$name] = $total;
	}

	private function box($key, $text)
	{
		$out = '<div class="np-pro-notice" data-np-pro-notice="' . esc_attr($key) . '">';
		$out .= '<p>' . $text . ' ' . $this->link(__('Learn more about Nested Pages Pro', 'wp-nested-pages'), 'listing-' . str_replace('_', '-', $key)) . '</p>';
		$out .= $this->dismissButton(__('Dismiss', 'wp-nested-pages'));
		$out .= '</div>';
		return $out;
	}

	private function link($text, $placement)
	{
		return '<a href="' . esc_url(self::url($placement)) . '" target="_blank" rel="noopener">' . esc_html($text) . '<span class="screen-reader-text"> ' . esc_html__('(opens in a new tab)', 'wp-nested-pages') . '</span></a>';
	}

	private function dismissButton($text)
	{
		return '<button type="button" class="np-pro-notice-dismiss" data-np-pro-notice-dismiss>' . esc_html($text) . '<span class="screen-reader-text"> ' . esc_html__('this message about Nested Pages Pro', 'wp-nested-pages') . '</span></button>';
	}
}
