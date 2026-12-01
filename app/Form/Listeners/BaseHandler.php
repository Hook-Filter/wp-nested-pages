<?php 
namespace NestedPages\Form\Listeners;

use NestedPages\Entities\NavMenu\NavMenuSyncListing;
use NestedPages\Entities\Post\PostRepository;
use NestedPages\Entities\Post\PostUpdateRepository;
use NestedPages\Entities\User\UserRepository;
use NestedPages\Entities\PluginIntegration\IntegrationFactory;
use NestedPages\Config\SettingsRepository;

/**
* Base Form Handler Class
*/
abstract class BaseHandler 
{
	/**
	* Nonce
	* @var string
	*/
	protected $nonce;

	/**
	* Form Data
	* @var array
	*/
	protected $data;

	/**
	* Post Repo
	* @var object
	*/
	protected $post_repo;

	/**
	* User Repo
	* @var object
	*/
	protected $user;

	/**
	* Post Update Repo
	*/
	protected $post_update_repo;

	/**
	* Response
	* @var array;
	*/
	protected $response;

	/**
	* URL to redirect to
	* @var string
	*/
	protected $url;

	/**
	* Plugin Integrations
	* @var object;
	*/
	protected $integrations;

	/**
	* Settings Repo
	* @var object;
	*/
	protected $settings;


	public function __construct()
	{
		$this->post_repo = new PostRepository;
		$this->post_update_repo = new PostUpdateRepository;
		$this->user = new UserRepository;
		$this->integrations = new IntegrationFactory;
		$this->settings = new SettingsRepository;
		$this->setData();
		$this->validateNonce();
	}

	/**
	* Set the Form Data
	*/
	protected function setData()
	{
		$this->nonce = sanitize_text_field($_POST['nonce']);
		$data = [];		
		foreach( $_POST as $key => $value ){
			$data[$key] = $value;
		}
		$this->data = $data;
	}

	/**
	* Validate the Nonce
	*/
	protected function validateNonce()
	{
		if ( ! wp_verify_nonce( $this->nonce, 'nestedpages-nonce' ) ){
			$this->response = [ 'status' => 'error', 'message' => __('Invalid Nonce', 'wp-nested-pages') ];
			$this->sendResponse();
			die();
		}
	}

	/**
	* Sync the Nav Menu
	* @param bool $force - Run the sync regardless of the auto-sync setting (manual sync)
	*/
	protected function syncMenu($force = false)
	{
		if ( get_option('nestedpages_disable_menu') == 'true' ) return;
		// Manual sync mode: only the manual sync button syncs. Don't touch the auto-sync preference.
		if ( !$force && $this->settings->autoMenuDisabled() ) return;
		if ( !$force && get_option('nestedpages_menusync') !== 'sync' ) return;

		if ( isset($_POST['post_type']) && $_POST['post_type'] == 'page' ) {
			if ( !$force ){
				if ( !isset($_POST['syncmenu']) || $_POST['syncmenu'] !== 'sync' ){
					return update_option('nestedpages_menusync', 'nosync');
				}
				update_option('nestedpages_menusync', 'sync');
			}
			try {
				$menu = new NavMenuSyncListing;
				$menu->sync();
			} catch ( \Exception $e ){
				return $this->exception($e->getMessage());
			}
			return;
		}
	}

	/**
	* Send a Generic Success Message
	*/
	protected function sendErrorResponse($message = null)
	{
		$message = ( $message ) ? $message : __('There was an error updating the page.', 'wp-nested-pages');
		$this->response = [
			'status' => 'error', 
			'message' => $message 
		];
		$this->sendResponse();
	}

	/**
	* Send Error from Exception
	*/
	protected function exception($message)
	{
		return wp_send_json([
			'status' => 'error',
			'message' => $message
		]);
	}

	/**
	* Return Response
	*/
	protected function sendResponse()
	{
		return wp_send_json($this->response);
	}

	/**
	* Redirect to new URL
	*/
	protected function redirect()
	{
		wp_safe_redirect($this->url);
	}
}