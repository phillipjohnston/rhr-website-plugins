<?php
// @wpacu-lite-sync skip (Lite has its own Page Options controls.)
if (! isset($data)) {
	exit; // no direct access
}
?>
<div class="wpacu-page-options-intro">
	<strong><?php esc_html_e('Page-specific optimization controls', 'wp-asset-clean-up'); ?></strong>
	<p><?php echo sprintf(esc_html__('Change how CSS and JavaScript load on this page, or turn off %s here to troubleshoot a conflict.', 'wp-asset-clean-up'), WPACU_PLUGIN_TITLE); ?></p>
</div>
<ul id="wpacu-page-options-ul">
	<li>
		<label for="wpacu_page_options_no_css_minify">
			<input type="checkbox" <?php if (isset($data['page_options']['no_css_minify']) && $data['page_options']['no_css_minify']) { echo 'checked="checked"'; } ?> id="wpacu_page_options_no_css_minify" name="<?php echo WPACU_PLUGIN_ID; ?>_page_options[no_css_minify]" value="1" />
			<span><strong><?php esc_html_e('Disable CSS minification', 'wp-asset-clean-up'); ?></strong><small><?php esc_html_e('Keep CSS files unminified on this page.', 'wp-asset-clean-up'); ?></small></span>
		</label>
	</li>
	<li>
		<label for="wpacu_page_options_no_css_optimize">
			<input type="checkbox" <?php if (isset($data['page_options']['no_css_optimize']) && $data['page_options']['no_css_optimize']) { echo 'checked="checked"'; } ?> id="wpacu_page_options_no_css_optimize" name="<?php echo WPACU_PLUGIN_ID; ?>_page_options[no_css_optimize]" value="1" />
			<span><strong><?php esc_html_e('Disable CSS combination', 'wp-asset-clean-up'); ?></strong><small><?php esc_html_e('Load CSS files separately on this page.', 'wp-asset-clean-up'); ?></small></span>
		</label>
	</li>
	<li>
		<label for="wpacu_page_options_no_js_minify">
			<input type="checkbox" <?php if (isset($data['page_options']['no_js_minify']) && $data['page_options']['no_js_minify']) { echo 'checked="checked"'; } ?> id="wpacu_page_options_no_js_minify" name="<?php echo WPACU_PLUGIN_ID; ?>_page_options[no_js_minify]" value="1" />
			<span><strong><?php esc_html_e('Disable JavaScript minification', 'wp-asset-clean-up'); ?></strong><small><?php esc_html_e('Keep JavaScript files unminified on this page.', 'wp-asset-clean-up'); ?></small></span>
		</label>
	</li>
	<li>
		<label for="wpacu_page_options_no_js_optimize">
			<input type="checkbox" <?php if (isset($data['page_options']['no_js_optimize']) && $data['page_options']['no_js_optimize']) { echo 'checked="checked"'; } ?> id="wpacu_page_options_no_js_optimize" name="<?php echo WPACU_PLUGIN_ID; ?>_page_options[no_js_optimize]" value="1" />
			<span><strong><?php esc_html_e('Disable JavaScript combination', 'wp-asset-clean-up'); ?></strong><small><?php esc_html_e('Load JavaScript files separately on this page.', 'wp-asset-clean-up'); ?></small></span>
		</label>
	</li>
	<li class="wpacu-page-option-wide">
		<label for="wpacu_page_options_no_assets_settings">
			<input type="checkbox" <?php if (isset($data['page_options']['no_assets_settings']) && $data['page_options']['no_assets_settings']) { echo 'checked="checked"'; } ?> id="wpacu_page_options_no_assets_settings" name="<?php echo WPACU_PLUGIN_ID; ?>_page_options[no_assets_settings]" value="1" />
			<span><strong><?php esc_html_e('Disable all CSS/JS optimizations on this page', 'wp-asset-clean-up'); ?></strong><small><?php esc_html_e('Pause CSS and JavaScript changes here, including file unloading, minification and combination. Your plugin unloading rules still apply.', 'wp-asset-clean-up'); ?></small></span>
		</label>
	</li>
	<?php
    $bypassName    = WPACU_PLUGIN_ID . '_page_options[no_wpacu_load]';
    $bypassId      = 'wpacu_page_options_no_wpacu_load';
    $bypassEnabled = ! empty($data['page_options']['no_wpacu_load']);
    include __DIR__ . '/_page-bypass-option.php';
    ?>
