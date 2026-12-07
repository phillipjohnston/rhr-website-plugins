<?php
// no direct access
if (! isset($data)) {
	exit;
}
?>
<?php ob_start(); ?>
    function wpacuCollapsibleInit()
    {
        var wpacuContentLinks = document.getElementsByClassName('wpacu-assets-collapsible'),
            wpacuInlineCodeContentLinks = document.getElementsByClassName('wpacu-assets-inline-code-collapsible'),
            wpacuPluginToggleWrapLinks = document.getElementsByClassName('wpacu-plugin-contracted-wrap-link'),
            wpacuI, wpacuITwo, wpacuIThree;

        // "Styles" & "Scripts" main areas
        for (wpacuI = 0; wpacuI < wpacuContentLinks.length; wpacuI++) {
            wpacuContentLinks[wpacuI].addEventListener('click', function (e) {
                e.preventDefault();

                this.classList.toggle('wpacu-assets-collapsible-active');

                var assetsListContent = this.nextElementSibling;

                if (assetsListContent.style.maxHeight) {
                    assetsListContent.style.maxHeight = null;
                } else {
                    //assetsListContent.style.maxHeight = assetsListContent.scrollHeight + "px";
                    assetsListContent.style.maxHeight = 'inherit';
                }

                wpacuRefreshAssetGroupActions();
            });
        }

        // Inline code associated with the handle (expand)
        for (wpacuITwo = 0; wpacuITwo < wpacuInlineCodeContentLinks.length; wpacuITwo++) {
            wpacuInlineCodeContentLinks[wpacuITwo].addEventListener('click', function (e) {
                e.preventDefault();

                this.classList.toggle('wpacu-assets-inline-code-collapsible-active');

                var assetInlineCodeContent = this.nextElementSibling;
                assetInlineCodeContent = assetInlineCodeContent.nextElementSibling;

                if (assetInlineCodeContent.style.maxHeight) {
                    assetInlineCodeContent.style.maxHeight = null;
                } else {
                    assetInlineCodeContent.style.maxHeight = assetInlineCodeContent.scrollHeight + 'px';
                }
            });
        }

        for (wpacuIThree = 0; wpacuIThree < wpacuPluginToggleWrapLinks.length; wpacuIThree++) {
            wpacuPluginToggleWrapLinks[wpacuIThree].addEventListener('click', function (e) {
                e.preventDefault();

                var wpacuNext = this.nextElementSibling;

                if (this.classList.contains('wpacu-link-closed')) {
                    // Change Link Class
                    this.classList.remove('wpacu-link-closed');
                    this.classList.add('wpacu-link-open');

                    // Change Target Content  Class
                    wpacuNext.classList.remove('wpacu-area-closed');
                    wpacuNext.classList.add('wpacu-area-open');
                } else {
                    // Change Link Class
                    this.classList.remove('wpacu-link-open');
                    this.classList.add('wpacu-link-closed');

                    // Change Target Content Class
                    wpacuNext.classList.remove('wpacu-area-open');
                    wpacuNext.classList.add('wpacu-area-closed');
                }
            });
        }

        wpacuRefreshAssetGroupActions();
    }

    setTimeout(wpacuCollapsibleInit, 1000);

    function wpacuRefreshAssetGroupActions()
    {
        var area = document.getElementById('wpacu-assets-groups-change-state-area');

        if (! area) {
            return;
        }

        var links = document.getElementsByClassName('wpacu-assets-collapsible'),
            expandButton = document.getElementById('wpacu-assets-expand-all'),
            contractButton = document.getElementById('wpacu-assets-contract-all'),
            saving = area.getAttribute('data-wpacu-groups-saving') === '1',
            expanded = 0;

        for (var index = 0; index < links.length; index++) {
            if (links[index].classList.contains('wpacu-assets-collapsible-active')) {
                expanded++;
            }
        }

        if (expandButton) {
            expandButton.disabled = saving || links.length === 0 || expanded === links.length;
        }

        if (contractButton) {
            contractButton.disabled = saving || expanded === 0;
        }
    }

    function wpacuExpandAllMainAreas() {
        var wpacuI, assetsListContent, wpacuContentLinks = document.getElementsByClassName('wpacu-assets-collapsible');

        for (wpacuI = 0; wpacuI < wpacuContentLinks.length; wpacuI++) {
            wpacuContentLinks[wpacuI].classList.add('wpacu-assets-collapsible-active');
            assetsListContent = wpacuContentLinks[wpacuI].nextElementSibling;
            assetsListContent.style.maxHeight = 'inherit';
            assetsListContent.classList.remove('wpacu-open');
        }

        wpacuRefreshAssetGroupActions();
    }

    function wpacuContractAllMainAreas() {
        var wpacuI, assetsListContent, wpacuContentLinks = document.getElementsByClassName('wpacu-assets-collapsible');

        for (wpacuI = 0; wpacuI < wpacuContentLinks.length; wpacuI++) {
            wpacuContentLinks[wpacuI].classList.remove('wpacu-assets-collapsible-active');
            assetsListContent = wpacuContentLinks[wpacuI].nextElementSibling;
            assetsListContent.style.maxHeight = null;
        }

        wpacuRefreshAssetGroupActions();
    }

    function wpacuExpandAllInlineCodeAreas()
    {
        var wpacuIE,
            assetInlineCodeContent,
            wpacuInlineCodeContentLinks = document.getElementsByClassName('wpacu-assets-inline-code-collapsible');

        for (wpacuIE = 0; wpacuIE < wpacuInlineCodeContentLinks.length; wpacuIE++) {
            wpacuInlineCodeContentLinks[wpacuIE].classList.add('wpacu-assets-inline-code-collapsible-active');
            assetInlineCodeContent = wpacuInlineCodeContentLinks[wpacuIE].nextElementSibling;
            assetInlineCodeContent.style.maxHeight = assetInlineCodeContent.scrollHeight + 'px';
            assetInlineCodeContent.classList.remove('wpacu-open');
        }
    }

    <?php
    // "Styles" and "Scripts"
    if ($data['plugin_settings']['assets_list_layout_areas_status'] === 'contracted') {
    ?>
        wpacuContractAllMainAreas();
    <?php
    } else {
    ?>
        // Remove 'wpacu-open' and set the right max-height to ensure the click action below will work smoothly
        wpacuExpandAllMainAreas();
    <?php
    }

    // "Inline code associated with the handle" - Expand all
    if ($data['plugin_settings']['assets_list_inline_code_status'] !== 'contracted') {
        ?>
            wpacuExpandAllInlineCodeAreas();
        <?php
    }
    ?>

    /* Source: http://bdadam.com/blog/automatically-adapting-the-height-textarea.html */
    (function() {
        function wpacuAdjustTextareaHeight(el, minHeight) {
            // compute the height difference which is caused by border and outline
            var outerHeight = parseInt(window.getComputedStyle(el).height, 10);
            var diff = outerHeight - el.clientHeight;

            // set the height to 0 in case of it has to be shrinked
            el.style.height = 0;

            // set the correct height
            // el.scrollHeight is the full height of the content, not just the visible part
            el.style.height = Math.max(minHeight, el.scrollHeight + diff) + 'px';
        }


        // We use the "data-wpacu-adapt-height" attribute as a marker
        var wpacuTextAreas = [].slice.call(document.querySelectorAll('textarea[data-wpacu-adapt-height="1"]'));

        // Iterate through all the textareas on the page
        wpacuTextAreas.forEach(function(el) {
            // we need box-sizing: border-box, if the textarea has padding
            el.style.boxSizing = el.style.mozBoxSizing = 'border-box';

            // we don't need any scrollbars, do we? :)
            el.style.overflowY = 'hidden';

            // the minimum height initiated through the "rows" attribute
            var minHeight = el.scrollHeight;

            el.addEventListener('input', function() {
                wpacuAdjustTextareaHeight(el, minHeight);
            });

            // we have to readjust when window size changes (e.g. orientation change)
            window.addEventListener('resize', function() {
                wpacuAdjustTextareaHeight(el, minHeight);
            });

            // we adjust height to the initial content
            wpacuAdjustTextareaHeight(el, minHeight);
        });
    }());

    /* For Hardcoded Assets List */
    jQuery(document).ready(function($) {
        var $wpacuEl, $wpacuP, $wpacuUp, $wpacuPs, wpacuTotalHeight;

        $(document).on('click', '.wpacu-has-view-more > p.wpacu-view-more-link-area > a', function (e) {
            e.preventDefault();
            //console.log('View more click...');

            wpacuTotalHeight = 0;

            $wpacuEl = $(this);
            $wpacuP  = $wpacuEl.parent();
            $wpacuUp = $wpacuP.parent();
            $wpacuPs = $wpacuUp.find('div');

            // Measure how tall inside should be by adding together heights of all inside elements (except read-more)
            $wpacuPs.each(function () {
                wpacuTotalHeight += jQuery(this).outerHeight();
            });

            $wpacuUp.css({
                // Set height to prevent instant jumpdown when max height is removed
                'height': $wpacuUp.height(),
                'max-height': 9999
            }).animate({
                'height': wpacuTotalHeight
            }, function () {
                $wpacuUp.css({'height': 'auto'});
            });

            // Fade out read-more
            $wpacuP.fadeOut();

            // Prevent jump-down
            return false;
        });
    });
    <?php if (! defined('WPACU_PRO_PLUGIN_VERSION') && ! is_admin()) {
        $upgradeToProLink = apply_filters('wpacu_go_pro_affiliate_link', WPACU_PLUGIN_GO_PRO_URL . '?utm_source=manage_hardcoded_assets&utm_medium=go_pro_frontend');
    ?>
    document.querySelectorAll('.wpacu-manage-hardcoded-assets-requires-pro-popup').forEach(function(element) {
        element.addEventListener('click', function() {
            window.top.location.assign(<?php echo wp_json_encode($upgradeToProLink, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>);
        });
    });
    <?php } ?>

    <?php if ( ! defined('WPACU_PRO_PLUGIN_VERSION') ) { ?>
    (function () {
        // AJAX can replace the rows and run this template again.
        if (window.wpacuAssetRowTooltipsReady) { return; }
        window.wpacuAssetRowTooltipsReady = true;

        var positionLink = '.wpacu-asset-position-preview .go-pro-link-no-style';
        var selector = '.wpacu-script-attribute-pro-lock, ' + positionLink;
        var hovered, focused, scheduled;

        function position(lock) {
            if (!lock || !lock.isConnected) { return; }
            var tip = lock.querySelector('.wpacu-tooltip');
            var anchor = lock.getBoundingClientRect();
            var root = document.documentElement;
            var visibleTop = parseFloat(root.style.getPropertyValue('--wpacu-visible-top')) || 0;
            var visibleHeight = parseFloat(root.style.getPropertyValue('--wpacu-visible-height'));
            var visibleBottom = visibleTop + (isNaN(visibleHeight) ? root.clientHeight : visibleHeight);
            var fitHorizontally = lock.matches(positionLink);
            var visibleLeft = parseFloat(root.style.getPropertyValue('--wpacu-visible-left')) || 0;
            var visibleWidth = parseFloat(root.style.getPropertyValue('--wpacu-visible-width'));
            var visibleRight = visibleLeft + (isNaN(visibleWidth) ? root.clientWidth : visibleWidth);

            for (var parent = lock.parentElement; parent && parent !== document.body; parent = parent.parentElement) {
                var style = getComputedStyle(parent);
                var clips = /^(auto|scroll|hidden|clip)$/;
                if (clips.test(style.overflowY)) {
                    var top = parent.getBoundingClientRect().top + parent.clientTop;
                    visibleTop = Math.max(visibleTop, top);
                    visibleBottom = Math.min(visibleBottom, top + parent.clientHeight);
                }
                if (fitHorizontally && (clips.test(style.overflowX) || parent.classList.contains('wpacu_asset_row'))) {
                    var left = parent.getBoundingClientRect().left + parent.clientLeft;
                    visibleLeft = Math.max(visibleLeft, left);
                    visibleRight = Math.min(visibleRight, left + parent.clientWidth);
                }
            }

            if (fitHorizontally) {
                var gutter = 8;
                lock.style.setProperty('--wpacu-tooltip-room', Math.max(0, visibleRight - visibleLeft - 2 * gutter) + 'px');
                var halfWidth = tip.getBoundingClientRect().width / 2;
                var linkCenter = (anchor.left + anchor.right) / 2;
                var tipCenter = Math.max(visibleLeft + gutter + halfWidth, Math.min(linkCenter, visibleRight - gutter - halfWidth));
                lock.style.setProperty('--wpacu-tooltip-shift', (tipCenter - linkCenter) + 'px');
            }

            var dock = document.getElementById('wpacu-update-front-settings-area') || document.getElementById('wpacu-update-button-area');
            if (dock && dock.getClientRects().length) {
                var bar = dock.getBoundingClientRect();
                var box = tip.getBoundingClientRect();
                if (bar.bottom > anchor.bottom && bar.left < box.right && bar.right > box.left) {
                    visibleBottom = Math.min(visibleBottom, bar.top);
                }
            }
            var below = visibleBottom - anchor.bottom;
            var needed = tip.offsetHeight + parseFloat(getComputedStyle(lock).getPropertyValue('--wpacu-tooltip-gap'));
            lock.classList.toggle('wpacu-tooltip-above', below < needed && anchor.top - visibleTop > below);
        }

        function refresh() {
            if ((!hovered && !focused) || scheduled) { return; }
            scheduled = window.requestAnimationFrame(function () {
                scheduled = 0;
                position(hovered);
                if (focused !== hovered) { position(focused); }
            });
        }

        document.addEventListener('mouseover', function (event) {
            var lock = event.target.closest(selector);
            if (hovered !== lock) {
                hovered = lock;
                position(lock);
            }
        });
        document.addEventListener('mouseout', function (event) {
            if (hovered && !hovered.contains(event.relatedTarget)) { hovered = null; }
        });
        document.addEventListener('focusin', function (event) {
            focused = event.target.closest(selector);
            position(focused);
        });
        document.addEventListener('focusout', function () { focused = null; });
        window.addEventListener('scroll', refresh, true);
        window.addEventListener('resize', refresh);
        // The front-end manager exposes its visible part when the parent page scrolls.
        if (document.body.classList.contains('wpacu-frontend-manager-document')) {
            new MutationObserver(refresh).observe(document.documentElement, {attributes: true, attributeFilter: ['style']});
        }
    }());
    <?php } ?>

    document.addEventListener('click', function(event) {
        var trigger = event.target.closest('.wpacu-locked-checkbox-trigger, .wpacu-locked-checkbox-overlay');
        var visibleTooltips = document.querySelectorAll('.wpacu-locked-checkbox-overlay .wpacu-tooltip.wpacu-is-click-visible');

        visibleTooltips.forEach(function(tooltip) {
            if (! trigger || ! trigger.closest('.wpacu-locked-checkbox-option').contains(tooltip)) {
                tooltip.classList.remove('wpacu-is-click-visible');
                var previousOverlay = tooltip.closest('.wpacu-locked-checkbox-overlay');
                if (previousOverlay) {
                    previousOverlay.classList.remove('wpacu-has-visible-tooltip');
                }
            }
        });

        if (! trigger) {
            return;
        }

        var option = trigger.closest('.wpacu-locked-checkbox-option');
        var tooltip = option ? option.querySelector('.wpacu-locked-checkbox-overlay .wpacu-tooltip') : null;

        if (! tooltip) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        tooltip.classList.toggle('wpacu-is-click-visible');
        var overlay = tooltip.closest('.wpacu-locked-checkbox-overlay');
        if (overlay) {
            overlay.classList.toggle('wpacu-has-visible-tooltip', tooltip.classList.contains('wpacu-is-click-visible'));
        }
    }, true);
<?php echo \WpAssetCleanUp\OwnAssets::getInlineScriptTag(ob_get_clean(), array('type' => 'text/javascript', 'data-wpacu-own-inline-script' => 'true')); ?>
