<?php
if ( ! defined('ABSPATH') ) {
    exit;
}
?>
<section class="wpacu-load-comparison" aria-label="<?php esc_attr_e('Page performance', 'wp-asset-clean-up-pro'); ?>"
    data-scope="<?php echo esc_attr($scope); ?>" data-metrics="<?php echo esc_attr(wp_json_encode($server)); ?>"
    data-labels="<?php echo esc_attr(wp_json_encode($labels)); ?>"
    data-current="<?php esc_attr_e('Current page load', 'wp-asset-clean-up-pro'); ?>"
    data-before="<?php esc_attr_e('Before', 'wp-asset-clean-up-pro'); ?>" data-after="<?php esc_attr_e('After saving', 'wp-asset-clean-up-pro'); ?>"
    data-partial="<?php esc_attr_e('partial', 'wp-asset-clean-up-pro'); ?>">
    <h2><?php esc_html_e('Page performance', 'wp-asset-clean-up-pro'); ?></h2>
    <p data-comparison-intro><?php esc_html_e('Save changes in either manager to compare this visit with the next load of the same page.', 'wp-asset-clean-up-pro'); ?></p>
    <p data-comparison-result hidden><?php esc_html_e('Two visits in this tab, before and after saving. Cache and server activity can also affect the difference.', 'wp-asset-clean-up-pro'); ?></p>
    <div class="wpacu-load-cards"></div>
    <details><summary><?php esc_html_e('What do these numbers include?', 'wp-asset-clean-up-pro'); ?></summary>
    <p><?php esc_html_e('Page size includes the HTML for this logged-in visit, including the admin bar and manager markup, plus the page resources your browser measured. File counts and sizes exclude the WordPress emoji fallback, which can load before or after measurement. Some external files hide their sizes. PHP time, peak memory and database queries are measured up to the point where the manager is built. CPU time covers the rendering stage, starting at the WordPress wp hook.', 'wp-asset-clean-up-pro'); ?></p></details>
    <?php if ($suggestPlugins) { ?>
        <p class="wpacu-load-next"><?php esc_html_e('You already unload CSS or JavaScript here. You can also review which plugins this page needs.', 'wp-asset-clean-up-pro'); ?>
            <button type="button" data-review-plugins><?php esc_html_e('Review plugins', 'wp-asset-clean-up-pro'); ?></button>
        </p>
    <?php } ?>
</section>
