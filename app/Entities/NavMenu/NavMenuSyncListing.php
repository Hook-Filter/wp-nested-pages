<?php
namespace NestedPages\Entities\NavMenu;

use NestedPages\Entities\NavMenu\NavMenuSync;
use NestedPages\Helpers;
use NestedPages\Entities\Post\PostDataFactory;

/**
* Syncs the Generated Menu to Match the Listing
*/
class NavMenuSyncListing extends NavMenuSync 
{
	/**
	* Individual Post
	* @var array
	*/
	private $post;

	/**
	* Menu Position Count
	* @var int
	*/
	private $count = 0;

	/**
	* Private Pages Sync
	* @var bool
	*/
	private $private_enabled = false;

	/**
	* Post Data Factory
	*/
	private $post_factory;

	/**
	* The option that keeps two syncs from running at once
	*/
	const LOCK = 'nestedpages_menu_sync_lock';

	/**
	* Seconds a sync waits for one already running, and after which a lock counts as left
	* behind by a sync that stopped
	*/
	const LOCK_WAIT = 10;
	const LOCK_STALE = 60;

	/**
	* This request holds the lock (the sync calls itself for each level)
	* @var bool
	*/
	private static $locked = false;

	public function __construct()
	{
		parent::__construct();
		$this->private_enabled = $this->settings->privateMenuEnabled();
		$this->post_factory = new PostDataFactory;
	}

	/**
	* Recursive function loops through pages/links and their children
	*/
	public function sync($parent = 0, $menu_parent = 0, $nest_level = 0)
	{	
		// The first call (not the ones for each level) makes sure no other sync is running:
		// two at once would both add an item for a new page. Then it merges the duplicates
		// already in the menu, so each page has one item.
		if ( !self::$locked ) {
			if ( !self::lock() ) return;
			try {
				$this->mergeDuplicates();
				$this->sync($parent, $menu_parent, $nest_level);
			} finally {
				self::unlock();
			}
			return;
		}

		$post_types = ['page'];
		if ( !$this->integrations->plugins->wpml->installed ) $post_types[] = 'np-redirect';
		try {
			$this->count = $this->count + 1;
			$args = [
				'post_type' => $post_types,
				'posts_per_page' => -1,
				'post_status' => ['publish', 'pending', 'draft', 'private', 'future', 'trash'],
				'orderby' => 'menu_order',
				'order' => 'ASC',
				'post_parent' => $parent
			];
			$page_q = new \WP_Query(apply_filters('nestedpages_menu_sync', $args, $nest_level));
			if ( $page_q->have_posts() ) : while ( $page_q->have_posts() ) : $page_q->the_post();
				$nest_level++;
				global $post;
				$this->post = $this->post_factory->build($post);
				$this->syncPost($menu_parent, $nest_level);
			endwhile; endif; wp_reset_postdata();
		} catch ( \Exception $e ){
			throw new \Exception($e->getMessage());
		}
	}

	/**
	* Sync an individual item
	* @since 1.3.4
	*/
	private function syncPost($menu_parent, $nest_level)
	{
		// Get the Menu Item
		$query_type = ( $this->post->type == 'np-redirect' ) ? 'xfn' : 'object_id';
		$menu_item_id = $this->nav_menu_repo->getMenuItem($this->post->id, $query_type);
		if ( $this->post->nav_status == 'hide' ) return $this->removeItem($menu_item_id);
		if ( $this->post->post_status !== 'publish' && !$this->private_enabled ) return $this->removeItem($menu_item_id);
		$menu = $this->syncMenuItem($menu_parent, $menu_item_id);
		$this->sync( $this->post->id, $menu, $nest_level );
	}

