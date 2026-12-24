<?php
namespace NestedPages\Entities\Listing;

/**
* The Comments row action's count, worked out for every row of the listing at once.
*
* wp_count_comments() runs five COUNT queries per post (one per comment status), and its
* cache starts empty on every page load, so a list of posts with comments open (posts
* have them open by default) ran five queries a row. The count it gives (total_comments:
* approved, pending and spam) is the post's comment_count (approved, kept up to date by
* WordPress) plus its pending and spam comments, which one grouped query counts here.
*
* Products keep wp_count_comments(): WooCommerce leaves reviews out of comment queries,
* so its count differs from comment_count. The nestedpages_batch_comment_counts filter
* (bool, post type name) turns this on or off for a post type.
*/
class CommentCounts
{
	/**
	* @var array post ID => count
	*/
	private static $counts = array();

	/**
	* Count the comments of these posts (the ones with comments open) in one query
	* @param array $posts WP_Post objects
	* @param string $post_type
	*/
	public static function prime($posts, $post_type)
	{
		$batch = ( $post_type !== 'product' );
		if ( !apply_filters('nestedpages_batch_comment_counts', $batch, $post_type) ) return;
		$approved = array();
		foreach ( (array) $posts as $post ){
			if ( $post instanceof \WP_Post && $post->comment_status === 'open' ) $approved[$post->ID] = intval($post->comment_count);
		}
		if ( empty($approved) ) return;
		global $wpdb;
		$others = array();
		foreach ( array_chunk(array_keys($approved), 1000) as $chunk ){
			$in = implode(',', array_map('intval', $chunk));
			$rows = $wpdb->get_results("SELECT comment_post_ID AS id, COUNT(*) AS n FROM $wpdb->comments WHERE comment_post_ID IN ($in) AND comment_approved IN ('0', 'spam') GROUP BY comment_post_ID");
			foreach ( $rows as $row ) $others[intval($row->id)] = intval($row->n);
		}
		foreach ( $approved as $id => $count ){
			self::$counts[$id] = $count + ( isset($others[$id]) ? $others[$id] : 0 );
		}
	}

	/**
	* A post's comment count (wp_count_comments()'s total_comments): a wp_count_comments
	* filter's answer when there is one, the count worked out in prime(), or
	* wp_count_comments()
	*/
	public static function total($post_id)
	{
		$filtered = apply_filters('wp_count_comments', array(), $post_id);
		if ( !empty($filtered) && isset($filtered->total_comments) ) return intval($filtered->total_comments);
		if ( isset(self::$counts[$post_id]) ) return self::$counts[$post_id];
		return intval(wp_count_comments($post_id)->total_comments);
	}
}
