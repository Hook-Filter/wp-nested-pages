<?php
namespace NestedPages\Entities\NavMenu;

/**
* A menu Navigation Label as the user may save it, by WordPress's own rules for menu item
* titles (issue #383).
*
* Navigation labels and link titles become the synced menu's item titles, which WordPress
* shows as HTML, so an icon (<i class="fa-solid fa-house"></i> Home) works there, as it
* does on Appearance > Menus. Users who may post unfiltered HTML keep the label as typed;
* for others, WordPress's rules for saved titles apply (wp_filter_kses on title_save_pre),
* which keep simple tags but not attributes such as class. Before, every tag was stripped.
*/
class NavLabel
{
	public static function clean($label)
	{
		$label = trim((string) $label);
		if ( $label === '' ) return '';
		if ( current_user_can('unfiltered_html') ) return $label;
		return trim(wp_kses($label, 'title_save_pre'));
	}
}
