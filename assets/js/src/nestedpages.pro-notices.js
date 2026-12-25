var NestedPages = NestedPages || {};

/**
* Dismiss a message about Nested Pages Pro (hidden for good for this user)
* @package Nested Pages
*/
NestedPages.ProNotices = function()
{
	var plugin = this;
	var $ = jQuery;

	plugin.bindEvents = function()
	{
		$(document).on('click', '[data-np-pro-notice-dismiss]', function(e){
			e.preventDefault();
			plugin.dismiss($(this).closest('[data-np-pro-notice]'));
		});
	}

	plugin.dismiss = function(notice)
	{
		var key = notice.attr('data-np-pro-notice');
		// Hide it right away: saving the choice is all that's left to do
		notice.fadeOut(150, function(){ notice.remove(); });
		$.ajax({
			url: NestedPages.jsData.ajaxurl,
			type: 'post',
			datatype: 'json',
			data: {
				action : NestedPages.formActions.dismissProNotice,
				nonce : NestedPages.jsData.nonce,
				notice : key
			}
		});
	}

	return plugin.bindEvents();
}
