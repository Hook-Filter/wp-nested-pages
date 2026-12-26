<?php
$allowsorting = get_option('nestedpages_allowsorting', []);
$allowsortview = $this->settings->sortViewEnabled();
if ( $allowsorting == "" ) $allowsorting = [];
$sync_status = ( $this->settings->menuSyncEnabled() ) ? __('Currently Enabled', 'wp-nested-pages') : __('Currently Disabled', 'wp-nested-pages');
?>
<div class="nestedpages-settings-general-wrapper">
	<div class="nestedpages-settings-table">
		<form method="post" enctype="multipart/form-data" action="options.php">
		<?php settings_fields( 'nestedpages-general' ); ?>
		<div class="row-container">
			<div class="row">
				<div class="description">
					<p><strong><?php _e('Nested Pages Version', 'wp-nested-pages'); ?></strong></p>
				</div>
				<div class="field">
					<p><?php echo get_option('nestedpages_version'); ?></p>
				</div>
			</div><!-- .row -->

			<div class="row">
				<div class="description">
					<p><strong><?php _e('Display Options', 'wp-nested-pages'); ?></strong></p>
				</div>
				<div class="field">
					<p><label>
						<input type="checkbox" name="nestedpages_ui[datepicker]" value="true" <?php if ( $this->settings->datepickerEnabled() ) echo 'checked'; ?> />
						<?php _e('Enable Date Picker in Quick Edit', 'wp-nested-pages'); ?>
					</label></p>
					<p><label>
						<input type="checkbox" name="nestedpages_ui[non_indent]" value="true" <?php if ( $this->settings->nonIndentEnabled() ) echo 'checked'; ?> />
						<?php _e('Use the classic (non-indented) hierarchy display.', 'wp-nested-pages'); ?>
					</label></p>
				</div>
			</div><!-- .row -->

			<div class="row">
				<div class="description">
					<p><strong><?php _e('Menu Sync', 'wp-nested-pages'); ?></strong></p>
				</div>
				<div class="field">
					<?php if ( !$this->settings->menusDisabled() ) : ?>
					<p data-menu-enabled-option data-menu-hide-checkbox>
					<label>
						<input type="checkbox" name="nestedpages_ui[hide_menu_sync]" value="true" <?php if ( $this->settings->hideMenuSync() && !$this->settings->menusDisabled() ) echo 'checked'; ?> />
						<?php printf(__('Hide Menu Sync Checkbox (%s)', 'wp-nested-pages'), esc_html($sync_status)); ?>
					</label>
					</p>
					<p data-menu-enabled-option data-menu-private>
					<label>
						<input type="checkbox" name="nestedpages_ui[include_private]" value="true" <?php if ( $this->settings->privateMenuEnabled() && !$this->settings->menusDisabled() ) echo 'checked'; ?> />
						<?php _e('Include private items in the menu.', 'wp-nested-pages'); ?>
					</label>
					</p>
					<?php endif; ?>
					<p data-menu-enabled-option data-menu-disable-auto>
					<label>
						<input type="checkbox" name="nestedpages_ui[manual_menu_sync]" value="true" <?php if ( $this->settings->autoMenuDisabled() && !$this->settings->menusDisabled() ) echo 'checked'; ?> data-menu-disable-auto-checkbox />
						<?php _e('Manually sync menu.', 'wp-nested-pages'); ?><br>
					</label>
					</p>
					<p>
					<label>
						<input type="checkbox" name="nestedpages_ui[manual_page_order_sync]" value="true" <?php if ( $this->settings->autoPageOrderDisabled() ) echo 'checked'; ?> />
						<?php _e('Manually sync page order.', 'wp-nested-pages'); ?>
					</label>
					</p>
					<p data-menu-enabled-option data-menu-disable-auto>
					<label>
						<input type="checkbox" name="nestedpages_ui[menu_sync_default_hide]" value="true" <?php if ( $this->settings->defaultHideInNav() ) echo 'checked'; ?> />
						<?php _e('Default new pages to hide in nav menu.', 'wp-nested-pages'); ?>
					</label>
					</p>
					<p>
					<label>
						<input type="checkbox" name="nestedpages_disable_menu" value="true" <?php if ( $this->settings->menusDisabled() ) echo 'checked'; ?> data-disable-menu-checkbox />
						<?php _e('Disable menu sync completely', 'wp-nested-pages'); ?>
					</label>
					</p>
				</div>
			</div><!-- .row -->

			<div class="row">
				<div class="description">
					<p><strong><?php _e('Allow Page Sorting', 'wp-nested-pages'); ?></strong></p>
					<p><?php _e('Page sorting capability is also controlled through the nestedpages_sorting_$type capability', 'wp-nested-pages'); ?></p>
				</div>
				<div class="field">
					<?php foreach ( $this->user_repo->allRoles() as $role ) : ?>
					<label>
						<input type="checkbox" name="nestedpages_allowsorting[]" value="<?php echo $role['name']; ?>" <?php if ( in_array($role['name'], $allowsorting) ) echo 'checked'; ?> >
						<?php echo esc_html($role['label']); ?>
					</label>
					<br />
					<?php endforeach; ?>
					<input type="hidden" name="nestedpages_menusync" value="<?php echo get_option('nestedpages_menusync'); ?>">
					<p><em><?php _e('Admins always have sorting ability.', 'wp-nested-pages'); ?></em></p>
				</div>
			</div><!-- .row -->

			<div class="row">
				<div class="description">
					<p><strong><?php _e('Allow Sort View', 'wp-nested-pages'); ?></strong></p>
					<p><?php _e('Sort view access is also filterable through the nestedpages_sort_view_$type filter.', 'wp-nested-pages'); ?></p>
				</div>
				<div class="field">
					<input type="hidden" name="nestedpages_allowsortview[]" value="<?php echo 'administrator'; ?>" >
					<?php foreach ( $this->user_repo->allRoles(['Administrator']) as $role ) : ?>
					<label>
						<?php
						$checked = false;
						if ( !$allowsortview ) $checked = true;
						if ( is_array($allowsortview) && in_array($role['name'], $allowsortview) ) $checked = true;
						?>
						<input type="checkbox" name="nestedpages_allowsortview[]" value="<?php echo $role['name']; ?>" <?php if ( $checked ) echo 'checked'; ?> >
						<?php echo esc_html($role['label']); ?>
					</label>
					<br />
					<?php endforeach; ?>
					<p><em><?php _e('Admins may always view the sort view.', 'wp-nested-pages'); ?></em></p>
				</div>
			</div><!-- .row -->

			<div class="row">
				<div class="description">
					<p><strong><?php _e('Reset Plugin Settings', 'wp-nested-pages'); ?></strong></p>
					<p><?php _e('Warning: Resetting plugin settings will remove all menu settings, post type customizations, role customizations and any other Nested Pages settings. These will be replaced with the default settings. This action cannot be undone.', 'wp-nested-pages'); ?></p>
				</div>
				<div class="field">
					<p><button class="np-btn np-btn-trash" data-nestedpages-reset-settings><?php _e('Reset Nested Pages Settings', 'wp-nested-pages'); ?></button></p>
					<div class="nestedpages-reset-settings-complete" style="display:none;">
						<p><?php _e('Settings have been successfully reset.', 'wp-nested-pages'); ?></p>
					</div>
				</div>
			</div><!-- .row -->

			<div class="row">
				<div class="description">
					<p><strong><?php _e('Reset User Preferences', 'wp-nested-pages'); ?></strong></p>
					<p><?php _e('Toggle states are saved for each user. This action will clear these preferences for all users. If PHP errors appear within the nested view after an update, this may help clear them.', 'wp-nested-pages'); ?></p>
				</div>
				<div class="field">
					<div class="nestedpages-reset-user-prefs">
						<p>
							<button class="np-btn np-btn-trash" data-nestedpages-reset-user-prefs><?php _e('Reset User Preferences', 'wp-nested-pages'); ?></button>
						</p>
					</div>
					<div class="nestedpages-reset-user-prefs-complete" style="display:none;">
						<p><?php _e('User preferences have been successfully reset.', 'wp-nested-pages'); ?></p>
					</div>
				</div>
			</div><!-- .row -->
			<div class="row submit">
				<?php submit_button(); ?>
			</div>
		</div><!-- .row-container -->
		</form>
	</div><!-- .nestedpages-settings-table -->

	<?php if ( current_user_can('install_plugins') && apply_filters('nestedpages_pro_notices', true, null) ) : ?>
	<div class="nestedpages-settings-support nestedpages-settings-pro">
		<div class="inner">
			<h3>Nested Pages Pro</h3>
			<h4><?php esc_html_e('Everything in Nested Pages, plus:', 'wp-nested-pages'); ?></h4>
			<ul>
				<li><?php esc_html_e('Undo for moves and for Trash', 'wp-nested-pages'); ?></li>
				<li><?php esc_html_e('Structure history, with one-click restore', 'wp-nested-pages'); ?></li>
				<li><?php esc_html_e('Automatic redirects when a page moves or its slug changes', 'wp-nested-pages'); ?></li>
				<li><?php esc_html_e('A listing that stays fast with thousands of pages', 'wp-nested-pages'); ?></li>
				<li><?php esc_html_e('Menu sync for block themes’ Navigation block', 'wp-nested-pages'); ?></li>
				<li><?php esc_html_e('Saved views, your choice of columns, and moving several pages at once', 'wp-nested-pages'); ?></li>
				<li><?php esc_html_e('Export and import of the page tree', 'wp-nested-pages'); ?></li>
			</ul>
			<?php if ( NestedPages\Entities\ProNotices\ProNotices::inactivePro() ) : ?>
			<p style="margin-bottom:0;"><a href="<?php echo esc_url(NestedPages\Entities\ProNotices\ProNotices::activateUrl()); ?>" class="support-button"><?php esc_html_e('Activate Nested Pages Pro', 'wp-nested-pages'); ?></a></p>
			<p class="nestedpages-settings-pro-note"><?php esc_html_e('Nested Pages Pro is installed. Activating it replaces this version, and your settings carry over.', 'wp-nested-pages'); ?></p>
			<?php else : ?>
			<p style="margin-bottom:0;"><a href="<?php echo esc_url(NestedPages\Entities\ProNotices\ProNotices::url('settings')); ?>" target="_blank" rel="noopener" class="support-button"><?php esc_html_e('Upgrade to Pro', 'wp-nested-pages'); ?><span class="screen-reader-text"> <?php esc_html_e('(opens in a new tab)', 'wp-nested-pages'); ?></span></a></p>
			<p class="nestedpages-settings-pro-note"><?php esc_html_e('Your settings carry over when you upgrade.', 'wp-nested-pages'); ?></p>
			<?php endif; ?>
		</div><!-- .inner -->
	</div><!-- .nestedpages-settings-pro -->
	<?php endif; ?>

</div><!-- .nestedpages-general-wrapper -->
