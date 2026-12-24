<?php
namespace NestedPages\Entities\AdminMenu;

use NestedPages\Entities\PostType\PostTypeRepository;
use NestedPages\Entities\User\UserRepository;
use NestedPages\Helpers;

/**
* The block editor's links back to the post type's list (its back button, Exit editor in
* the post lock dialog) go to the nested listing when Nested Pages replaces the post
* type's default menu (assets/js/nestedpages.editor-back-link.js).
*
* Replaces a jQuery snippet that set the back button's href once on page load, through a
* class WordPress no longer uses (.edit-post-fullscreen-mode-close).
*/
class BlockEditorLink
{
	const HANDLE = 'nestedpages-editor-back-link';

	public function __construct()
	{
		add_action('enqueue_block_editor_assets', array($this, 'enqueue'));
	}

	public function enqueue()
	{
		$screen = function_exists('get_current_screen') ? get_current_screen() : null;
		if ( !$screen || $screen->base !== 'post' || !$screen->post_type ) return;
		$url = $this->listingUrl($screen->post_type);
		if ( !$url ) return;
		global $np_version;
		wp_enqueue_script(self::HANDLE, Helpers::plugin_url() . '/assets/js/nestedpages.editor-back-link.js', array(), $np_version, true);
		wp_add_inline_script(self::HANDLE, 'window.nestedpagesEditorBackLink = ' . wp_json_encode(array('postType' => $screen->post_type, 'url' => $url)) . ';', 'before');
	}

	/**
	* The nested listing's URL for a post type, when its default menu is replaced and the
	* user can see the nested view; null otherwise
	*/
	public function listingUrl($post_type)
	{
		$repo = new PostTypeRepository;
		// Only types Nested Pages lists: getSinglePostType() can't take others (patterns,
		// wp_block, are edited in the block editor too)
		$listed = $repo->getPostTypesObject();
		if ( !isset($listed[$post_type]) || empty($listed[$post_type]->replace_menu) ) return null;
		$type = $listed[$post_type];
		$user = new UserRepository;
		$user_can_view = apply_filters("nestedpages_sort_view_$post_type", $user->canViewSorting($post_type), $user->getRoles());
		if ( !$user_can_view ) return null;
		return admin_url('admin.php?page=' . $repo->getMenuSlug($type));
	}
}
