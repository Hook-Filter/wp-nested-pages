/**
* The block editor's links back to the post type's list (its back button, Exit editor
* in the post lock dialog, and so on) go to the default list, edit.php?post_type=page.
* When Nested Pages replaces the default menu for the post type, point them at the
* nested listing instead (app/Entities/AdminMenu/BlockEditorLink.php).
*
* The editor draws these links when it needs them, so links are checked as they're
* added (and when their href changes), by their URL rather than their class names,
* which change between WordPress versions. The admin menu (with its "Default Pages"
* link) and the admin bar are left alone.
*/
(function(){
	var data = window.nestedpagesEditorBackLink;
	if ( !data || !data.url || !data.postType ) return;

	// Is this a link to the post type's default list: edit.php?post_type=x, and nothing else?
	function isDefaultList(href)
	{
		var url;
		try {
			url = new URL(href, window.location.href);
		} catch (e) {
			return false;
		}
		if ( url.origin !== window.location.origin || !/\/edit\.php$/.test(url.pathname) ) return false;
		var other = false;
		url.searchParams.forEach(function(value, key){
			if ( key !== 'post_type' ) other = true;
		});
		if ( other ) return false;
		return ( url.searchParams.get('post_type') || 'post' ) === data.postType;
	}

	function rewrite(link)
	{
		if ( link.closest('#adminmenu, #wpadminbar') ) return;
		var href = link.getAttribute('href');
		if ( href && href !== data.url && isDefaultList(href) ) link.setAttribute('href', data.url);
	}

	function scan(root)
	{
		if ( root.nodeType !== 1 ) return;
		if ( root.matches('a[href]') ) rewrite(root);
		var links = root.querySelectorAll('a[href]');
		for ( var i = 0; i < links.length; i++ ) rewrite(links[i]);
	}

	function start()
	{
		scan(document.body);
		new MutationObserver(function(mutations){
			mutations.forEach(function(mutation){
				if ( mutation.type === 'attributes' ) {
					rewrite(mutation.target);
					return;
				}
				for ( var i = 0; i < mutation.addedNodes.length; i++ ) scan(mutation.addedNodes[i]);
			});
		}).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['href'] });
	}

	if ( document.body ) start();
	else document.addEventListener('DOMContentLoaded', start);
})();
