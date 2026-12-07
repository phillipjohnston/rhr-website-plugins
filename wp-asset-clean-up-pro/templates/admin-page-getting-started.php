<?php
/**
 * Asset CleanUp Pro — Getting Started page module.
 *
 * Expected optional variable from the controller:
 *
 * $wpacu_gs_config = array(
 *     'version'              => WPACU_PRO_PLUGIN_VERSION,
 *     'test_mode_enabled'    => false,
 *     'progress_storage_key' => 'wpacu_pro_getting_started_progress_v1_blog_1',
 *     'urls'                 => array(...),
 * );
 *
 * PHP 5.6 compatible.
 */

if ( ! isset($data) ) {
    exit;
}

$wpacu_gs_config = (isset($wpacu_gs_config) && is_array($wpacu_gs_config))
    ? $wpacu_gs_config
    : array();

$wpacu_gs_blog_id   = function_exists('get_current_blog_id') ? (int) get_current_blog_id() : 1;
$wpacu_gs_admin_url = function_exists('admin_url') ? admin_url('admin.php') : 'admin.php';
$wpacu_gs_version   = defined('WPACU_PLUGIN_VERSION') ? WPACU_PLUGIN_VERSION : '';
$wpacu_gs_logo_mark = defined('WPACU_PLUGIN_URL')
    ? trailingslashit(WPACU_PLUGIN_URL) . 'assets/images/wpacu-logo-mark-white.png'
    : '';

$wpacu_gs_test_mode_enabled = isset($data['settings']['test_mode'])
    && (int)$data['settings']['test_mode'] === 1;

$wpacu_gs_defaults = array(
    'version'              => $wpacu_gs_version,
    'test_mode_enabled'    => $wpacu_gs_test_mode_enabled,
    'progress_storage_key' => 'wpacu_pro_getting_started_progress_v1_blog_' . $wpacu_gs_blog_id,

    'urls'                 => array(
        'logo_mark'       => $wpacu_gs_logo_mark,
        'test_mode'       => $wpacu_gs_admin_url . '?page=' . WPACU_PLUGIN_ID . '_settings&wpacu_selected_tab_area=wpacu-setting-test-mode',
        'manager'         => $wpacu_gs_admin_url . '?page=' . WPACU_PLUGIN_ID . '_assets_manager',
        'critical_css'    => $wpacu_gs_admin_url . '?page=' . WPACU_PLUGIN_ID . '_assets_manager&wpacu_sub_page=manage_critical_css',
        'settings'        => $wpacu_gs_admin_url . '?page=' . WPACU_PLUGIN_ID . '_settings',
        'overview'        => $wpacu_gs_admin_url . '?page=' . WPACU_PLUGIN_ID . '_overview',
        'help'            => $wpacu_gs_admin_url . '?page=' . WPACU_PLUGIN_ID . '_get_help',
        'plugins_manager' => $wpacu_gs_admin_url . '?page=' . WPACU_PLUGIN_ID . '_plugins_manager',
    ),
);

$wpacu_gs_config = array_replace_recursive($wpacu_gs_defaults, $wpacu_gs_config);
$wpacu_gs_urls   = $wpacu_gs_config['urls'];

$wpacu_gs_test_mode_enabled = ! empty($wpacu_gs_config['test_mode_enabled']);
$wpacu_gs_test_mode_class   = $wpacu_gs_test_mode_enabled ? ' wpacu-is-on' : '';
$wpacu_gs_test_mode_text    = $wpacu_gs_test_mode_enabled
    ? esc_html__('Test Mode is ON', 'wp-asset-clean-up')
    : esc_html__('Test Mode is OFF', 'wp-asset-clean-up');
?>

<div
    id="wpacu-getting-started-page-wrap"
    class="wpacu-gs-edition-pro"
    data-progress-storage-key="<?php echo esc_attr($wpacu_gs_config['progress_storage_key']); ?>"
    data-progress-text-template="<?php echo esc_attr__('%1$d of %2$d complete', 'wp-asset-clean-up'); ?>"
    data-progress-aria-template="<?php echo esc_attr__('%1$d of %2$d steps complete', 'wp-asset-clean-up'); ?>"