</ul>
<input type="hidden" name="wpacu_page_bypass_initial" value="<?php echo $bypassEnabled ? '1' : '0'; ?>">
<p class="wpacu-page-options-help">
	<span class="dashicons dashicons-lightbulb"></span>
	<?php echo sprintf(esc_html__('If you are not sure how these options work, you can %sread more about them%s in the documentation.', 'wp-asset-clean-up'), '<a target="_blank" href="https://www.assetcleanup.com/docs/?p=1318">', '</a>'); ?>
</p>
<?php ob_start(); ?>
(function($) {
	'use strict';
	var disabledByPlugin = <?php echo wp_json_encode(sprintf(__('"%s" is enabled and takes precedence over all other page options. These selections are kept, but have no effect while the plugin is disabled on this page.', 'wp-asset-clean-up'), sprintf(__('Do not load %s on this page', 'wp-asset-clean-up'), WPACU_PLUGIN_TITLE))); ?>;
	var disabledByOptimizations = <?php echo wp_json_encode(__('"Disable all CSS/JS optimizations on this page" is enabled and already disables minification and combination. These selections are kept, but have no additional effect while that option is enabled.', 'wp-asset-clean-up')); ?>;

	function wpacuUpdatePageOptionsState() {
		$('#wpacu-page-options-ul').each(function() {
			var $options = $(this);
			var $disablePlugin = $options.find('#wpacu_page_options_no_wpacu_load');
			var $disableOptimizations = $options.find('#wpacu_page_options_no_assets_settings');

			$options.find('input[type="checkbox"]').not($disablePlugin).each(function() {
				var $input = $(this);
				var $option = $input.closest('li');
				var disableOtherOptions = $disablePlugin.prop('checked')
					|| ($disableOptimizations.prop('checked') && !$input.is($disableOptimizations));

				$input.attr('aria-disabled', disableOtherOptions ? 'true' : 'false');
				$option.toggleClass('wpacu-page-option-disabled', disableOtherOptions)
					.attr('aria-disabled', disableOtherOptions ? 'true' : 'false');
				if (disableOtherOptions) {
					$option.attr('title', $disablePlugin.prop('checked') ? disabledByPlugin : disabledByOptimizations);
				} else {
					$option.removeAttr('title');
				}

				if (disableOtherOptions) {
					if (typeof $input.attr('tabindex') !== 'undefined'
						&& $input.attr('tabindex') !== '-1'
						&& typeof $input.attr('data-wpacu-original-tabindex') === 'undefined') {
						$input.attr('data-wpacu-original-tabindex', $input.attr('tabindex'));
					}
					$input.attr('tabindex', '-1');
				} else if (typeof $input.attr('data-wpacu-original-tabindex') !== 'undefined') {
					$input.attr('tabindex', $input.attr('data-wpacu-original-tabindex'))
						.removeAttr('data-wpacu-original-tabindex');
				} else {
					$input.removeAttr('tabindex');
				}
			});

			$options.find('input[type="checkbox"]').each(function() {
				$(this).closest('li').toggleClass('wpacu-page-option-selected', $(this).prop('checked'));
			});
		});
	}

	$(document)
		.off('change.wpacuPageOptions', '#wpacu-page-options-ul input[type="checkbox"]')
		.on('change.wpacuPageOptions', '#wpacu-page-options-ul input[type="checkbox"]', wpacuUpdatePageOptionsState);

	wpacuUpdatePageOptionsState();

    // The admin-bar reminder opens this manager in a new tab, including after AJAX loading.
    $(function() {
        var $section = $('#wpacu-page-options-ul').closest('.wpacu-page-options');
        var $heading = $section.children('.wpacu-assets-collapsible');
        if (window.location.hash === '#wpacu-page-options-ul' && $heading.length && !window.wpacuPageOptionsAnchorHandled) {
            $heading.addClass('wpacu-assets-collapsible-active');
            $section.children('.wpacu-assets-collapsible-content').addClass('wpacu-open');
            window.wpacuPageOptionsAnchorHandled = true;
            window.requestAnimationFrame(function() {
                $heading[0].focus({preventScroll: true});
                $heading[0].scrollIntoView({block: 'center'});
            });
        }
        if (window.location.hash === '#wpacu_page_options_no_assets_settings'
            && !window.wpacuPageOptionsAnchorHandled) {
            var $noticeLink = $('[data-wpacu-disabled-optimizations-link]').first();
            if ($noticeLink.length) {
                window.wpacuPageOptionsAnchorHandled = true;
                window.requestAnimationFrame(function() { $noticeLink.trigger('click'); });
            }
        }
    });
})(jQuery);
<?php echo \WpAssetCleanUp\OwnAssets::getInlineScriptTag(ob_get_clean()); ?>
<input type="hidden" name="wpacu_page_options_area_loaded" value="1" />
