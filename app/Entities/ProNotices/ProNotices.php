<?php
namespace NestedPages\Entities\ProNotices;

/**
* Messages about Nested Pages Pro, shown only to people who can install plugins. The listing's
* messages are each hidden for good once dismissed (per user). Nothing is shown elsewhere in
* the admin, apart from an "Upgrade to Pro" link in the plugin's row on the Plugins screen and
* the Pro panel on the settings page (Views/settings/settings-general.php).
*
* - footer: a quiet line under the listing
* - large_site: above the listing, when it has more than 1,000 items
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
	const KEYS = ['footer', 'large_site'];

	/**
	* Nested Pages Pro's page
	*/
	const URL = 'https://hookandfilter.com/products/nested-pages-pro';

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
	* "Upgrade to Pro" in the plugin's row on the Plugins screen, after Settings
	* (plugin_action_links filter)
	*/
	public static function pluginsScreenLink($links)
	{
		if ( !current_user_can('install_plugins') || !apply_filters('nestedpages_pro_notices', true, null) ) return $links;
		$link = '<a href="' . esc_url(self::URL) . '" target="_blank" rel="noopener" style="font-weight:600;">' . esc_html__('Upgrade to Pro', 'wp-nested-pages') . '<span class="screen-reader-text"> ' . esc_html__('(opens in a new tab)', 'wp-nested-pages') . '</span></a>';
		array_splice($links, 1, 0, [$link]);
		return $links;
	}

	/**
	* The message above the listing, if one applies
	*/
	public function top()
	{
		if ( !$this->enabled() ) return '';
		if ( $this->showLargeSite() ) return $this->largeSite();
		return '';
	}

	/**
	* The line under the listing
	*/
	public function footer()
	{
		if ( !$this->enabled() || $this->dismissed('footer') ) return '';
		$text = sprintf(
			/* translators: %s: Nested Pages Pro */
			esc_html__('%s adds undo, structure history, automatic redirects and a listing built for large sites.', 'wp-nested-pages'),
			'<strong>Nested Pages Pro</strong>'
		);
		$out = '<div class="np-pro-footer" data-np-pro-notice="footer">';
		$out .= '<p>' . $text . ' ' . $this->link(__('See what’s in Pro', 'wp-nested-pages')) . '</p>';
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
		$out .= '<p>' . $text . ' ' . $this->link(__('Learn more about Nested Pages Pro', 'wp-nested-pages')) . '</p>';
		$out .= $this->dismissButton(__('Dismiss', 'wp-nested-pages'));
		$out .= '</div>';
		return $out;
	}

	private function link($text)
	{
		return '<a href="' . esc_url(self::URL) . '" target="_blank" rel="noopener">' . esc_html($text) . '<span class="screen-reader-text"> ' . esc_html__('(opens in a new tab)', 'wp-nested-pages') . '</span></a>';
	}

	private function dismissButton($text)
	{
		return '<button type="button" class="np-pro-notice-dismiss" data-np-pro-notice-dismiss>' . esc_html($text) . '<span class="screen-reader-text"> ' . esc_html__('this message about Nested Pages Pro', 'wp-nested-pages') . '</span></button>';
	}
}