	/**
	* Sync Link Menu Item
	* @since 1.1.4
	*/
	private function syncMenuItem($menu_parent, $menu_item_id)
	{
		$type = ( $this->post->nav_type ) ? $this->post->nav_type : 'custom';
		$object = ( $this->post->nav_object ) ? $this->post->nav_object : 'custom';
		$object_id = ( $this->post->nav_object_id  ) ? intval($this->post->nav_object_id) : null;
		$url = ( $type == 'custom' ) ? esc_url($this->post->content) : '';
		$xfn = $this->post->id;
		$title = ( $this->post->nav_title && $this->post->type == 'page' ) ? $this->post->nav_title : $this->post->title;
		
		// Compatibility for 1.4.1 - Reset Page links
		if ( $this->post->type == 'page' ){
			$type = 'post_type';
			$object = 'page';
			$object_id = $this->post->id;
			$xfn = 'page';
		}

		// WP 4.4 Fix, empty nav title attribute causing post_excerpt null error
		$attr_title = ( $this->post->nav_title_attr ) ? $this->post->nav_title_attr : '';

		$args = [
			'menu-item-title' => $title,
			'menu-item-position' => $this->count,
			'menu-item-url' => $url,
			'menu-item-attr-title' => $attr_title,
			'menu-item-status' => 'publish',
			'menu-item-classes' => ( $this->post->nav_css ) ? $this->post->nav_css : '',
			'menu-item-type' => $type,
			'menu-item-object' => $object,
			'menu-item-object-id' => $object_id,
			'menu-item-parent-id' => $menu_parent,
			'menu-item-xfn' => $xfn,
			'menu-item-target' => $this->post->link_target,
			'menu-item-description' => $this->nav_menu_repo->getMenuItem($menu_item_id, 'description')
		];

		$menu = wp_update_nav_menu_item($this->id, $menu_item_id, $args);

		if ( $this->post->nav_custom_url ) :
			$url = $this->post->nav_custom_url;
			update_post_meta( $menu, '_menu_item_url', $this->post->nav_custom_url );
		endif;

		return $menu;
	}

	/**
	* Each page gets one menu item. The sync finds a page's item by its xfn ("page"); an
	* item for the page added under Appearance > Menus doesn't have it, so the sync used to
	* add a second item, and two syncs at once could too (issue #290). So, before syncing:
	* - a page with no item of the sync's takes over (adopts) the oldest item for it;
	* - any other item for the same page is a duplicate: its child items move to the kept
	*   item, and it's deleted.
	* Items for anything else (custom links, posts, categories) are left alone.
	*/
	private function mergeDuplicates()
	{
		if ( !$this->id ) return;
		$ids = get_objects_in_term($this->id, 'nav_menu');
		if ( is_wp_error($ids) || empty($ids) ) return;
		$ids = array_map('intval', $ids);
		sort($ids);
		_prime_post_caches($ids, false, true);

		$pages = [];
		foreach ( $ids as $item_id ){
			if ( get_post_type($item_id) !== 'nav_menu_item' ) continue;
			if ( get_post_meta($item_id, '_menu_item_type', true) !== 'post_type' ) continue;
			if ( get_post_meta($item_id, '_menu_item_object', true) !== 'page' ) continue;
			$page_id = intval(get_post_meta($item_id, '_menu_item_object_id', true));
			if ( !$page_id ) continue;
			$pages[$page_id][] = [
				'id' => $item_id,
				'synced' => ( get_post_meta($item_id, '_menu_item_xfn', true) === 'page' )
			];
		}

		foreach ( $pages as $items ){
			// The sync's own item first, then the oldest
			usort($items, function($a, $b){
				if ( $a['synced'] !== $b['synced'] ) return $a['synced'] ? -1 : 1;
				return $a['id'] - $b['id'];
			});
			$keep = $items[0]['id'];
			if ( !$items[0]['synced'] ) update_post_meta($keep, '_menu_item_xfn', 'page');
			foreach ( array_slice($items, 1) as $duplicate ){
				foreach ( $ids as $item_id ){
					if ( intval(get_post_meta($item_id, '_menu_item_menu_item_parent', true)) === $duplicate['id'] ) {
						update_post_meta($item_id, '_menu_item_menu_item_parent', $keep);
					}
				}
				wp_delete_post($duplicate['id'], true);
			}
		}
	}

	/**
	* Take the sync lock: wait for a sync already running (up to LOCK_WAIT seconds), and
	* take over a lock left behind by one that stopped
	* @return bool
	*/
	private static function lock()
	{
		$deadline = microtime(true) + self::LOCK_WAIT;
		do {
			// add_option() only succeeds when the option doesn't exist: one request wins
			if ( add_option(self::LOCK, time(), '', 'no') ) {
				self::$locked = true;
				return true;
			}
			wp_cache_delete(self::LOCK, 'options');
			wp_cache_delete('notoptions', 'options');
			$since = intval(get_option(self::LOCK));
			if ( !$since || time() - $since > self::LOCK_STALE ) {
				delete_option(self::LOCK);
				continue;
			}
			usleep(200000);
		} while ( microtime(true) < $deadline );
		return false;
	}

	private static function unlock()
	{
		delete_option(self::LOCK);
		self::$locked = false;
	}
}
