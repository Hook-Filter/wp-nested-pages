<?php
namespace NestedPages\Entities\AdminMenu;

use NestedPages\Entities\AdminMenu\EnabledMenus;
use NestedPages\Entities\AdminMenu\AdminSubmenuExpander;
use NestedPages\Entities\AdminMenu\BlockEditorLink;

/**
* Admin Menus
* @since 1.2.1
*/
class AdminMenu 
{
	public function __construct()
	{
		add_action('admin_menu', [$this, 'setMenus']);
		add_action('admin_head', [$this, 'expandSubMenus']);
		// The block editor's back links go to the nested listing
		new BlockEditorLink;
	}

	/**
	* Other Post Types
	*/
	public function setMenus()
	{
		new EnabledMenus;
	}

	/**
	* Expand Submenus
	*/
	public function expandSubMenus()
	{
		new AdminSubmenuExpander;
	}
}