>
    <section class="wpacu-gs-hero" aria-labelledby="wpacu-gs-page-title">
        <div class="wpacu-gs-hero-copy">
            <div class="wpacu-gs-hero-meta">
                <div class="wpacu-gs-hero-identity">
                    <?php if ( ! empty($wpacu_gs_urls['logo_mark']) ) : ?>
                        <span class="wpacu-gs-hero-mark-shell" aria-hidden="true">
                            <img
                                class="wpacu-gs-hero-mark"
                                src="<?php echo esc_url($wpacu_gs_urls['logo_mark']); ?>"
                                alt=""
                            >
                        </span>
                    <?php endif; ?>

                    <div class="wpacu-gs-hero-eyebrow">
                        <?php esc_html_e('Asset CleanUp Pro · Start safely, scale deliberately', 'wp-asset-clean-up'); ?>
                    </div>
                </div>

                <div class="wpacu-gs-test-mode-status<?php echo esc_attr($wpacu_gs_test_mode_class); ?>">
                    <?php echo $wpacu_gs_test_mode_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </div>
            </div>

            <h1 id="wpacu-gs-page-title">
                <?php esc_html_e('Control what WordPress loads: one page, context, or plugin at a time.', 'wp-asset-clean-up'); ?>
            </h1>

            <div class="wpacu-gs-hero-description">
                <p><?php esc_html_e('Asset CleanUp Pro lets you inspect the CSS, JavaScript, and plugin work behind a request.', 'wp-asset-clean-up'); ?></p>
                <p>
                    <?php
                    echo wp_kses_post(
                        __('Begin with <strong>one narrow rule</strong>, verify it privately, then extend a proven pattern only where it truly applies.', 'wp-asset-clean-up')
                    );
                    ?>
                </p>
            </div>

            <div class="wpacu-gs-hero-actions">
                <a class="wpacu-gs-button wpacu-gs-button--primary" href="#wpacu-gs-first-win">
                    <?php esc_html_e('Start with one safe rule', 'wp-asset-clean-up'); ?>
                </a>

                <a class="wpacu-gs-button wpacu-gs-button--ghost-light" href="#wpacu-gs-scale">
                    <?php esc_html_e('Explore the Pro workflow', 'wp-asset-clean-up'); ?>
                </a>
            </div>

            <ul class="wpacu-gs-hero-trust">
                <li><?php esc_html_e('Original theme and plugin files stay untouched', 'wp-asset-clean-up'); ?></li>
                <li><?php esc_html_e('Test Mode keeps visitors on the normal site', 'wp-asset-clean-up'); ?></li>
                <li><?php esc_html_e('Rules remain reversible and centrally auditable', 'wp-asset-clean-up'); ?></li>
            </ul>
        </div>

        <div class="wpacu-gs-hero-visual" aria-label="<?php esc_attr_e('Example of applying narrow asset and plugin rules to one page context', 'wp-asset-clean-up'); ?>">
            <div class="wpacu-gs-browser">
                <div class="wpacu-gs-browser-bar" aria-hidden="true">
                    <span class="wpacu-gs-browser-dot"></span>
                    <span class="wpacu-gs-browser-dot"></span>
                    <span class="wpacu-gs-browser-dot"></span>
                    <span class="wpacu-gs-browser-address"></span>
                </div>

                <div class="wpacu-gs-browser-content">
                    <p class="wpacu-gs-browser-page-title"><?php esc_html_e('Example: About page', 'wp-asset-clean-up'); ?></p>
                    <p class="wpacu-gs-browser-page-subtitle"><?php esc_html_e('Narrow first. Broader only when proven.', 'wp-asset-clean-up'); ?></p>

                    <div class="wpacu-gs-resource-group">
                        <div class="wpacu-gs-resource-label">
                            <span><?php esc_html_e('Needed here', 'wp-asset-clean-up'); ?></span>
                            <strong><?php esc_html_e('Loaded', 'wp-asset-clean-up'); ?></strong>
                        </div>

                        <div class="wpacu-gs-resource-list">
                            <span class="wpacu-gs-resource-chip">theme.css</span>
                            <span class="wpacu-gs-resource-chip">navigation.js</span>
                        </div>
                    </div>

                    <div class="wpacu-gs-resource-group">
                        <div class="wpacu-gs-resource-label">
                            <span><?php esc_html_e('Not used here', 'wp-asset-clean-up'); ?></span>
                            <strong><?php esc_html_e('Assets skipped', 'wp-asset-clean-up'); ?></strong>
                        </div>

                        <div class="wpacu-gs-resource-list">
                            <span class="wpacu-gs-resource-chip is-skipped">contact-form.css</span>
                            <span class="wpacu-gs-resource-chip is-skipped">slider.js</span>
                        </div>
                    </div>

                    <div class="wpacu-gs-resource-group">
                        <div class="wpacu-gs-resource-label">
                            <span><?php esc_html_e('Plugin loading', 'wp-asset-clean-up'); ?></span>
                            <strong><?php esc_html_e('Skipped in this context', 'wp-asset-clean-up'); ?></strong>
                        </div>

                        <div class="wpacu-gs-resource-list">
                            <span class="wpacu-gs-resource-chip is-plugin-skipped">contact-form-7</span>
                        </div>
                    </div>

                    <div class="wpacu-gs-browser-result">
                        <span><?php esc_html_e('Narrow rules applied', 'wp-asset-clean-up'); ?></span>
                        <span><?php esc_html_e('Reversible', 'wp-asset-clean-up'); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="wpacu-gs-page-nav-wrap">
        <nav class="wpacu-gs-page-nav" data-wpacu-gs-page-nav aria-label="<?php esc_attr_e('Getting Started sections', 'wp-asset-clean-up'); ?>">
            <span class="wpacu-gs-page-nav-label"><?php esc_html_e('On this page', 'wp-asset-clean-up'); ?></span>
            <a href="#wpacu-gs-concept"><?php esc_html_e('The idea', 'wp-asset-clean-up'); ?></a>
            <a href="#wpacu-gs-first-win"><?php esc_html_e('First safe win', 'wp-asset-clean-up'); ?></a>
            <a href="#wpacu-gs-scale"><?php esc_html_e('Scale with Pro', 'wp-asset-clean-up'); ?></a>
            <a href="#wpacu-gs-vitals"><?php esc_html_e('Measure results', 'wp-asset-clean-up'); ?></a>
            <a href="#wpacu-gs-product-map"><?php esc_html_e('Where to work', 'wp-asset-clean-up'); ?></a>
        </nav>
    </div>

    <div class="wpacu-gs-orientation" aria-label="<?php esc_attr_e('Optimization workflow at a glance', 'wp-asset-clean-up'); ?>">
        <article class="wpacu-gs-orientation-item">
            <span class="wpacu-gs-icon wpacu-gs-icon--eye" aria-hidden="true"></span>
            <div>
                <span class="wpacu-gs-orientation-number"><?php esc_html_e('Step 1 · Inspect', 'wp-asset-clean-up'); ?></span>
                <h3><?php esc_html_e('See what the current request loads', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Identify assets, dependencies, source plugins, and the page context being viewed.', 'wp-asset-clean-up'); ?></p>
            </div>
        </article>

        <article class="wpacu-gs-orientation-item">
            <span class="wpacu-gs-icon wpacu-gs-icon--shield" aria-hidden="true"></span>
            <div>
                <span class="wpacu-gs-orientation-number"><?php esc_html_e('Step 2 · Prove', 'wp-asset-clean-up'); ?></span>
                <h3><?php esc_html_e('Test one narrow decision', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Begin with a page-level rule whose purpose and result are easy to verify.', 'wp-asset-clean-up'); ?></p>
            </div>
        </article>

        <article class="wpacu-gs-orientation-item">
            <span class="wpacu-gs-icon wpacu-gs-icon--route" aria-hidden="true"></span>
            <div>
                <span class="wpacu-gs-orientation-number"><?php esc_html_e('Step 3 · Scale', 'wp-asset-clean-up'); ?></span>
                <h3><?php esc_html_e('Expand only a proven pattern', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Replace repeated page-by-page work with the narrowest broader rule that fits.', 'wp-asset-clean-up'); ?></p>
            </div>
        </article>

        <article class="wpacu-gs-orientation-item">
            <span class="wpacu-gs-icon wpacu-gs-icon--overview" aria-hidden="true"></span>
            <div>
                <span class="wpacu-gs-orientation-number"><?php esc_html_e('Step 4 · Audit', 'wp-asset-clean-up'); ?></span>
                <h3><?php esc_html_e('Review and maintain centrally', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Use Overview to inspect coverage, exceptions, and rules that are no longer needed.', 'wp-asset-clean-up'); ?></p>
            </div>
        </article>
    </div>

    <section id="wpacu-gs-concept" class="wpacu-gs-section" aria-labelledby="wpacu-gs-concept-title">
        <div class="wpacu-gs-section-heading">
            <div class="wpacu-gs-kicker"><?php esc_html_e('The mental model', 'wp-asset-clean-up'); ?></div>
            <h2 id="wpacu-gs-concept-title" class="wpacu-gs-section-title">
                <?php esc_html_e('A file can be useful on one page and unnecessary on another.', 'wp-asset-clean-up'); ?>
            </h2>
            <p class="wpacu-gs-section-intro">
                <?php esc_html_e('Unloading is not deleting, and “unnecessary here” does not mean “bad code.” You are deciding where a resource or plugin belongs—and where it does not.', 'wp-asset-clean-up'); ?>
            </p>
        </div>

        <div class="wpacu-gs-mental-model">
            <article class="wpacu-gs-card wpacu-gs-concept-copy">
                <h3><?php esc_html_e('Think in page contexts, not in plugin names alone', 'wp-asset-clean-up'); ?></h3>

                <p>
                    <?php esc_html_e('A contact form plugin may be essential to the Contact page and irrelevant to the About page. A slider script may be needed on the homepage and unnecessary everywhere else.', 'wp-asset-clean-up'); ?>
                </p>

                <p>
                    <?php esc_html_e('Pro gives you broader scopes, but broader is not automatically better. A general rule should replace repeated, verified decisions—not replace the testing that proves them.', 'wp-asset-clean-up'); ?>
                </p>

                <div class="wpacu-gs-definition">
                    <?php
                    echo wp_kses_post(
                        __('<strong>Asset</strong> = a CSS or JavaScript resource. <strong>Rule</strong> = an instruction that changes how something loads. <strong>Context</strong> = the page, template, or request where it applies. <strong>Scope</strong> = how broadly the rule reaches.', 'wp-asset-clean-up')
                    );
                    ?>
                </div>
            </article>

            <article class="wpacu-gs-card wpacu-gs-context-matrix">
                <div class="wpacu-gs-context-matrix-header">
                    <h3><?php esc_html_e('The same three assets across three page types', 'wp-asset-clean-up'); ?></h3>
                    <span><?php esc_html_e('Illustrative example', 'wp-asset-clean-up'); ?></span>
                </div>

                <div class="wpacu-gs-matrix-grid" role="table" aria-label="<?php esc_attr_e('Example asset loading by page context', 'wp-asset-clean-up'); ?>">
                    <div class="wpacu-gs-matrix-cell is-heading" role="columnheader"><?php esc_html_e('Asset', 'wp-asset-clean-up'); ?></div>
                    <div class="wpacu-gs-matrix-cell is-heading" role="columnheader"><?php esc_html_e('Home', 'wp-asset-clean-up'); ?></div>
                    <div class="wpacu-gs-matrix-cell is-heading" role="columnheader"><?php esc_html_e('Contact', 'wp-asset-clean-up'); ?></div>
                    <div class="wpacu-gs-matrix-cell is-heading" role="columnheader"><?php esc_html_e('Product', 'wp-asset-clean-up'); ?></div>

                    <div class="wpacu-gs-matrix-cell is-asset" role="rowheader">slider.js</div>
                    <div class="wpacu-gs-matrix-cell"><span class="wpacu-gs-matrix-state is-needed"><?php esc_html_e('Load', 'wp-asset-clean-up'); ?></span></div>
                    <div class="wpacu-gs-matrix-cell"><span class="wpacu-gs-matrix-state is-skipped"><?php esc_html_e('Skip', 'wp-asset-clean-up'); ?></span></div>
                    <div class="wpacu-gs-matrix-cell"><span class="wpacu-gs-matrix-state is-skipped"><?php esc_html_e('Skip', 'wp-asset-clean-up'); ?></span></div>

                    <div class="wpacu-gs-matrix-cell is-asset" role="rowheader">contact-form.css</div>
                    <div class="wpacu-gs-matrix-cell"><span class="wpacu-gs-matrix-state is-skipped"><?php esc_html_e('Skip', 'wp-asset-clean-up'); ?></span></div>
                    <div class="wpacu-gs-matrix-cell"><span class="wpacu-gs-matrix-state is-needed"><?php esc_html_e('Load', 'wp-asset-clean-up'); ?></span></div>
                    <div class="wpacu-gs-matrix-cell"><span class="wpacu-gs-matrix-state is-skipped"><?php esc_html_e('Skip', 'wp-asset-clean-up'); ?></span></div>

                    <div class="wpacu-gs-matrix-cell is-asset" role="rowheader">product-gallery.js</div>
                    <div class="wpacu-gs-matrix-cell"><span class="wpacu-gs-matrix-state is-skipped"><?php esc_html_e('Skip', 'wp-asset-clean-up'); ?></span></div>
                    <div class="wpacu-gs-matrix-cell"><span class="wpacu-gs-matrix-state is-skipped"><?php esc_html_e('Skip', 'wp-asset-clean-up'); ?></span></div>
                    <div class="wpacu-gs-matrix-cell"><span class="wpacu-gs-matrix-state is-needed"><?php esc_html_e('Load', 'wp-asset-clean-up'); ?></span></div>
                </div>
            </article>
        </div>
    </section>

    <section id="wpacu-gs-first-win" class="wpacu-gs-section" aria-labelledby="wpacu-gs-first-win-title">
        <div class="wpacu-gs-section-heading">
            <div class="wpacu-gs-kicker"><?php esc_html_e('Your first controlled optimization', 'wp-asset-clean-up'); ?></div>
            <h2 id="wpacu-gs-first-win-title" class="wpacu-gs-section-title">
                <?php esc_html_e('Ten minutes. One page. One clear rule.', 'wp-asset-clean-up'); ?>
            </h2>
            <p class="wpacu-gs-section-intro">
                <?php esc_html_e('Do not begin with a site-wide cleanup just because Pro can do more. Build confidence with a small change whose purpose and result you can explain.', 'wp-asset-clean-up'); ?>
            </p>
        </div>

        <div class="wpacu-gs-first-win-grid">
            <article class="wpacu-gs-card wpacu-gs-walkthrough">
                <div class="wpacu-gs-progress-head">
                    <div>
                        <h3><?php esc_html_e('Guided first-run checklist', 'wp-asset-clean-up'); ?></h3>
                        <p><?php esc_html_e('Ticking a step stores progress only in this browser.', 'wp-asset-clean-up'); ?></p>
                    </div>
                    <span class="wpacu-gs-progress-value" data-wpacu-gs-progress-text>
                        <?php echo esc_html(sprintf(__('%1$d of %2$d complete', 'wp-asset-clean-up'), 0, 5)); ?>
                    </span>
                </div>

                <div
                    class="wpacu-gs-progress-track"
                    data-wpacu-gs-progress-track
                    role="progressbar"
                    aria-label="<?php esc_attr_e('Getting Started checklist progress', 'wp-asset-clean-up'); ?>"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-valuenow="0"
                >
                    <div class="wpacu-gs-progress-bar" data-wpacu-gs-progress-bar></div>
                </div>

                <ol class="wpacu-gs-checklist">
                    <li class="wpacu-gs-checkpoint">
                        <input id="wpacu-gs-check-1" type="checkbox" data-wpacu-gs-checkpoint="test-mode">
                        <div class="wpacu-gs-checkpoint-card">
                            <label for="wpacu-gs-check-1">
                                <span class="wpacu-gs-checkpoint-number">1</span>
                                <span>
                                    <span class="wpacu-gs-checkpoint-title"><?php esc_html_e('Enable Test Mode', 'wp-asset-clean-up'); ?></span>
                                    <span class="wpacu-gs-checkpoint-description"><?php esc_html_e('Your rules affect only your logged-in administrator session while visitors keep seeing the normal site.', 'wp-asset-clean-up'); ?></span>
                                </span>
                            </label>
                            <a class="wpacu-gs-checkpoint-action" href="<?php echo esc_url($wpacu_gs_urls['test_mode']); ?>"><?php esc_html_e('Open setting', 'wp-asset-clean-up'); ?></a>
                        </div>
                    </li>

                    <li class="wpacu-gs-checkpoint">
                        <input id="wpacu-gs-check-2" type="checkbox" data-wpacu-gs-checkpoint="simple-page">
                        <div class="wpacu-gs-checkpoint-card">
                            <label for="wpacu-gs-check-2">
                                <span class="wpacu-gs-checkpoint-number">2</span>
                                <span>
                                    <span class="wpacu-gs-checkpoint-title"><?php esc_html_e('Choose one simple page you understand', 'wp-asset-clean-up'); ?></span>
                                    <span class="wpacu-gs-checkpoint-description"><?php esc_html_e('Start with a normal content page—not checkout, login, account, booking, or another business-critical flow.', 'wp-asset-clean-up'); ?></span>
                                </span>
                            </label>
                            <a class="wpacu-gs-checkpoint-action" href="<?php echo esc_url($wpacu_gs_urls['manager']); ?>"><?php esc_html_e('Open manager', 'wp-asset-clean-up'); ?></a>
                        </div>
                    </li>

                    <li class="wpacu-gs-checkpoint">
                        <input id="wpacu-gs-check-3" type="checkbox" data-wpacu-gs-checkpoint="candidate">
                        <div class="wpacu-gs-checkpoint-card">
                            <label for="wpacu-gs-check-3">
                                <span class="wpacu-gs-checkpoint-number">3</span>
                                <span>
                                    <span class="wpacu-gs-checkpoint-title"><?php esc_html_e('Find one obvious candidate', 'wp-asset-clean-up'); ?></span>
                                    <span class="wpacu-gs-checkpoint-description"><?php esc_html_e('Example: a contact-form asset on a page with no form, or a slider asset on a text-only page.', 'wp-asset-clean-up'); ?></span>
                                </span>
                            </label>
                            <a class="wpacu-gs-checkpoint-action" href="#wpacu-gs-candidates"><?php esc_html_e('See good first candidates', 'wp-asset-clean-up'); ?></a>
                        </div>
                    </li>

                    <li class="wpacu-gs-checkpoint">
                        <input id="wpacu-gs-check-4" type="checkbox" data-wpacu-gs-checkpoint="single-rule">
                        <div class="wpacu-gs-checkpoint-card">
                            <label for="wpacu-gs-check-4">
                                <span class="wpacu-gs-checkpoint-number">4</span>
                                <span>
                                    <span class="wpacu-gs-checkpoint-title"><?php esc_html_e('Unload it only on that page and save', 'wp-asset-clean-up'); ?></span>
                                    <span class="wpacu-gs-checkpoint-description"><?php esc_html_e('Do not stack several changes together. A single rule makes the result easy to understand and reverse.', 'wp-asset-clean-up'); ?></span>
                                </span>
                            </label>
                            <a class="wpacu-gs-checkpoint-action" href="<?php echo esc_url($wpacu_gs_urls['manager']); ?>"><?php esc_html_e('Manage assets', 'wp-asset-clean-up'); ?></a>
                        </div>
                    </li>

                    <li class="wpacu-gs-checkpoint">
                        <input id="wpacu-gs-check-5" type="checkbox" data-wpacu-gs-checkpoint="verify">
                        <div class="wpacu-gs-checkpoint-card">
                            <label for="wpacu-gs-check-5">
                                <span class="wpacu-gs-checkpoint-number">5</span>
                                <span>
                                    <span class="wpacu-gs-checkpoint-title"><?php esc_html_e('Test real interactions, clear caches, then publish', 'wp-asset-clean-up'); ?></span>
                                    <span class="wpacu-gs-checkpoint-description"><?php esc_html_e('Check desktop and mobile, use the page’s menus, forms, filters, or other real interactions, clear every relevant cache, and perform a final logged-out check.', 'wp-asset-clean-up'); ?></span>
                                </span>
                            </label>
                            <a class="wpacu-gs-checkpoint-action" href="<?php echo esc_url($wpacu_gs_urls['help']); ?>"><?php esc_html_e('Open Help', 'wp-asset-clean-up'); ?></a>
                        </div>
                    </li>
                </ol>

                <button class="wpacu-gs-progress-reset" type="button" data-wpacu-gs-progress-reset>
                    <?php esc_html_e('Reset this local checklist', 'wp-asset-clean-up'); ?>
                </button>

                <div class="wpacu-gs-next-step-note">
                    <strong><?php esc_html_e('Already completed a safe page-level rule?', 'wp-asset-clean-up'); ?></strong>
                    <a href="#wpacu-gs-scale"><?php esc_html_e('Continue to the Pro workflow and decide whether the pattern deserves broader coverage.', 'wp-asset-clean-up'); ?></a>
                </div>
            </article>

            <aside id="wpacu-gs-candidates" class="wpacu-gs-card wpacu-gs-candidate-guide">
                <div class="wpacu-gs-candidate-block">
                    <h3><?php esc_html_e('Good first candidates', 'wp-asset-clean-up'); ?></h3>
                    <ul class="wpacu-gs-candidate-list">
                        <li><?php esc_html_e('Contact-form assets on pages without a form', 'wp-asset-clean-up'); ?></li>
                        <li><?php esc_html_e('Slider or gallery assets on plain content pages', 'wp-asset-clean-up'); ?></li>
                        <li><?php esc_html_e('Store-related assets on pages outside the shop flow', 'wp-asset-clean-up'); ?></li>
                        <li><?php esc_html_e('Assets for a widget or block that is visibly absent', 'wp-asset-clean-up'); ?></li>
                    </ul>
                </div>

                <div class="wpacu-gs-candidate-block is-caution">
                    <h3><?php esc_html_e('Leave these for later', 'wp-asset-clean-up'); ?></h3>
                    <ul class="wpacu-gs-candidate-list">
                        <li><?php esc_html_e('The theme’s main stylesheet or global layout scripts', 'wp-asset-clean-up'); ?></li>
                        <li><?php esc_html_e('WordPress core dependencies such as jQuery when their role is unclear', 'wp-asset-clean-up'); ?></li>
                        <li><?php esc_html_e('Cookie consent, security, analytics, checkout, account, or booking flows', 'wp-asset-clean-up'); ?></li>
                        <li><?php esc_html_e('Files with unfamiliar names and many dependent assets', 'wp-asset-clean-up'); ?></li>
                    </ul>
                </div>

                <div class="wpacu-gs-cache-note">
                    <strong><?php esc_html_e('Caching can hide a correct change.', 'wp-asset-clean-up'); ?></strong>
                    <?php esc_html_e('Clear the relevant page cache, server cache, CDN cache, and generated CSS/JS cache before deciding that a rule did not work.', 'wp-asset-clean-up'); ?>
                </div>
            </aside>
        </div>
    </section>

    <section id="wpacu-gs-scale" class="wpacu-gs-section" aria-labelledby="wpacu-gs-scale-title">
        <div class="wpacu-gs-section-heading">
            <div class="wpacu-gs-kicker"><?php esc_html_e('The Pro workflow', 'wp-asset-clean-up'); ?></div>
            <h2 id="wpacu-gs-scale-title" class="wpacu-gs-section-title">
                <?php esc_html_e('Use the narrowest level of control that solves the problem.', 'wp-asset-clean-up'); ?>
            </h2>
            <p class="wpacu-gs-section-intro">
                <?php esc_html_e('Pro is not a reason to begin with the broadest possible rule. It lets you replace repeated, verified decisions with rules that are easier to maintain.', 'wp-asset-clean-up'); ?>
            </p>
        </div>

        <div class="wpacu-gs-control-levels">
            <article class="wpacu-gs-control-card is-start">
                <div class="wpacu-gs-control-card-top">
                    <span class="wpacu-gs-icon wpacu-gs-icon--manager" aria-hidden="true"></span>
                    <span class="wpacu-gs-control-badge"><?php esc_html_e('Start here', 'wp-asset-clean-up'); ?></span>
                </div>
                <span class="wpacu-gs-control-number">01</span>
                <h3><?php esc_html_e('Asset-level control', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Unload or alter individual CSS and JavaScript resources on a page you understand. This keeps the first test easy to explain, verify, and reverse.', 'wp-asset-clean-up'); ?></p>
                <div class="wpacu-gs-control-best-for">
                    <strong><?php esc_html_e('Best for:', 'wp-asset-clean-up'); ?></strong>
                    <?php esc_html_e('a first test, a dedicated asset, or a pattern that is not yet proven.', 'wp-asset-clean-up'); ?>
                </div>
                <a class="wpacu-gs-control-link" href="<?php echo esc_url($wpacu_gs_urls['manager']); ?>"><?php esc_html_e('Open CSS & JS Manager', 'wp-asset-clean-up'); ?></a>
            </article>

            <article class="wpacu-gs-control-card">
                <div class="wpacu-gs-control-card-top">
                    <span class="wpacu-gs-icon wpacu-gs-icon--route" aria-hidden="true"></span>
                    <span class="wpacu-gs-control-badge"><?php esc_html_e('After the pattern is proven', 'wp-asset-clean-up'); ?></span>
                </div>
                <span class="wpacu-gs-control-number">02</span>
                <h3><?php esc_html_e('Context-wide control', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Apply a verified decision across matching post types, taxonomies, archives, authors, dates, search results, 404 pages, or other supported contexts.', 'wp-asset-clean-up'); ?></p>
                <div class="wpacu-gs-control-best-for">
                    <strong><?php esc_html_e('Best for:', 'wp-asset-clean-up'); ?></strong>
                    <?php esc_html_e('repeated page-by-page work with a predictable scope and clear exceptions.', 'wp-asset-clean-up'); ?>
                </div>
                <a class="wpacu-gs-control-link" href="<?php echo esc_url($wpacu_gs_urls['manager']); ?>"><?php esc_html_e('Manage broader asset rules', 'wp-asset-clean-up'); ?></a>
            </article>

            <article class="wpacu-gs-control-card is-higher-impact">
                <div class="wpacu-gs-control-card-top">
                    <span class="wpacu-gs-icon wpacu-gs-icon--plugin" aria-hidden="true"></span>
                    <span class="wpacu-gs-control-badge is-caution"><?php esc_html_e('Higher impact', 'wp-asset-clean-up'); ?></span>
                </div>
                <span class="wpacu-gs-control-number">03</span>
                <h3><?php esc_html_e('Plugin-level control', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Stop an entire plugin’s PHP, assets, and output in selected front-end or Dashboard contexts when none of its functionality is required there.', 'wp-asset-clean-up'); ?></p>
                <div class="wpacu-gs-control-best-for is-caution">
                    <strong><?php esc_html_e('Test carefully:', 'wp-asset-clean-up'); ?></strong>
                    <?php esc_html_e('forms, shortcodes, AJAX, REST requests, account areas, background integrations, and dynamic flows.', 'wp-asset-clean-up'); ?>
                </div>
                <a class="wpacu-gs-control-link" href="<?php echo esc_url($wpacu_gs_urls['plugins_manager']); ?>"><?php esc_html_e('Open Plugins Manager', 'wp-asset-clean-up'); ?></a>
            </article>

            <article class="wpacu-gs-control-card">
                <div class="wpacu-gs-control-card-top">
                    <span class="wpacu-gs-icon wpacu-gs-icon--settings" aria-hidden="true"></span>
                    <span class="wpacu-gs-control-badge"><?php esc_html_e('Optimize what remains', 'wp-asset-clean-up'); ?></span>
                </div>
                <span class="wpacu-gs-control-number">04</span>
                <h3><?php esc_html_e('Delivery-level optimization', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('After unnecessary work has been removed, tune how the remaining CSS, JavaScript, fonts, preloads, Critical CSS, and resource attributes are delivered.', 'wp-asset-clean-up'); ?></p>
                <div class="wpacu-gs-control-best-for">
                    <strong><?php esc_html_e('Best for:', 'wp-asset-clean-up'); ?></strong>
                    <?php esc_html_e('controlled defer/async, media-query loading, positions, minification, combination, and prioritization tests.', 'wp-asset-clean-up'); ?>
                </div>
                <a class="wpacu-gs-control-link" href="<?php echo esc_url($wpacu_gs_urls['settings']); ?>"><?php esc_html_e('Review delivery settings', 'wp-asset-clean-up'); ?></a>
            </article>
        </div>

        <article class="wpacu-gs-workflow-path">
            <div class="wpacu-gs-workflow-path-heading">
                <span class="wpacu-gs-icon wpacu-gs-icon--overview" aria-hidden="true"></span>
                <div>
                    <h3><?php esc_html_e('Recommended order', 'wp-asset-clean-up'); ?></h3>
                    <p><?php esc_html_e('Broader control should make a known solution easier to maintain—not make an untested idea affect more pages.', 'wp-asset-clean-up'); ?></p>
                </div>
            </div>

            <ol class="wpacu-gs-workflow-steps">
                <li><?php esc_html_e('Prove the page-level decision', 'wp-asset-clean-up'); ?></li>
                <li><?php esc_html_e('Identify the repeated pattern', 'wp-asset-clean-up'); ?></li>
                <li><?php esc_html_e('Create the broader rule', 'wp-asset-clean-up'); ?></li>
                <li><?php esc_html_e('Add necessary exceptions', 'wp-asset-clean-up'); ?></li>
                <li><?php esc_html_e('Audit it in Overview', 'wp-asset-clean-up'); ?></li>
            </ol>
        </article>
    </section>

    <section id="wpacu-gs-vitals" class="wpacu-gs-section" aria-labelledby="wpacu-gs-vitals-title">
        <div class="wpacu-gs-section-heading">
            <div class="wpacu-gs-kicker"><?php esc_html_e('Performance literacy', 'wp-asset-clean-up'); ?></div>
            <h2 id="wpacu-gs-vitals-title" class="wpacu-gs-section-title">
                <?php esc_html_e('Unload first. Optimize what remains. Measure the real page.', 'wp-asset-clean-up'); ?>
            </h2>
            <p class="wpacu-gs-section-intro">
                <?php esc_html_e('Avoid stacking several delivery changes into one test. A controlled sequence makes improvements easier to attribute and regressions easier to identify and reverse.', 'wp-asset-clean-up'); ?>
            </p>
        </div>

        <article class="wpacu-gs-card wpacu-gs-vitals-intro-card">
            <div>
                <h3><?php esc_html_e('A stable, responsive website matters more than an artificial perfect score', 'wp-asset-clean-up'); ?></h3>
                <p>
                    <?php esc_html_e('Asset CleanUp Pro can reduce unnecessary front-end and selected plugin work, then help optimize what remains. It cannot guarantee a score or compensate for every server, image, layout, or third-party bottleneck.', 'wp-asset-clean-up'); ?>
                </p>
            </div>

            <div class="wpacu-gs-score-badge" aria-hidden="true">
                <span>100<small><?php esc_html_e('not the goal', 'wp-asset-clean-up'); ?></small></span>
            </div>
        </article>

        <div class="wpacu-gs-vitals-grid">
            <article class="wpacu-gs-vital-card">
                <span class="wpacu-gs-vital-code">LCP</span>
                <h3><?php esc_html_e('Largest Contentful Paint', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Unloading page-irrelevant render-blocking CSS or JavaScript can help the browser reach the main content sooner. Important images, CSS, and fonts still need correct prioritization.', 'wp-asset-clean-up'); ?></p>
            </article>

            <article class="wpacu-gs-vital-card">
                <span class="wpacu-gs-vital-code">INP</span>
                <h3><?php esc_html_e('Interaction to Next Paint', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Unnecessary JavaScript and plugin work can add parsing, execution, and main-thread activity. Removing work that has no job in the current context can improve responsiveness.', 'wp-asset-clean-up'); ?></p>
            </article>

            <article class="wpacu-gs-vital-card">
                <span class="wpacu-gs-vital-code">CLS</span>
                <h3><?php esc_html_e('Cumulative Layout Shift', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Font and image loading controls can support visual stability, but missing dimensions, dynamic content, advertisements, embeds, and layout choices also need attention.', 'wp-asset-clean-up'); ?></p>
            </article>
        </div>

        <div class="wpacu-gs-boundary-grid">
            <article class="wpacu-gs-card wpacu-gs-boundary-card">
                <h3><?php esc_html_e('What this plugin can directly influence', 'wp-asset-clean-up'); ?></h3>
                <ul class="wpacu-gs-boundary-list">
                    <li><?php esc_html_e('Unnecessary CSS and JavaScript', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Selected render-blocking requests', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Avoidable JavaScript execution', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Fonts, preloads, and image loading attributes', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Plugin bootstrap and output in selected requests', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('How remaining CSS and JavaScript are optimized', 'wp-asset-clean-up'); ?></li>
                </ul>
            </article>

            <article class="wpacu-gs-card wpacu-gs-boundary-card is-outside">
                <h3><?php esc_html_e('Other layers still need separate work', 'wp-asset-clean-up'); ?></h3>
                <ul class="wpacu-gs-boundary-list">
                    <li><?php esc_html_e('Slow hosting or high TTFB', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Oversized or poorly compressed images', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Third-party services and advertisements', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('General database and backend bottlenecks outside selectively disabled plugins', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Missing media dimensions and unstable layout', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Page caching and CDN configuration', 'wp-asset-clean-up'); ?></li>
                </ul>
            </article>
        </div>
    </section>

    <section id="wpacu-gs-product-map" class="wpacu-gs-section" aria-labelledby="wpacu-gs-product-map-title">
        <div class="wpacu-gs-section-heading">
            <div class="wpacu-gs-kicker"><?php esc_html_e('Core working areas', 'wp-asset-clean-up'); ?></div>
            <h2 id="wpacu-gs-product-map-title" class="wpacu-gs-section-title">
                <?php esc_html_e('Use the right area for the right job.', 'wp-asset-clean-up'); ?>
            </h2>
            <p class="wpacu-gs-section-intro">
                <?php esc_html_e('Getting Started teaches the workflow. These are the main areas where you inspect, scale, optimize, audit, maintain, and troubleshoot your setup.', 'wp-asset-clean-up'); ?>
            </p>
        </div>

        <div class="wpacu-gs-product-map">
            <article class="wpacu-gs-product-card">
                <span class="wpacu-gs-icon wpacu-gs-icon--manager" aria-hidden="true"></span>
                <h3><?php esc_html_e('CSS & JS Manager', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Inspect loaded resources, create targeted unload rules and load exceptions, and manage asset behavior across supported page contexts.', 'wp-asset-clean-up'); ?></p>
                <a href="<?php echo esc_url($wpacu_gs_urls['manager']); ?>"><?php esc_html_e('Manage CSS and JavaScript', 'wp-asset-clean-up'); ?></a>
            </article>

            <article class="wpacu-gs-product-card is-higher-impact">
                <span class="wpacu-gs-product-badge is-caution"><?php esc_html_e('Higher impact', 'wp-asset-clean-up'); ?></span>
                <span class="wpacu-gs-icon wpacu-gs-icon--plugin" aria-hidden="true"></span>
                <h3><?php esc_html_e('Plugins Manager', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Stop entire plugins from loading in selected front-end or Dashboard contexts when their PHP, assets, and output are not required.', 'wp-asset-clean-up'); ?></p>
                <a href="<?php echo esc_url($wpacu_gs_urls['plugins_manager']); ?>"><?php esc_html_e('Manage plugin loading', 'wp-asset-clean-up'); ?></a>
            </article>

            <article class="wpacu-gs-product-card">
                <span class="wpacu-gs-icon wpacu-gs-icon--code" aria-hidden="true"></span>
                <h3><?php esc_html_e('Critical CSS', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Create general and specific Critical CSS rules for supported singular and archive contexts, with individual rules taking priority.', 'wp-asset-clean-up'); ?></p>
                <a href="<?php echo esc_url($wpacu_gs_urls['critical_css']); ?>"><?php esc_html_e('Manage Critical CSS', 'wp-asset-clean-up'); ?></a>
            </article>

            <article class="wpacu-gs-product-card is-overview">
                <span class="wpacu-gs-icon wpacu-gs-icon--overview" aria-hidden="true"></span>
                <h3><?php esc_html_e('Overview', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Audit CSS, JavaScript, Critical CSS, plugin rules, exceptions, notes, attributes, positions, and dormant entries from one place.', 'wp-asset-clean-up'); ?></p>
                <a href="<?php echo esc_url($wpacu_gs_urls['overview']); ?>"><?php esc_html_e('Review saved rules', 'wp-asset-clean-up'); ?></a>
            </article>

            <article class="wpacu-gs-product-card">
                <span class="wpacu-gs-icon wpacu-gs-icon--help" aria-hidden="true"></span>
                <h3><?php esc_html_e('Help & Documentation', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Use plain-English guidance, troubleshooting, technical documentation, and product support when a rule or performance result is unclear.', 'wp-asset-clean-up'); ?></p>
                <a href="<?php echo esc_url($wpacu_gs_urls['help']); ?>"><?php esc_html_e('Open Help Center', 'wp-asset-clean-up'); ?></a>
            </article>

            <article class="wpacu-gs-product-card">
                <span class="wpacu-gs-icon wpacu-gs-icon--settings" aria-hidden="true"></span>
                <h3><?php esc_html_e('Settings', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Configure Test Mode, resource loading, fonts, optimization behavior, source cleanup, and the plugin’s working preferences.', 'wp-asset-clean-up'); ?></p>
                <a href="<?php echo esc_url($wpacu_gs_urls['settings']); ?>"><?php esc_html_e('Review settings', 'wp-asset-clean-up'); ?></a>
            </article>
        </div>
    </section>

    <section class="wpacu-gs-final-cta" aria-labelledby="wpacu-gs-final-title">
        <div class="wpacu-gs-final-cta-copy">
            <h2 id="wpacu-gs-final-title"><?php esc_html_e('Start narrow. Scale only after the pattern is proven.', 'wp-asset-clean-up'); ?></h2>
            <p><?php esc_html_e('Use Test Mode, create one page-level rule, verify the real functionality, and replace repeated manual work only when the broader pattern is reliable.', 'wp-asset-clean-up'); ?></p>
        </div>

        <div class="wpacu-gs-final-cta-actions">
            <?php if ( ! $wpacu_gs_test_mode_enabled ) : ?>
                <a class="wpacu-gs-button wpacu-gs-button--primary" href="<?php echo esc_url($wpacu_gs_urls['test_mode']); ?>">
                    <?php esc_html_e('Turn on Test Mode', 'wp-asset-clean-up'); ?>
                </a>
            <?php else : ?>
                <a class="wpacu-gs-button wpacu-gs-button--primary" href="<?php echo esc_url($wpacu_gs_urls['manager']); ?>">
                    <?php esc_html_e('Create your first rule', 'wp-asset-clean-up'); ?>
                </a>
            <?php endif; ?>

            <a class="wpacu-gs-button wpacu-gs-button--ghost-light" href="<?php echo esc_url($wpacu_gs_urls['help']); ?>">
                <?php esc_html_e('Open Help Center', 'wp-asset-clean-up'); ?>
            </a>
        </div>
    </section>

    <p class="wpacu-gs-footnote">
        <?php
        echo wp_kses_post(
            __('Asset CleanUp Pro does not edit the original theme or plugin files and does not replace page caching. Performance results vary by website, page, configuration, device, and network.', 'wp-asset-clean-up')
        );
        ?>
    </p>
</div>

<script>
    /* global window, document */
    (function () {
        'use strict';

        var root = document.getElementById('wpacu-getting-started-page-wrap');

        if (! root) {
            return;
        }

        function updateWideLayout() {
            root.classList.toggle('wpacu-gs-is-wide-layout', root.getBoundingClientRect().width > 1420);
        }

        updateWideLayout();

        if ('ResizeObserver' in window) {
            new window.ResizeObserver(updateWideLayout).observe(root);
        } else {
            window.addEventListener('resize', updateWideLayout, { passive: true });
        }

        root.classList.add('has-js');

        var reducedMotion = false;
        var requestFrame = window.requestAnimationFrame || function (callback) {
            return window.setTimeout(callback, 16);
        };

        if (window.matchMedia) {
            reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        }

        function formatProgressText(template, completed, total) {
            return String(template || '')
                .replace(/%1\$d/g, String(completed))
                .replace(/%2\$d/g, String(total));
        }

        function updateLocationHash(targetId) {
            if (! window.history || ! window.history.replaceState) {
                return;
            }

            window.history.replaceState(
                null,
                '',
                window.location.pathname + window.location.search + '#' + targetId
            );
        }

        /*
         * Guided checklist
         *
         * This is deliberately local to the current browser. It is an onboarding aid,
         * not a claim that Asset CleanUp has detected the underlying task as complete.
         */
        var storageKey = root.getAttribute('data-progress-storage-key') || 'wpacu_pro_getting_started_progress_v1';
        var progressTextTemplate = root.getAttribute('data-progress-text-template') || '%1$d of %2$d complete';
        var progressAriaTemplate = root.getAttribute('data-progress-aria-template') || '%1$d of %2$d steps complete';
        var checkpoints = root.querySelectorAll('[data-wpacu-gs-checkpoint]');
        var progressBar = root.querySelector('[data-wpacu-gs-progress-bar]');
        var progressText = root.querySelector('[data-wpacu-gs-progress-text]');
        var progressTrack = root.querySelector('[data-wpacu-gs-progress-track]');
        var resetButton = root.querySelector('[data-wpacu-gs-progress-reset]');

        function readStoredProgress() {
            try {
                var rawValue = window.localStorage.getItem(storageKey);
                var parsedValue = rawValue ? JSON.parse(rawValue) : [];

                return Array.isArray(parsedValue) ? parsedValue : [];
            } catch (error) {
                return [];
            }
        }

        function writeStoredProgress(completedIds) {
            try {
                window.localStorage.setItem(storageKey, JSON.stringify(completedIds));
            } catch (error) {
                // Storage can be unavailable in private or restricted browser contexts.
            }
        }

        function getCompletedCheckpointIds() {
            var completedIds = [];

            Array.prototype.forEach.call(checkpoints, function (checkpoint) {
                if (checkpoint.checked) {
                    completedIds.push(checkpoint.getAttribute('data-wpacu-gs-checkpoint'));
                }
            });

            return completedIds;
        }

        function updateProgressDisplay() {
            var total = checkpoints.length;
            var completed = getCompletedCheckpointIds().length;
            var percentage = total > 0 ? Math.round((completed / total) * 100) : 0;

            if (progressBar) {
                progressBar.style.width = percentage + '%';
            }

            if (progressText) {
                progressText.textContent = formatProgressText(progressTextTemplate, completed, total);
            }

            if (progressTrack) {
                progressTrack.setAttribute('aria-valuenow', String(percentage));
                progressTrack.setAttribute(
                    'aria-valuetext',
                    formatProgressText(progressAriaTemplate, completed, total)
                );
            }
        }

        if (checkpoints.length) {
            var storedProgress = readStoredProgress();

            Array.prototype.forEach.call(checkpoints, function (checkpoint) {
                var checkpointId = checkpoint.getAttribute('data-wpacu-gs-checkpoint');

                checkpoint.checked = storedProgress.indexOf(checkpointId) !== -1;

                checkpoint.addEventListener('change', function () {
                    writeStoredProgress(getCompletedCheckpointIds());
                    updateProgressDisplay();
                });
            });

            updateProgressDisplay();
        }

        if (resetButton) {
            resetButton.addEventListener('click', function () {
                Array.prototype.forEach.call(checkpoints, function (checkpoint) {
                    checkpoint.checked = false;
                });

                writeStoredProgress([]);
                updateProgressDisplay();

                if (checkpoints.length) {
                    checkpoints[0].focus();
                }
            });
        }

        /* Keep nested action links from being interpreted as checklist clicks. */
        Array.prototype.forEach.call(root.querySelectorAll('.wpacu-gs-checkpoint-action'), function (actionLink) {
            actionLink.addEventListener('click', function (event) {
                event.stopPropagation();
            });
        });

        /*
         * Candidate highlight and smooth local navigation
         */
        var candidateTargetId = 'wpacu-gs-candidates';
        var candidateTarget = document.getElementById(candidateTargetId);
        var candidateBlock = candidateTarget
            ? candidateTarget.querySelector('.wpacu-gs-candidate-block:not(.is-caution)')
            : null;
        var highlightStartTimeout = null;
        var highlightEndTimeout = null;

        function removeCandidateHighlights() {
            if (candidateTarget) {
                candidateTarget.classList.remove('wpacu-gs-is-highlighted');
            }

            if (candidateBlock) {
                candidateBlock.classList.remove('wpacu-gs-is-highlighted');
            }
        }

        function highlightCandidates() {
            if (! candidateTarget) {
                return;
            }

            if (highlightEndTimeout) {
                window.clearTimeout(highlightEndTimeout);
            }

            removeCandidateHighlights();

            /* Force a reflow so both animations restart on repeated clicks. */
            void candidateTarget.offsetWidth;

            candidateTarget.classList.add('wpacu-gs-is-highlighted');

            if (candidateBlock) {
                candidateBlock.classList.add('wpacu-gs-is-highlighted');
            }

            highlightEndTimeout = window.setTimeout(function () {
                removeCandidateHighlights();
                highlightEndTimeout = null;
            }, 1700);
        }

        function scrollToLocalTarget(target, targetId) {
            var isCandidateTarget = targetId === candidateTargetId;

            if (highlightStartTimeout) {
                window.clearTimeout(highlightStartTimeout);
            }

            target.scrollIntoView({
                behavior: reducedMotion ? 'auto' : 'smooth',
                block: isCandidateTarget ? 'center' : 'start'
            });

            if (isCandidateTarget) {
                highlightStartTimeout = window.setTimeout(function () {
                    highlightCandidates();
                    highlightStartTimeout = null;
                }, reducedMotion ? 0 : 300);
            }

            updateLocationHash(targetId);
        }

        Array.prototype.forEach.call(root.querySelectorAll('a[href^="#wpacu-gs-"]'), function (link) {
            var targetId = link.getAttribute('href').slice(1);
            var target = document.getElementById(targetId);

            if (! target) {
                return;
            }

            link.addEventListener('click', function (event) {
                event.preventDefault();
                scrollToLocalTarget(target, targetId);
            });
        });

        /*
         * In-page navigation active state
         */
        var navigation = root.querySelector('[data-wpacu-gs-page-nav]');
        var navigationLinks = navigation ? navigation.querySelectorAll('a[href^="#wpacu-gs-"]') : [];
        var sections = [];

        Array.prototype.forEach.call(navigationLinks, function (link) {
            var targetId = link.getAttribute('href').slice(1);
            var target = document.getElementById(targetId);

            if (target) {
                sections.push({
                    id: targetId,
                    element: target,
                    link: link
                });
            }
        });

        function setActiveNavigationLink(activeId) {
            Array.prototype.forEach.call(navigationLinks, function (link) {
                var isActive = link.getAttribute('href') === '#' + activeId;

                link.classList.toggle('is-active', isActive);

                if (isActive) {
                    link.setAttribute('aria-current', 'location');
                } else {
                    link.removeAttribute('aria-current');
                }
            });
        }

        if ('IntersectionObserver' in window && sections.length) {
            var visibleSections = {};
            var observer = new window.IntersectionObserver(function (entries) {
                Array.prototype.forEach.call(entries, function (entry) {
                    visibleSections[entry.target.id] = entry.isIntersecting ? entry.intersectionRatio : 0;
                });

                var activeSection = null;
                var activeRatio = -1;

                sections.forEach(function (section) {
                    var ratio = visibleSections[section.id] || 0;

                    if (ratio > activeRatio) {
                        activeRatio = ratio;
                        activeSection = section;
                    }
                });

                if (activeSection && activeRatio > 0) {
                    setActiveNavigationLink(activeSection.id);
                }
            }, {
                root: null,
                rootMargin: '-18% 0px -62% 0px',
                threshold: [0, 0.1, 0.25, 0.5, 0.75]
            });

            sections.forEach(function (section) {
                observer.observe(section.element);
            });
        } else if (sections.length) {
            var ticking = false;

            window.addEventListener('scroll', function () {
                if (ticking) {
                    return;
                }

                ticking = true;

                requestFrame(function () {
                    var activeSection = sections[0];
                    var closestDistance = Number.POSITIVE_INFINITY;

                    sections.forEach(function (section) {
                        var distance = Math.abs(section.element.getBoundingClientRect().top - 120);

                        if (distance < closestDistance) {
                            closestDistance = distance;
                            activeSection = section;
                        }
                    });

                    setActiveNavigationLink(activeSection.id);
                    ticking = false;
                });
            }, { passive: true });
        }

        if (sections.length) {
            var initialHash = window.location.hash ? window.location.hash.slice(1) : '';
            var initialSectionExists = sections.some(function (section) {
                return section.id === initialHash;
            });

            setActiveNavigationLink(initialSectionExists ? initialHash : sections[0].id);
        }
    }());
</script>
