<?php
namespace NestedPages\Form\Listeners;

use NestedPages\Entities\ProNotices\ProNotices;

/**
* Hide a message about Nested Pages Pro for the current user, for good
*/
class DismissProNotice extends BaseHandler
{
	public function __construct()
	{
		parent::__construct();
		$this->dismiss();
		$this->sendResponse();
	}

	private function dismiss()
	{
		$key = isset($this->data['notice']) ? sanitize_key($this->data['notice']) : '';
		if ( !in_array($key, ProNotices::KEYS, true) ){
			$this->response = ['status' => 'error', 'message' => __('Unknown message.', 'wp-nested-pages')];
			return;
		}
		ProNotices::dismiss($key);
		$this->response = ['status' => 'success'];
	}
}
