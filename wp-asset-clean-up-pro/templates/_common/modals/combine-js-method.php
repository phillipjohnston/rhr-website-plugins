<?php
if (! defined('ABSPATH')) {
    exit;
}
?>
<div id="wpacu-combine-js-method-info" class="wpacu-modal wpacu-js-grouping-modal">
    <div class="wpacu-modal-content wpacu-js-grouping-modal__content">
        <button type="button" class="wpacu-close wpacu-js-grouping-modal__close" aria-label="<?php esc_attr_e('Close', 'wp-asset-clean-up'); ?>">&times;</button>
        <header class="wpacu-js-grouping-modal__header">
            <span class="wpacu-js-grouping-modal__eyebrow"><?php esc_html_e('Combination strategy', 'wp-asset-clean-up'); ?></span>
            <h2><?php esc_html_e('How JavaScript files are grouped', 'wp-asset-clean-up'); ?></h2>
            <p><?php esc_html_e('Asset CleanUp combines only compatible scripts, never moves a file past code that may depend on it, and preserves the boundaries that control where and how scripts execute.', 'wp-asset-clean-up'); ?></p>
        </header>
        <div class="wpacu-js-grouping-modal__body">
            <section class="wpacu-js-grouping-stage is-source">
                <span class="wpacu-js-grouping-stage__icon"><span class="dashicons dashicons-media-code" aria-hidden="true"></span></span>
                <div><span class="wpacu-js-grouping-stage__label"><?php esc_html_e('Input', 'wp-asset-clean-up'); ?></span><strong><?php esc_html_e('Eligible JavaScript remaining after unloading', 'wp-asset-clean-up'); ?></strong><p><?php esc_html_e('Excluded, external or otherwise ineligible scripts, and scripts whose inline code cannot be moved along with them, are left outside the combination process and keep loading as they are.', 'wp-asset-clean-up'); ?></p></div>
            </section>
            <div class="wpacu-js-grouping-modal__arrow" aria-hidden="true"><span class="dashicons dashicons-arrow-down-alt"></span></div>
            <section class="wpacu-js-grouping-boundaries">
                <header><strong><?php esc_html_e('Compatibility boundaries are preserved', 'wp-asset-clean-up'); ?></strong><small><?php esc_html_e('Files are grouped in document order and cross a boundary only when doing so is known to be safe.', 'wp-asset-clean-up'); ?></small></header>
                <div class="wpacu-js-grouping-boundaries__grid">
                    <div><code>&lt;head&gt;</code><span><?php esc_html_e('Head scripts remain separate from body scripts', 'wp-asset-clean-up'); ?></span></div>
                    <div><code>&lt;body&gt;</code><span><?php esc_html_e('Body placement and execution context are retained; each group loads where its first file was', 'wp-asset-clean-up'); ?></span></div>
                    <div><code>async / defer</code><span><?php esc_html_e('Blocking, async and deferred scripts are never merged into the same group; an existing loading strategy is kept', 'wp-asset-clean-up'); ?></span></div>
                    <div><code>inline</code><span><?php esc_html_e('Inline code registered for a handle (before, after, localized data) stays with that handle where supported', 'wp-asset-clean-up'); ?></span></div>
                    <div><code>&lt;script&gt;…&lt;/script&gt;</code><span><?php esc_html_e('A standalone inline script between files is a boundary: files are never moved across it, so the original execution order is kept', 'wp-asset-clean-up'); ?></span></div>
                    <div><code>"use strict"</code><span><?php esc_html_e('Files with a program-level strict mode directive stay separate, as combining them would change how the other files run', 'wp-asset-clean-up'); ?></span></div>
                </div>
            </section>
            <div class="wpacu-js-grouping-modal__arrow" aria-hidden="true"><span class="dashicons dashicons-arrow-down-alt"></span></div>
            <section class="wpacu-js-grouping-stage is-output">
                <span class="wpacu-js-grouping-stage__icon"><span class="dashicons dashicons-archive" aria-hidden="true"></span></span>
                <div><span class="wpacu-js-grouping-stage__label"><?php esc_html_e('Output', 'wp-asset-clean-up'); ?></span><strong><?php esc_html_e('One or more compatible cached groups', 'wp-asset-clean-up'); ?></strong><p><?php esc_html_e('The final number depends on the scripts, their locations, loading attributes and the inline code between them. A group needs at least two compatible files; a file left on its own keeps loading as it did before.', 'wp-asset-clean-up'); ?></p></div>
            </section>
            <section class="wpacu-js-grouping-exceptions">
                <strong><?php esc_html_e('These can remain separate', 'wp-asset-clean-up'); ?></strong>
                <div><span>jQuery</span><span>jQuery Migrate</span><span><?php esc_html_e('Excluded files', 'wp-asset-clean-up'); ?></span><span><?php esc_html_e('Incompatible attributes', 'wp-asset-clean-up'); ?></span><span><?php esc_html_e('Strict-mode files', 'wp-asset-clean-up'); ?></span><span><?php esc_html_e('Scripts with inline code that cannot move', 'wp-asset-clean-up'); ?></span><span><?php esc_html_e('Module scripts', 'wp-asset-clean-up'); ?></span><span><?php esc_html_e('Scripts marked to be skipped', 'wp-asset-clean-up'); ?></span></div>
            </section>
        </div>
    </div>
</div>
