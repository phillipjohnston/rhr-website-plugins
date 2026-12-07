/**
 * [START] Pro features
 */
document.addEventListener("DOMContentLoaded", function () {
    if (typeof jQuery === "undefined") {
        console.error("jQuery is not loaded. Asset CleanUp needs the jQuery library, so make sure it is loaded.");
        return;
    }

    (function($) {
        $.fn.wpAssetCleanUpPro = function() {
            return {
                cssJsManagerActions: function() {
                    let cbSelectorMakeExceptionOnPage = '.wpacu_load_it_option_on_this_page.wpacu_load_exception';

                    // Load it on all "post/page/custom post types" pages if specific taxonomies (e.g. Category, Tag) are set on those pages
                    $(document).on('change', '.wpacu_load_it_post_type_via_tax_checkbox', function () {
                        let $mainThis = $(this);
                        let $parentLi = $(this).parents('li');

                        // IS CHECKED
                        if ($(this).prop('checked')) {
                            let $termsDd = $parentLi.find('select');

                            if (typeof($termsDd.val()) !== 'undefined' && $termsDd.val() !== null && $termsDd.length > 0) {
                                $termsDd.on('chosen:hiding_dropdown change', function (evt, params) {
                                    if ($termsDd.val() === '[]' || $termsDd.val() === '' || $termsDd.val().length === 0) {
                                        $mainThis.prop('checked', false).trigger('change');
                                    }
                                });
                            }

                            if ($termsDd.html() === '') {
                                $termsDd.parent().parent().next('div[data-wpacu-tax-terms-options-loader]').show();
                                // Load the drop-down (while keeping it hidden and showing a preloader image)
                                // and then show the area when it's done and remove the preloader image
                                $.fn.wpAssetCleanUpPro().wpacuAjaxLoadAllSetTermsForPostType($termsDd, $parentLi);
                            } else {
                                // The options were already loaded (no more preloading needed)
                                $termsDd.prop('disabled', false) // mark it as enabled
                                    .focus() // focus on it
                                    .removeClass('wpacu_disabled');

                                $parentLi.find('.wpacu_handle_manage_post_type_via_tax_input_wrap')
                                    .removeClass('wpacu_hide'); // Show the input area
                            }
                        } else {
                            // IS UNCHECKED
                            $parentLi.find('.wpacu_handle_manage_post_type_via_tax_input_wrap').addClass('wpacu_hide'); // Hide the input area
                        }
                    });

                    // Load it on all author archive pages, e.g. /author/[any_author_here]/
                    $(document).on('change', cbSelectorMakeExceptionOnPage + ',' + '.wpacu_load_it_option_author_type', function () {
                        let handle = $(this).attr('data-handle');

                        if ($(this).prop('checked')) {
                            $(this).parent('label').addClass('wpacu_global_unload_exception');

                            // Uncheck "Unload on this page" as it's not relevant anymore
                            let asset_type = '';

                            if ($(this).hasClass('wpacu_style')) {
                                asset_type = 'style';
                            } else if ($(this).hasClass('wpacu_script')) {
                                asset_type = 'script';
                            }

                            // e.g. If "On this page" (load exception) is clicked
                            if ($(this).hasClass('wpacu_load_it_option_on_this_page')) {
                                // 'On all auhor archive pages' gets unchecked (if already checked)
                                // As it doesn't make any sense to have both checked
                                if ($('#wpacu_load_it_option_author_type_' + asset_type + '_' + handle).is(':checked')) {
                                    $('#wpacu_load_it_option_author_type_' + asset_type + '_' + handle).prop('checked', false).trigger('change');
                                }
                            }

                            // e.g. If 'On all author archive pages' is clicked
                            else if ($(this).hasClass('wpacu_load_it_option_author_type')) {
                                // "On this page" gets unchecked (if already checked)
                                // As it doesn't make any sense to have both checked
                                if ($('#wpacu_load_it_option_' + asset_type + '_' + handle).is(':checked')) {
                                    $('#wpacu_load_it_option_' + asset_type + '_' + handle).prop('checked', false).trigger('change');
                                } else if ($('#wpacu_bulk_unload_author_' + asset_type + '_' + handle).is(':checked')) {
                                    $('#wpacu_bulk_unload_author_' + asset_type + '_' + handle).prop('checked', false).trigger('change');
                                    $(this).prop('checked', false).trigger('change');
                                }
                            }

                            $(this).closest('tr').removeClass('wpacu_not_load');
                        } else {
                            $(this).parent('label').removeClass('wpacu_global_unload_exception');
                        }
                    });

                    // Load it for URLs with request URI matching this RegEx (make exception)
                    $(document).on('click change', '.wpacu_load_it_option_regex', function () {
                        let $parentLi = $(this).parents('li');

                        if ($(this).prop('checked')) {
                            $parentLi.find('textarea')
                                .prop('disabled', false) // mark it as enabled
                                .focus() // focus on it
                                .removeClass('wpacu_disabled');
                            $parentLi.find('.wpacu_load_regex_input_wrap').removeClass('wpacu_hide');
                        } else {
                            $parentLi.find('textarea')
                                .blur() // lose focus
                                .addClass('wpacu_disabled');

                            // Action taken if the input has no value
                            if ($parentLi.find('textarea').val().trim() === '') {
                                $parentLi.find('textarea')
                                    .prop('disabled', true).val(''); // unchecked with no value added to the input
                                $parentLi.find('.wpacu_load_regex_input_wrap').addClass('wpacu_hide');
                            }
                        }
                    });

                    // async, defer checkboxes actions
                    $(document).on('click change', '.wpacu_script_attr_rule_input', function (event) {
                        if ($(this).is(':checked')) {
                            // Does it have any "children"? Alert the admin about any possible issues if the attribute is applied
                            if (event.type === 'click') { // prevent double confirm
                                var anyScriptChildHandlesList = $(this).parents('tr.wpacu_asset_row').attr('data-script-child-handles'),
                                    scriptIsParentAlert = wpacu_object.script_is_parent_alert;

                                if ((typeof anyScriptChildHandlesList !== typeof undefined) && anyScriptChildHandlesList !== '') {
                                    scriptIsParentAlert = scriptIsParentAlert.replace('{wpacu_script_child_handles}', anyScriptChildHandlesList);

                                    if (! confirm(scriptIsParentAlert)) {
                                        return false;
                                    }
                                }
                            }

                            $(this).parents('ul').find('.wpacu_script_attr_rule_input').not($(this)).prop('checked', false);

                            if ($(this).hasClass('wpacu_script_attr_rule_global')) {
                                $(this).parents('ul').find('.wpacu-script-attr-make-exception').removeClass('wpacu_hide');
                            }
                        }

                        // Was a rule set, but it's not the site-wide one? Hide the make exception area
                        if (! $(this).parents('ul').find('.wpacu_script_attr_rule_global').is(':checked')) {
                            $(this).parents('ul').find('.wpacu-script-attr-make-exception').addClass('wpacu_hide');
                        }
                    });

                    // Media Query Load Values
                    $(document).on('change', '.wpacu-screen-size-load', function (e) {
                        let wpacuMediaQueriesLoadEnableCustom = ($(this).val() === '1'),
                            wpacuHandle = $(this).attr('data-handle'),
                            wpacuAssetType,
                            $wpacuHandleMediaQueriesLoadFieldArea,
                            $wpacuMediaQueryTextArea;
                        if ($(this).hasClass('wpacu-for-script')) {
                            wpacuAssetType = 'SCRIPT file';
                            $wpacuHandleMediaQueriesLoadFieldArea = $('.wpacu-handle-media-queries-load-field[data-script-handle="' + wpacuHandle + '"]');
                        } else if ($(this).hasClass('wpacu-for-style')) {
                            wpacuAssetType = 'CSS file';
                            $wpacuHandleMediaQueriesLoadFieldArea = $('.wpacu-handle-media-queries-load-field[data-style-handle="' + wpacuHandle + '"]');
                        } else {
                            return false; // should not reach it, but just in case
                        }

                        if ($wpacuHandleMediaQueriesLoadFieldArea.length < 1) {
                            return;
                        }

                        $wpacuMediaQueryTextArea = $wpacuHandleMediaQueriesLoadFieldArea.find(':input');
                        if (wpacuMediaQueriesLoadEnableCustom) {
                            if ($(this)[0].hasAttribute('data-wpacu-show-parent-alert')) {
                                let wpacuWarningNotification = wpacu_object.parent_asset_media_query_load_alert.replace('[asset_type]', wpacuAssetType);

                                if ( ! confirm(wpacuWarningNotification) ) {
                                    $(this).val(''); // on any screen size (switch to default)
                                    return false;
                                }
                            }

                            $wpacuHandleMediaQueriesLoadFieldArea.addClass('wpacu-is-visible');
                            $wpacuMediaQueryTextArea.prop('disabled', false);

                            if ($wpacuMediaQueryTextArea.val() === '') {
                                // Focus on the textarea to alter the admin about it as sometimes due to the layout styling, it's not very visible
                                $wpacuMediaQueryTextArea.focus();
                            }
                        } else {
                            //console.log('TextArea should be hidden.');
                            $wpacuHandleMediaQueriesLoadFieldArea.removeClass('wpacu-is-visible');

                            // Was the area hidden without any textarea value, and the value was null on a page load?
                            // Mark it as disabled (save total sent inputs for PHP processing)
                            // If there's ONLY space added (could be by mistake) to the textarea, ignore it as it's irrelevant
                            if (typeof($wpacuMediaQueryTextArea.val()) !== 'undefined' && $wpacuMediaQueryTextArea.val() !== null && $wpacuMediaQueryTextArea.val().trim() === '' && $wpacuMediaQueryTextArea.attr('data-wpacu-is-empty-on-page-load') === 'true') {
                                $wpacuMediaQueryTextArea.prop('disabled', true).val('');
                            }
                        }
                    });

                    },

                limitSubmittedFields: function () {
                    let preloadTargetInput    = '[data-wpacu-input="preload"]',
                        mediaQueryTargetInput = '[data-wpacu-input="media-query-select"]',
                        positionTargetInput   = '[data-wpacu-input="position-select"]',
                        postTypeViaTaxUnload  = '.wpacu_unload_it_post_type_via_tax_checkbox',
                        postTypeViaTaxLoad    = '.wpacu_load_it_post_type_via_tax_checkbox',

                        wpacuListToCheck = [];

                    // Edit post/page area (e.g. /wp-admin/post.php?post=[POST_ID_HERE]&action=edit)
                    // OR edit taxonomy area (e.g. /wp-admin/term.php?taxonomy=category&tag_ID=63&post_type=post)
                    if ($('body.wp-admin form#post').length > 0 || $('body.wp-admin form#edittag').length > 0) {
                        if ($('#wpacu_unload_assets_area_loaded').length < 1) {
                            return true; // the CSS/JS area is not loaded on edit post/page area, thus no reason to continue
                        }
                    }

                    if ($(preloadTargetInput).length > 0) {
                        wpacuListToCheck.push(preloadTargetInput);
                    }

                    if ($(mediaQueryTargetInput).length > 0) {
                        wpacuListToCheck.push(mediaQueryTargetInput);
                    }

                    if ($(positionTargetInput).length > 0) {
                        wpacuListToCheck.push(positionTargetInput);
                    }

                    if ($(postTypeViaTaxUnload).length > 0) {
                        wpacuListToCheck.push(postTypeViaTaxUnload);
                    }

                    if ($(postTypeViaTaxLoad).length > 0) {
                        wpacuListToCheck.push(postTypeViaTaxLoad);
                    }

                    if (wpacuListToCheck.length > 0) {
                        $(wpacuListToCheck.join()).each(function () {
                            // Empty preload values explicitly clear saved rules; disabled previews must stay disabled.
                            if ($(this).is(preloadTargetInput)) {
                                return;
                            }

                            //console.log($(this).val());
                            if ( ! $(this).val() ) {
                                let $thisEl = $(this);
                                $thisEl.prop('disabled', 'disabled');

                                setTimeout(function () {
                                    $thisEl.prop('disabled', false);
                                }, 2000); // restore them in case the user pressed "Preview Changes"
                            }

                            // Media Query Load
                            if ($(this).hasClass('wpacu-screen-size-load')) {
                                let dataHandle = $(this).attr('data-handle');
                                let selectMediaQueryEl = '#wpacu_handle_media_query_load_select_style_' + dataHandle;
                                let textareaMediaQueryEl = '#wpacu_handle_media_query_load_textarea_style_' + dataHandle;

                                let selectMediaQueryStatusOne = typeof($(selectMediaQueryEl)) !== 'undefined' &&
                                    $(selectMediaQueryEl).val() !== null &&
                                    $(selectMediaQueryEl).length > 0 &&
                                    ($(selectMediaQueryEl).val() === 1);

                                let textareaMediaQueryExistsWithoutValue = typeof($(textareaMediaQueryEl)) !== 'undefined' &&
                                    $(textareaMediaQueryEl).val() !== null &&
                                    $(textareaMediaQueryEl).length > 0 &&
                                    ! $(textareaMediaQueryEl).val();

                                if ( selectMediaQueryStatusOne && textareaMediaQueryExistsWithoutValue ) {
                                    let $thisEl = $(this);
                                    $thisEl.prop('disabled', 'disabled');

                                    $(textareaMediaQueryEl).prop('disabled', 'disabled');

                                    setTimeout(function () {
                                        $thisEl.prop('disabled', false);
                                        $(textareaMediaQueryEl).prop('disabled', false);
                                    }, 2000); // restore them in case the user pressed "Preview Changes"
                                }
                            }

                            // Position drop-down
                            if ($(this).attr('data-wpacu-input') === 'position-select' && $(this).val() === 'initial') {
                                let $thisEl = $(this);
                                $thisEl.prop('disabled', 'disabled');
                                setTimeout(function () {
                                    $thisEl.prop('disabled', false);
                                    }, 2000); // restore them in case the user pressed "Preview Changes"
                            }

                            // Unload post type based on its taxonomy values
                            if ($(this).hasClass('wpacu_unload_it_post_type_via_tax_checkbox')) {
                                let dataHandle = $(this).attr('data-handle');
                                let dataFor = $(this).attr('data-handle-for');

                                let $targetedDd = $('select.wpacu_unload_post_type_via_tax_dd[data-handle="' + dataHandle + '"][data-handle-for="' + dataFor + '"]');

                                if (typeof($targetedDd.val()) !== 'undefined' && $targetedDd.val() !== null && $targetedDd.length > 0 && ($targetedDd.val() === '[]' || $targetedDd.val() === '' || $targetedDd.val().length === 0)) {
                                    let $thisEl = $(this);
                                    $thisEl.prop('disabled', 'disabled');
                                    $targetedDd.prop('disabled', 'disabled');

                                    setTimeout(function () {
                                        $thisEl.prop('disabled', false);
                                        $targetedDd.prop('disabled', false);
                                    }, 2000); // restore them in case the user pressed "Preview Changes"
                                }
                            }

                            // Exception: Unload post type based on its taxonomy values
                            if ($(this).hasClass('wpacu_load_it_post_type_via_tax_checkbox')) {
                                let dataHandle = $(this).attr('data-handle');
                                let dataFor = $(this).attr('data-handle-for');

                                let $targetedDd = $('select.wpacu_load_post_type_via_tax_dd[data-handle="' + dataHandle + '"][data-handle-for="' + dataFor + '"]')

                                if (typeof($targetedDd.val()) !== 'undefined' && $targetedDd.val() !== null && $targetedDd.length > 0 && ($targetedDd.val() === '[]' || $targetedDd.val() === '' || $targetedDd.val().length === 0)) {
                                    let $thisEl = $(this); // for the timeout
                                    $thisEl.prop('disabled', 'disabled');
                                    $targetedDd.prop('disabled', 'disabled');

                                    setTimeout(function () {
                                        $thisEl.prop('disabled', false);
                                        $targetedDd.prop('disabled', false);
                                    }, 2000); // restore them in case the user pressed "Preview Changes"
                                }
                            }

                            });
                    }
                    return true;
                },

                triggerForHardcodedAssets: function () {
                    setTimeout(function () {
                        // [Start] Only for hardcoded assets
                        let hardcodedRowTarget = '[data-is-hardcoded-asset="true"]';

                        if ($(hardcodedRowTarget).length > 0) {
                            let hardcodedAssetsTrAreas = document.querySelectorAll(hardcodedRowTarget + ' .wpacu_asset_size_area');

                            let wpacuObserverHardcodedAssets = new ResizeObserver(entries => {
                                for (let entry of entries) {
                                    let wpacuAssetSizeArea = entry.target;

                                    if ($(entry.target.parentNode).attr('data-wpacu-row-status') === 'contracted') {
                                        wpacuAssetSizeArea.classList.add('wpacu_prepend_sign_before');
                                    } else {
                                        wpacuAssetSizeArea.classList.remove('wpacu_prepend_sign_before');
                                    }
                                }
                            });

                            hardcodedAssetsTrAreas.forEach(entry => {
                                wpacuObserverHardcodedAssets.observe(entry);
                            });

                            $.each($(hardcodedRowTarget), function (index, value) {
                                $.fn.wpAssetCleanUpPro().updateHardcodedDataHiddenFieldStatus($(this));

                                });

                            $(hardcodedRowTarget).on('change', ':input', function () {
                                // If all three checkboxes () are off, mark the hidden input with the hardcoded data as hidden to have fewer inputs submitted
                                // This is good in case there are only 1000 maximum fields set for the maximum post fields that can be sent (php.ini)
                                $.fn.wpAssetCleanUpPro().updateHardcodedDataHiddenFieldStatus($(this).parents('[data-is-hardcoded-asset]'));
                            });
                        }
                        // [End] Only for hardcoded assets
                    }, 1100);
                },
                updateHardcodedDataHiddenFieldStatus: function ($parentTr) {
                    // If all three checkboxes () are off, mark the hidden input with the hardcoded data as hidden to have fewer inputs submitted
                    // This is good in case there are only 1000 maximum fields set for the maximum post fields that can be sent (php.ini)
                    let hardcodedAssetGeneratedHandle = false;

                    if ($parentTr.is('[data-style-handle-row]')) {
                        hardcodedAssetGeneratedHandle = $parentTr.attr('data-style-handle-row');
                    } else if ($parentTr.is('[data-script-handle-row]')) {
                        hardcodedAssetGeneratedHandle = $parentTr.attr('data-script-handle-row');
                    }

                    if ( ! hardcodedAssetGeneratedHandle ) {
                        return;
                    }

                    if (  $parentTr.find('.wpacu_unload_rule_input:checked').length > 0 ||
                          $parentTr.find('.wpacu_load_exception:checked').length > 0 ||
                        ( $parentTr.find('select[data-wpacu-input="position-select"]').length > 0 && ($parentTr.find('select[data-wpacu-input="position-select"]').val() === 'head' || $parentTr.find('select[data-wpacu-input="position-select"]').val() === 'body') ) ||
                        ( $parentTr.find('select[data-wpacu-input="preload"]').length > 0 && ($parentTr.find('select[data-wpacu-input="preload"]').val() !== 'basic' || $parentTr.find('select[data-wpacu-input="preload"]').val() !== 'async') ) ||
                          $parentTr.hasClass('wpacu_not_load') ) {
                        // A rule is set
                        $('#' + hardcodedAssetGeneratedHandle + '_hardcoded_data').prop('disabled', false);
                    } else {
                        // No rule is set
                        $('#' + hardcodedAssetGeneratedHandle + '_hardcoded_data').prop('disabled', true);
                    }
                },

                initPluginManagerSettingControls: function () {
                    // Status of the rules
                    const $wpacuSettingControls = $('[data-wpacu-setting]');
                    const $uninitializedControls = $wpacuSettingControls.not('[data-wpacu-master-ready="1"]');

                    const wpacuGetSettingControlGroup = function ($settingControl) {
                        if ( ! $settingControl.is(':radio') ) {
                            return $settingControl;
                        }

                        const settingControlName = $settingControl.attr('name');

                        if ( ! settingControlName ) {
                            return $settingControl;
                        }

                        return $wpacuSettingControls.filter(function () {
                            return this.type === 'radio' && this.name === settingControlName;
                        });
                    };

                    const wpacuDispatchSettingChange = function (settingControl) {
                        if ( ! settingControl ) {
                            return;
                        }

                        /*
                         * Dispatch a native event so both the jQuery handlers from this
                         * file and the native listeners from the layout scripts are run.
                         */
                        if (typeof window.Event === 'function') {
                            settingControl.dispatchEvent(
                                new window.Event('change', { bubbles: true })
                            );

                            return;
                        }

                        const changeEvent = document.createEvent('HTMLEvents');
                        changeEvent.initEvent('change', true, false);
                        settingControl.dispatchEvent(changeEvent);
                    };

                    /*
                     * Remember the state rendered by PHP. This becomes the last known
                     * successfully saved state and is restored if an AJAX request fails.
                     */
                    $uninitializedControls.each(function () {
                        this.wpacuLastSavedChecked = Boolean(this.checked);
                    });

                    $uninitializedControls.on('change', function () {
                        const $wpacuSettingControl = $(this);
                        const $wpacuSettingControlGroup = wpacuGetSettingControlGroup($wpacuSettingControl);
                        const skipAjaxRequest = this.wpacuSkipNextSettingAjax === true;
                        const wpacuSetting = $wpacuSettingControl.attr('data-wpacu-setting');

                        this.wpacuSkipNextSettingAjax = false;

                        let wpacuSettingKey = '';
                        let wpacuSettingValue;

                        const wpacuSpinnerElId = '#wpacu-main-loading-spinner';
                        const wpacuSpinnerElTextId = '#wpacu-main-loading-spinner-text';

                        if (
                            wpacuSetting === 'plugins_manager_front_disable'
                            || wpacuSetting === 'plugins_manager_dash_disable'
                        ) {
                            wpacuSettingKey = wpacuSetting;
                            wpacuSettingValue = $wpacuSettingControl.is(':checked') ? 0 : 1;

                            const navElement = '#wpacu-sub-page-nav-plugins-manager-'
                                + $wpacuSettingControl.attr('data-wpacu-type');

                            $(navElement).toggleClass(
                                'wpacu-disabled',
                                wpacuSettingValue === 1
                            );
                        } else if (wpacuSetting === 'plugins_manage_dash_restore_left_sidebar') {
                            wpacuSettingKey = wpacuSetting;
                            wpacuSettingValue = $wpacuSettingControl.is(':checked') ? 1 : 0;
                        } else if (wpacuSetting === 'plugins_manage_dash_restore_left_sidebar_options/loading_type') {
                            wpacuSettingKey = 'plugins_manage_dash_restore_left_sidebar_options';
                            wpacuSettingValue = {
                                loading_type: $wpacuSettingControl.val()
                            };
                        }

                        /*
                         * Apply the visual state immediately. This section is also run
                         * when restoring the control after a failed request.
                         */
                        if (
                            wpacuSetting === 'plugins_manager_front_disable'
                            || wpacuSetting === 'plugins_manager_dash_disable'
                        ) {
                            $('.wpacu-plugins-rules-frame').toggleClass('is-paused', wpacuSettingValue === 1);
                            $('#wpacu-plugins-load-manager-wrap').toggleClass(
                                'wpacu-area-disabled',
                                wpacuSettingValue === 1
                            );
                        }

                        /*
                         * Do not show the spinner or send a request when the setting
                         * is not recognised.
                         */
                        if ( ! wpacuSettingKey ) {
                            console.error(
                                'wpacuSettingKey is not set. Ensure the condition for the setting is correct.'
                            );

                            return;
                        }

                        /*
                         * This change event was dispatched only to restore the dependent
                         * UI after an unsuccessful request. Do not send another request.
                         */
                        if (skipAjaxRequest) {
                            return;
                        }

                        if ($(wpacuSpinnerElId).length > 0) {
                            $(wpacuSpinnerElId).removeClass('wpacu_hide');

                            $(wpacuSpinnerElTextId).html(
                                $('div[data-wpacu-updating-text="1"]').html()
                            );
                        }

                        const requestData = {
                            action: wpacu_object.plugin_prefix + '_update_plugin_setting',
                            wpacu_setting_key: wpacuSettingKey,
                            wpacu_setting_value: wpacuSettingValue,
                            wpacu_time_r: new Date().getTime(),
                            wpacu_nonce: wpacu_object.wpacu_update_plugin_setting_nonce
                        };

                        const wpacuRememberSavedSettingState = function () {
                            $wpacuSettingControlGroup.each(function () {
                                this.wpacuLastSavedChecked = Boolean(this.checked);
                            });
                        };

                        const wpacuRestoreSavedSettingState = function () {
                            $wpacuSettingControlGroup.each(function () {
                                this.checked = this.wpacuLastSavedChecked === true;
                            });

                            /*
                             * For radio controls, dispatch the event from the radio that
                             * has just been restored. For checkboxes, use the same control.
                             */
                            const restoredSettingControl =
                                $wpacuSettingControlGroup.filter(':checked').get(0)
                                || $wpacuSettingControl.get(0);

                            if (restoredSettingControl) {
                                restoredSettingControl.wpacuSkipNextSettingAjax = true;
                                wpacuDispatchSettingChange(restoredSettingControl);
                            }
                        };

                        const wpacuHandleSettingSaveFailure = function () {
                            $(wpacuSpinnerElId).addClass('wpacu_hide');

                            wpacuRestoreSavedSettingState();

                            /*
                             * Let the restored change event finish updating the layout
                             * picker and the dependent option areas before showing this.
                             */
                            window.setTimeout(function () {
                                window.alert(
                                    'The setting could not be saved. Please try again.'
                                );
                            }, 0);
                        };

                        $.post(wpacu_object.ajax_url, requestData)
                            .done(function (response) {
                                if (String(response).trim() === 'DONE') {
                                    wpacuRememberSavedSettingState();
                                    $(wpacuSpinnerElId).addClass('wpacu_hide');

                                    return;
                                }

                                console.warn('Unexpected response:', response);
                                wpacuHandleSettingSaveFailure();
                            })
                            .fail(function (jqXHR, textStatus, errorThrown) {
                                console.error(
                                    'AJAX request failed:',
                                    textStatus,
                                    errorThrown
                                );

                                wpacuHandleSettingSaveFailure();
                            });
                    });

                    $uninitializedControls.attr('data-wpacu-master-ready', '1');
                },

                initPluginLoadManager: function () {
                    // Global controls also exist in By page, without the legacy list wrapper.
                    $.fn.wpAssetCleanUpPro().initPluginManagerSettingControls();
                    if ($('#wpacu-plugins-load-manager-wrap').length > 0) {
                        setTimeout(function () {
                            $.fn.wpAssetCleanUpPro().pluginLoadManager();
                        }, 200);
                    }
                },

                pluginLoadManager: function () {
                    $.fn.wpAssetCleanUpPro().initPluginManagerSettingControls();
                    const wpacuChosenMaxVisibleChoices = 4;

                    const wpacuUpdateChosenCompactSelectionsDisplay = function ($select, expandAllChoices) {
                        if ( ! $select.hasClass('wpacu_chosen_compact_selections') || ! $select.data('chosen')) {
                            return;
                        }

                        const chosenInstance = $select.data('chosen');
                        const $chosenContainer = $select.next('.chosen-container');
                        const $choicesList = $chosenContainer.find('ul.chosen-choices').first();
                        const $choices = $choicesList.children('li.search-choice');

                        if ($chosenContainer.length < 1 || $choicesList.length < 1) {
                            return;
                        }

                        // Use the shorter label prepared for selected values. The complete option label
                        // (for example, including the ID or post count) remains available as a tooltip.
                        $choices.each(function () {
                            const $choice = $(this);
                            const optionArrayIndex = parseInt(
                                $choice.find('.search-choice-close').attr('data-option-array-index'),
                                10
                            );
                            const chosenOptionData = chosenInstance.results_data[optionArrayIndex];

                            if ( ! chosenOptionData || typeof chosenOptionData.options_index === 'undefined') {
                                return;
                            }

                            const option = $select.get(0).options[chosenOptionData.options_index];

                            if ( ! option) {
                                return;
                            }

                            const $option = $(option);
                            const selectionText = $option.attr('data-wpacu-selection-text');

                            if (selectionText) {
                                $choice.find('span').first().text(selectionText);
                                $choice.attr('title', $.trim($option.text()));
                            }
                        });

                        $choicesList.children('.wpacu-chosen-more-count').remove();
                        $choices.removeClass('wpacu-chosen-choice-hidden').removeAttr('aria-hidden');
                        $chosenContainer.toggleClass('wpacu-chosen-compact-expanded', !! expandAllChoices);

                        if (expandAllChoices || $choices.length <= wpacuChosenMaxVisibleChoices) {
                            return;
                        }

                        const hiddenCount = $choices.length - wpacuChosenMaxVisibleChoices;
                        const $hiddenChoices = $choices.slice(wpacuChosenMaxVisibleChoices);
                        const $moreItem = $('<li />', {
                            'class': 'wpacu-chosen-more-count'
                        });
                        const $moreButton = $('<button />', {
                            'type': 'button',
                            'class': 'wpacu-chosen-more-button',
                            'title': '+ ' + hiddenCount + ' more'
                        }).text('+ ' + hiddenCount + ' more');

                        $hiddenChoices.addClass('wpacu-chosen-choice-hidden').attr('aria-hidden', 'true');

                        const openAllChoices = function (event) {
                            event.preventDefault();
                            event.stopPropagation();

                            wpacuUpdateChosenCompactSelectionsDisplay($select, true);
                            $select.trigger('chosen:open');
                        };

                        // The direct mousedown handler runs before Chosen's container handler,
                        // preventing the summary button from disappearing before it can open.
                        $moreButton.on('mousedown.wpacuChosenCompact click.wpacuChosenCompact', openAllChoices);
                        $moreItem.append($moreButton).insertBefore($choicesList.children('li.search-field').first());
                    };

                    $(document)
                        .off('.wpacuChosenCompact')
                        .on('chosen:showing_dropdown.wpacuChosenCompact', 'select.wpacu_chosen_compact_selections', function () {
                            wpacuUpdateChosenCompactSelectionsDisplay($(this), true);
                        })
                        .on('chosen:hiding_dropdown.wpacuChosenCompact', 'select.wpacu_chosen_compact_selections', function () {
                            const $select = $(this);

                            setTimeout(function () {
                                wpacuUpdateChosenCompactSelectionsDisplay($select, false);
                            }, 0);
                        })
                        .on('change.wpacuChosenCompact chosen:updated.wpacuChosenCompact', 'select.wpacu_chosen_compact_selections', function () {
                            const $select = $(this);

                            setTimeout(function () {
                                const $chosenContainer = $select.next('.chosen-container');
                                wpacuUpdateChosenCompactSelectionsDisplay(
                                    $select,
                                    $chosenContainer.hasClass('chosen-with-drop')
                                );
                            }, 0);
                        });

                    const wpacuInitPluginRuleDropdown = function ($select) {
                        if ($select.hasClass('wpacu_select2_ajax_taxonomy_terms') || $select.hasClass('wpacu_select2_ajax_singular_posts') || $select.hasClass('wpacu_select2_ajax_author_archives')) {
                            if (typeof $.fn.select2 !== 'function' || $select.hasClass('select2-hidden-accessible')) {
                                return;
                            }

                            const select2Options = {
                                width: '100%',
                                placeholder: $select.attr('data-placeholder'),
                                templateSelection: function (data) {
                                    if (data.selection_text) {
                                        return data.selection_text;
                                    }

                                    if (data.element) {
                                        const selectionText = $(data.element).attr('data-wpacu-selection-text');

                                        if (selectionText) {
                                            return selectionText;
                                        }
                                    }

                                    return data.text;
                                },
                                minimumInputLength: parseInt($select.attr('data-wpacu-minimum-input-length'), 10) || 1,
                                ajax: {
                                    url: wpacu_object.ajax_url,
                                    dataType: 'json',
                                    delay: 250,
                                    cache: true,
                                    data: function (params) {
                                        return {
                                            action: $select.attr('data-wpacu-ajax-action'),
                                            wpacu_security: $select.attr('data-wpacu-ajax-nonce'),
                                            keyword: params.term || '',
                                            page_number: params.page || 1
                                        };
                                    },
                                    processResults: function (response) {
                                        return response;
                                    }
                                },
                                language: {
                                    inputTooShort: function () {
                                        return $select.hasClass('wpacu_select2_ajax_singular_posts') ? 'Type at least two characters to search' : 'Type at least one character to search';
                                    },
                                    searching: function () {
                                        if ($select.hasClass('wpacu_select2_ajax_singular_posts')) {
                                            return 'Searching singular pages...';
                                        }

                                        return $select.hasClass('wpacu_select2_ajax_author_archives') ? 'Searching authors...' : 'Searching taxonomy terms...';
                                    },
                                    noResults: function () {
                                        if ($select.hasClass('wpacu_select2_ajax_singular_posts')) {
                                            return 'No matching singular pages found';
                                        }

                                        return $select.hasClass('wpacu_select2_ajax_author_archives') ? 'No matching authors found' : 'No matching taxonomy terms found';
                                    }
                                }
                            };

                            const $singularModal = $select.closest('.wpacu-singular-posts-modal-dialog');
                            if ($singularModal.length > 0) {
                                select2Options.dropdownParent = $singularModal;
                            }

                            $select.select2(select2Options);

                            return;
                        }

                        if ($select.hasClass('wpacu_chosen_compact_selections')) {
                            if (typeof $.fn.chosen !== 'function') {
                                return;
                            }

                            if ($select.data('chosen')) {
                                wpacuUpdateChosenCompactSelectionsDisplay(
                                    $select,
                                    $select.next('.chosen-container').hasClass('chosen-with-drop')
                                );
                                return;
                            }

                            $select.chosen({
                                width: '100%',
                                search_contains: true,
                                placeholder_text_multiple: $select.attr('data-placeholder')
                            });

                            wpacuUpdateChosenCompactSelectionsDisplay($select, false);

                            return;
                        }

                        if ($select.hasClass('wpacu_chosen_can_be_later_enabled') && ! $select.data('chosen')) {
                            $select.chosen({'width': '100%'});
                        }
                    };

                    const wpacuRefreshSpecificAuthorArchiveRuleState = function (wpacuPluginPath, ruleMode) {
                        const $generalRuleCheckbox = $('.wpacu_plugin_' + ruleMode + '_via_archive[data-wpacu-plugin-path="' + wpacuPluginPath + '"]');
                        const $generalRuleSelect = $('.wpacu_plugin_' + ruleMode + '_via_archive_select_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                            .find('select.wpacu_plugin_manage_' + ruleMode + '_via_archive');
                        const selectedArchiveTypes = $generalRuleSelect.val() || [];
                        const allAuthorArchivesSelected = $generalRuleCheckbox.prop('checked')
                            && selectedArchiveTypes.map(String).indexOf('author') !== -1;
                        const $specificRule = $('[data-wpacu-specific-author-archive-rule="true"][data-wpacu-plugin-path="' + wpacuPluginPath + '"][data-wpacu-rule-mode="' + ruleMode + '"]');

                        if ($specificRule.length < 1) {
                            return;
                        }

                        $specificRule
                            .toggleClass('wpacu-author-archive-rule-redundant', allAuthorArchivesSelected)
                            .attr('aria-disabled', allAuthorArchivesSelected ? 'true' : 'false');

                        $specificRule.find('.wpacu-author-archive-all-selected-notice')
                            .toggleClass('wpacu_hide', ! allAuthorArchivesSelected);

                        // Keep the form fields enabled so previously saved author IDs are not
                        // discarded on submit. Only remove them from the keyboard tab order.
                        $specificRule.find('.wpacu-specific-author-archive-rule-controls input, .wpacu-specific-author-archive-rule-controls button')
                            .attr('tabindex', allAuthorArchivesSelected ? '-1' : null);
                    };

                    const wpacuRefreshAllSpecificAuthorArchiveRuleStates = function () {
                        $('[data-wpacu-specific-author-archive-rule="true"]').each(function () {
                            wpacuRefreshSpecificAuthorArchiveRuleState(
                                $(this).attr('data-wpacu-plugin-path'),
                                $(this).attr('data-wpacu-rule-mode')
                            );
                        });
                    };

                    $(document).on(
                        'change',
                        'select.wpacu_plugin_manage_unload_via_archive, select.wpacu_plugin_manage_load_via_archive',
                        function () {
                            const ruleMode = $(this).hasClass('wpacu_plugin_manage_unload_via_archive') ? 'unload' : 'load';
                            const wpacuPluginPath = $(this).closest('[data-wpacu-plugin-path]').attr('data-wpacu-plugin-path');

                            if (wpacuPluginPath) {
                                wpacuRefreshSpecificAuthorArchiveRuleState(wpacuPluginPath, ruleMode);
                            }
                        }
                    );

                    // When clicking "Enable all the rules below"
                    $(document).on('change', '#' + wpacu_object.plugin_prefix + '_plugins_manager_checkbox', function () {
                        if ($(this).is(':checked')) {
                            $('#wpacu-plugins-manager-left-sidebar-options').removeClass('wpacu_hide');
                        } else {
                            $('#wpacu-plugins-manager-left-sidebar-options').addClass('wpacu_hide');
                        }
                    });

                    // When clicking "Restore the left sidebar area as it was"
                    $(document).on('change', '#' + wpacu_object.plugin_prefix + '_plugins_manager_left_sidebar_restore', function () {
                        if ($(this).closest('.wpacu-pm-settings-page').length > 0) {
                            return;
                        }

                        if ($(this).is(':checked')) {
                            $('#wpacu-left-sidebar-loading-options-area').fadeIn('fast');
                        } else {
                            $('#wpacu-left-sidebar-loading-options-area').fadeOut('fast');
                        }
                    });

                    const wpacuSyncPluginsManagerSettingsPage = function ($page) {
                        if ($page.length < 1) {
                            return;
                        }

                        const dashboardAvailable = $page.attr('data-wpacu-dashboard-filtering-available') === '1';
                        const restoreSidebar = $('#' + wpacu_object.plugin_prefix + '_plugins_manager_left_sidebar_restore').is(':checked');

                        $page.find('.wpacu-pm-settings-dashboard-config').css('opacity', dashboardAvailable ? 1 : 0.4);
                        $page.find('#wpacu-left-sidebar-loading-options-area').css('opacity', restoreSidebar ? 1 : 0.4).show();
                    };

                    $(function () {
                        wpacuSyncPluginsManagerSettingsPage($('.wpacu-pm-settings-page'));
                    });

                    $(document).on(
                        'change',
                        '.wpacu-pm-settings-page #wpacu_plugins_manager_front_disable_checkbox, '
                        + '.wpacu-pm-settings-page #wpacu_plugins_manager_dash_enable_checkbox, '
                        + '.wpacu-pm-settings-page #' + wpacu_object.plugin_prefix + '_plugins_manager_left_sidebar_restore',
                        function () {
                            wpacuSyncPluginsManagerSettingsPage($(this).closest('.wpacu-pm-settings-page'));
                        }
                    );

                    // Plugin: Load it (default)
                    $('.wpacu_plugin_load_it').on('click', function () {
                        let wpacuPluginPath = $(this).attr('data-wpacu-plugin-path');

                        if ($(this).prop('checked')) {
                            // Hide load exception area
                            $.fn.wpAssetCleanUpPro().hidePluginLoadExceptionArea(wpacuPluginPath);

                            // Hide unload via RegEx input (if shown)
                            $('.wpacu_plugin_unload_regex_input_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .addClass('wpacu_hide');

                            // Remove class for unload site-wide & unload via RegEx
                            $('.wpacu_plugin_unload_site_wide[data-wpacu-plugin-path="' + wpacuPluginPath + '"]').parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');
                            $('.wpacu_plugin_unload_regex_option[data-wpacu-plugin-path="' + wpacuPluginPath + '"]').parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');
                        }
                    });

                    // Plugin: Unload site-wide (everywhere)
                    $('.wpacu_plugin_unload_site_wide').on('click', function () {
                        let wpacuPluginPath = $(this).attr('data-wpacu-plugin-path');

                        if ($(this).prop('checked')) {
                            $(this).parent('label').addClass('wpacu_plugin_unload_rule_input_checked');
                            // Remove highlight for unload on the home page
                            $('.wpacu_plugin_unload_home_page[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .prop('checked', false)
                                .parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');

                            // Remove highlight for unload on selected singular entries
                            $('.wpacu_plugin_unload_via_post[data-wpacu-plugin-path="' + wpacuPluginPath + '"]').prop('checked', false).parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');
                            $('.wpacu_plugin_unload_via_post_select_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]').addClass('wpacu_hide');

                            // Remove highlight for unload via post type
                            $('.wpacu_plugin_unload_via_post_type[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .prop('checked', false)
                                .parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');


                            // Remove highlight for unload based on post taxonomy terms
                            $('.wpacu_plugin_unload_via_post_tax_term[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .prop('checked', false)
                                .parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');

                            $('.wpacu_plugin_unload_via_post_tax_term_select_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .addClass('wpacu_hide');

                            // Remove highlight for unload on selected taxonomy term pages
                            $('.wpacu_plugin_unload_via_tax_term[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .prop('checked', false)
                                .parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');

                            $('.wpacu_plugin_unload_via_tax_term_select_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .addClass('wpacu_hide');

                            // Remove highlight for unload via tax
                            $('.wpacu_plugin_unload_via_tax[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .prop('checked', false)
                                .parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');

                            $('.wpacu_plugin_unload_via_tax_select_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .addClass('wpacu_hide');

                            // Remove highlight for unload via archive
                            $('.wpacu_plugin_unload_via_archive[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .prop('checked', false)
                                .parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');

                            $('.wpacu_plugin_unload_via_archive_select_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .addClass('wpacu_hide');

                            // Remove highlight for unload on selected author archive pages
                            $('.wpacu_plugin_unload_via_author_archive[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .prop('checked', false)
                                .parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');

                            $('.wpacu_plugin_unload_via_author_archive_select_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .addClass('wpacu_hide');

                            // Remove highlight for unload logged-in via role
                            $('.wpacu_plugin_unload_logged_in_via_role[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .prop('checked', false)
                                .parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');

                            $('.wpacu_plugin_unload_logged_in_via_role_select_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .addClass('wpacu_hide');

                            // Remove highlight for unload via RegEx
                            $('.wpacu_plugin_unload_regex_option[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .prop('checked', false)
                                .parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');

                            // Hide unload if user is logged-in (if shown)
                            $('.wpacu_plugin_unload_logged_in[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .prop('checked', false)
                                .parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');

                            // Hide unload via post type drop-down (if shown)
                            $('.wpacu_plugin_unload_via_post_type_select_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .addClass('wpacu_hide');

                            // Hide unload via RegEx input (if shown)
                            $('.wpacu_plugin_unload_regex_input_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .addClass('wpacu_hide');

                            // Show load exception area
                            $.fn.wpAssetCleanUpPro().showPluginLoadExceptionArea(wpacuPluginPath);
                        } else {
                            $(this).parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');

                            // Hide load exception area (if no other unload rules are set)
                            $.fn.wpAssetCleanUpPro().hidePluginLoadExceptionArea(wpacuPluginPath);
                        }

                        wpacuRefreshSpecificAuthorArchiveRuleState(wpacuPluginPath, 'unload');
                    });

                    $('.wpacu_plugin_unload_home_page').on('click', function () {
                        let wpacuPluginPath = $(this).attr('data-wpacu-plugin-path');

                        if ($(this).prop('checked')) {
                            $(this).parent('label').addClass('wpacu_plugin_unload_rule_input_checked');

                            // Show load exception area
                            $.fn.wpAssetCleanUpPro().showPluginLoadExceptionArea(wpacuPluginPath);

                            // Uncheck Site-Wide Rule
                            $('.wpacu_plugin_unload_site_wide[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .prop('checked', false)
                                .parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');
                        } else {
                            $(this).parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');

                            // Hide load exception area (if no other unload rules are set)
                            $.fn.wpAssetCleanUpPro().hidePluginLoadExceptionArea(wpacuPluginPath);
                        }
                    });

                    // Plugin: Unload it for URLs with request URI matching a RegEx
                    $('.wpacu_plugin_unload_regex_option').on('click', function () {
                        let wpacuPluginPath = $(this).attr('data-wpacu-plugin-path');

                        if ($(this).prop('checked')) {
                            $(this).parent('label').addClass('wpacu_plugin_unload_rule_input_checked');
                            // Show unload via RegEx Input
                            $('.wpacu_plugin_unload_regex_input_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]').removeClass('wpacu_hide');

                            // Show load exception area
                            $.fn.wpAssetCleanUpPro().showPluginLoadExceptionArea(wpacuPluginPath);

                            // Uncheck Site-Wide Rule
                            $('.wpacu_plugin_unload_site_wide[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .prop('checked', false)
                                .parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');
                        } else {
                            // Hide unload via RegEx Input
                            $('.wpacu_plugin_unload_regex_input_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]').addClass('wpacu_hide');

                            $(this).parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');

                            // Hide load exception area (if no other unload rules are set)
                            $.fn.wpAssetCleanUpPro().hidePluginLoadExceptionArea(wpacuPluginPath);
                        }
                    });

                    // Plugin: Unload on selected singular posts/pages/custom post type entries
                    $('.wpacu_plugin_unload_via_post').on('click change', function () {
                        let wpacuPluginPath = $(this).attr('data-wpacu-plugin-path');
                        let $wrap = $('.wpacu_plugin_unload_via_post_select_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]');

                        if ($(this).prop('checked')) {
                            $(this).parent('label').addClass('wpacu_plugin_unload_rule_input_checked');
                            $wrap.removeClass('wpacu_hide');
                            wpacuInitPluginRuleDropdown($wrap.find('select'));
                            $.fn.wpAssetCleanUpPro().showPluginLoadExceptionArea(wpacuPluginPath);
                            $('.wpacu_plugin_unload_site_wide[data-wpacu-plugin-path="' + wpacuPluginPath + '"]').prop('checked', false).parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');
                        } else {
                            $wrap.addClass('wpacu_hide');
                            $(this).parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');
                            $.fn.wpAssetCleanUpPro().hidePluginLoadExceptionArea(wpacuPluginPath);
                        }
                    });

                    // Plugin: Unload in all pages that belong to the following post types
                    $('.wpacu_plugin_unload_via_post_type').on('click change', function () {
                        let wpacuPluginPath  = $(this).attr('data-wpacu-plugin-path');
                        let $ddPostTypesWrap = $('.wpacu_plugin_unload_via_post_type_select_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]');

                        if ($(this).prop('checked')) {
                            $(this).parent('label').addClass('wpacu_plugin_unload_rule_input_checked');

                            // Show unload via post types drop-down
                            $ddPostTypesWrap.removeClass('wpacu_hide');

                            let $ddPostTypesSelect = $ddPostTypesWrap.find('select');

                            if ($ddPostTypesSelect.hasClass('wpacu_chosen_can_be_later_enabled')) {
                                $ddPostTypesSelect.chosen({'width': '100%'});
                            }

                            // Show load exception area
                            $.fn.wpAssetCleanUpPro().showPluginLoadExceptionArea(wpacuPluginPath);

                            // Uncheck Site-Wide Rule
                            $('.wpacu_plugin_unload_site_wide[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .prop('checked', false)
                                .parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');
                        } else {
                            // Hide unload via post type
                            $ddPostTypesWrap.addClass('wpacu_hide');

                            $(this).parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');

                            // Hide load exception area (if no other unload rules are set)
                            $.fn.wpAssetCleanUpPro().hidePluginLoadExceptionArea(wpacuPluginPath);
                        }
                    });

                    // Plugin: Unload via a taxonomy term assigned to the current singular entry
                    $('.wpacu_plugin_unload_via_post_tax_term').on('click change', function () {
                        let wpacuPluginPath = $(this).attr('data-wpacu-plugin-path');
                        let $ddTermsWrap = $('.wpacu_plugin_unload_via_post_tax_term_select_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]');

                        if ($(this).prop('checked')) {
                            $(this).parent('label').addClass('wpacu_plugin_unload_rule_input_checked');
                            $ddTermsWrap.removeClass('wpacu_hide');

                            let $ddTermsSelect = $ddTermsWrap.find('select');
                            wpacuInitPluginRuleDropdown($ddTermsSelect);

                            $.fn.wpAssetCleanUpPro().showPluginLoadExceptionArea(wpacuPluginPath);

                            $('.wpacu_plugin_unload_site_wide[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .prop('checked', false)
                                .parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');
                        } else {
                            $ddTermsWrap.addClass('wpacu_hide');
                            $(this).parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');
                            $.fn.wpAssetCleanUpPro().hidePluginLoadExceptionArea(wpacuPluginPath);
                        }
                    });

                    // Plugin: Unload on selected taxonomy term archive pages
                    $('.wpacu_plugin_unload_via_tax_term').on('click change', function () {
                        let wpacuPluginPath = $(this).attr('data-wpacu-plugin-path');
                        let $ddTermsWrap = $('.wpacu_plugin_unload_via_tax_term_select_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]');

                        if ($(this).prop('checked')) {
                            $(this).parent('label').addClass('wpacu_plugin_unload_rule_input_checked');
                            $ddTermsWrap.removeClass('wpacu_hide');
                            wpacuInitPluginRuleDropdown($ddTermsWrap.find('select'));
                            $.fn.wpAssetCleanUpPro().showPluginLoadExceptionArea(wpacuPluginPath);

                            $('.wpacu_plugin_unload_site_wide[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .prop('checked', false)
                                .parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');
                        } else {
                            $ddTermsWrap.addClass('wpacu_hide');
                            $(this).parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');
                            $.fn.wpAssetCleanUpPro().hidePluginLoadExceptionArea(wpacuPluginPath);
                        }
                    });

                    // Plugin: Unload in all pages that belong to the following page types
                    $('.wpacu_plugin_unload_via_tax').on('click change', function () {
                        let wpacuPluginPath = $(this).attr('data-wpacu-plugin-path');
                        let $ddTaxWrap      = $('.wpacu_plugin_unload_via_tax_select_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]');
                        //console.log($ddTaxWrap);

                        if ($(this).prop('checked')) {
                            $(this).parent('label').addClass('wpacu_plugin_unload_rule_input_checked');

                            // Show unload via post types drop-down
                            $ddTaxWrap.removeClass('wpacu_hide');

                            let $ddTaxSelect = $ddTaxWrap.find('select');

                            if ($ddTaxSelect.hasClass('wpacu_chosen_can_be_later_enabled')) {
                                $ddTaxSelect.chosen({'width': '100%'});
                            }

                            // Show load exception area
                            $.fn.wpAssetCleanUpPro().showPluginLoadExceptionArea(wpacuPluginPath);

                            // Uncheck Site-Wide Rule
                            $('.wpacu_plugin_unload_site_wide[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .prop('checked', false)
                                .parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');
                        } else {
                            // Hide unload via tax input
                            $ddTaxWrap.addClass('wpacu_hide');

                            $(this).parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');

                            // Hide load exception area (if no other unload rules are set)
                            $.fn.wpAssetCleanUpPro().hidePluginLoadExceptionArea(wpacuPluginPath);
                        }
                    });

                    // Plugin: Unload in all pages that belong to the following archive types
                    $('.wpacu_plugin_unload_via_archive').on('click change', function () {
                        let wpacuPluginPath = $(this).attr('data-wpacu-plugin-path');
                        let $ddArchiveWrap  = $('.wpacu_plugin_unload_via_archive_select_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]');

                        if ($(this).prop('checked')) {
                            $(this).parent('label').addClass('wpacu_plugin_unload_rule_input_checked');

                            // Show unload via archive types
                            $ddArchiveWrap.removeClass('wpacu_hide');

                            let $ddArchiveSelect = $ddArchiveWrap.find('select');

                            if ($ddArchiveSelect.hasClass('wpacu_chosen_can_be_later_enabled')) {
                                $ddArchiveSelect.chosen({'width': '100%'});
                            }

                            // Show load exception area
                            $.fn.wpAssetCleanUpPro().showPluginLoadExceptionArea(wpacuPluginPath);

                            // Uncheck Site-Wide Rule
                            $('.wpacu_plugin_unload_site_wide[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .prop('checked', false)
                                .parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');
                        } else {
                            // Hide unload via archive input
                            $ddArchiveWrap.addClass('wpacu_hide');

                            $(this).parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');

                            // Hide load exception area (if no other unload rules are set)
                            $.fn.wpAssetCleanUpPro().hidePluginLoadExceptionArea(wpacuPluginPath);
                        }

                        wpacuRefreshSpecificAuthorArchiveRuleState(wpacuPluginPath, 'unload');
                    });

                    // Plugin: Unload on selected individual author archive pages
                    $('.wpacu_plugin_unload_via_author_archive').on('click change', function () {
                        let wpacuPluginPath = $(this).attr('data-wpacu-plugin-path');
                        let $authorArchivesWrap = $('.wpacu_plugin_unload_via_author_archive_select_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]');

                        if ($(this).prop('checked')) {
                            $(this).parent('label').addClass('wpacu_plugin_unload_rule_input_checked');
                            $authorArchivesWrap.removeClass('wpacu_hide');
                            wpacuInitPluginRuleDropdown($authorArchivesWrap.find('select'));

                            // Show load exception area
                            $.fn.wpAssetCleanUpPro().showPluginLoadExceptionArea(wpacuPluginPath);

                            // Uncheck Site-Wide Rule
                            $('.wpacu_plugin_unload_site_wide[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .prop('checked', false)
                                .parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');
                        } else {
                            $authorArchivesWrap.addClass('wpacu_hide');
                            $(this).parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');

                            // Hide load exception area (if no other unload rules are set)
                            $.fn.wpAssetCleanUpPro().hidePluginLoadExceptionArea(wpacuPluginPath);
                        }
                    });

                    // Plugin: Unload it if the user is logged in
                    $('.wpacu_plugin_unload_logged_in').on('click', function () {
                        let wpacuPluginPath = $(this).attr('data-wpacu-plugin-path');

                        if ($(this).prop('checked')) {
                            // Show load exception area
                            $.fn.wpAssetCleanUpPro().showPluginLoadExceptionArea(wpacuPluginPath);

                            // Uncheck Site-Wide Rule
                            $('.wpacu_plugin_unload_site_wide[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .prop('checked', false)
                                .parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');
                        } else {
                            $(this).parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');

                            // Hide load exception area (if no other unload rules are set)
                            $.fn.wpAssetCleanUpPro().hidePluginLoadExceptionArea(wpacuPluginPath);
                        }
                    });

                    // Plugin: Unload if the user is logged-in and has the specified role(s)
                    $('.wpacu_plugin_unload_logged_in_via_role').on('click change', function () {
                        let wpacuPluginPath = $(this).attr('data-wpacu-plugin-path');
                        let $ddRolesWrap    = $('.wpacu_plugin_unload_logged_in_via_role_select_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]');

                        if ($(this).prop('checked')) {
                            $(this).parent('label').addClass('wpacu_plugin_unload_rule_input_checked');

                            // Show unload via roles list
                            $ddRolesWrap.removeClass('wpacu_hide');

                            let $ddRolesSelect = $ddRolesWrap.find('select');

                            if ($ddRolesSelect.hasClass('wpacu_chosen_can_be_later_enabled')) {
                                $ddRolesSelect.chosen({'width': '100%'});
                            }

                            // Show load exception area
                            $.fn.wpAssetCleanUpPro().showPluginLoadExceptionArea(wpacuPluginPath);

                            // Uncheck Site-Wide Rule
                            $('.wpacu_plugin_unload_site_wide[data-wpacu-plugin-path="' + wpacuPluginPath + '"]')
                                .prop('checked', false)
                                .parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');
                        } else {
                            // Hide unload logged-in via role drop-down area
                            $ddRolesWrap.addClass('wpacu_hide');

                            $(this).parent('label').removeClass('wpacu_plugin_unload_rule_input_checked');

                            // Hide load exception area (if no other unload rules are set)
                            $.fn.wpAssetCleanUpPro().hidePluginLoadExceptionArea(wpacuPluginPath);
                        }
                    });

                    // Plugin: Make exception to load via RegEx (clicked)
                    $('.wpacu_plugin_load_exception_regex_option').on('click', function () {
                        let wpacuPluginPath = $(this).attr('data-wpacu-plugin-path');

                        if ($(this).prop('checked')) {
                            $('.wpacu_load_regex_input_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]').removeClass('wpacu_hide');
                        } else {
                            $('.wpacu_load_regex_input_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]').addClass('wpacu_hide');
                        }
                    });

                    // Plugin: Make exception to load it via post type
                    $('.wpacu_plugin_load_via_post_type').on('click change', function () {
                        let wpacuPluginPath  = $(this).attr('data-wpacu-plugin-path');
                        let $ddPostTypesWrap = $('.wpacu_plugin_load_via_post_type_select_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]');

                        if ($(this).prop('checked')) {
                            // Show unload via post types drop-down
                            $ddPostTypesWrap.removeClass('wpacu_hide');

                            let $ddPostTypesSelect = $ddPostTypesWrap.find('select');

                            if ($ddPostTypesSelect.hasClass('wpacu_chosen_can_be_later_enabled')) {
                                $ddPostTypesSelect.chosen({'width': '100%'});
                            }
                        } else {
                            $ddPostTypesWrap.addClass('wpacu_hide');
                        }
                    });

                    // Plugin: Make exception to load it on selected singular posts/pages/custom post type entries
                    $('.wpacu_plugin_load_via_post').on('click change', function () {
                        let wpacuPluginPath = $(this).attr('data-wpacu-plugin-path');
                        let $wrap = $('.wpacu_plugin_load_via_post_select_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]');

                        if ($(this).prop('checked')) {
                            $(this).parent('label').addClass('wpacu_plugin_load_rule_input_checked');
                            $wrap.removeClass('wpacu_hide');
                            wpacuInitPluginRuleDropdown($wrap.find('select'));
                        } else {
                            $wrap.addClass('wpacu_hide');
                            $(this).parent('label').removeClass('wpacu_plugin_load_rule_input_checked');
                        }
                    });

                    // Plugin: Make exception to load it via taxonomy
                    $('.wpacu_plugin_load_via_tax').on('click change', function () {
                        let wpacuPluginPath = $(this).attr('data-wpacu-plugin-path');
                        let $ddTaxWrap      = $('.wpacu_plugin_load_via_tax_select_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]');

                        if ($(this).prop('checked')) {
                            // Show unload via post types drop-down
                            $ddTaxWrap.removeClass('wpacu_hide');

                            let $ddTaxSelect = $ddTaxWrap.find('select');

                            if ($ddTaxSelect.hasClass('wpacu_chosen_can_be_later_enabled')) {
                                $ddTaxSelect.chosen({'width': '100%'});
                            }
                        } else {
                            $ddTaxWrap.addClass('wpacu_hide');
                        }
                    });

                    // Plugin: Load on selected taxonomy term archive pages
                    $('.wpacu_plugin_load_via_tax_term').on('click change', function () {
                        let wpacuPluginPath = $(this).attr('data-wpacu-plugin-path');
                        let $ddTermsWrap = $('.wpacu_plugin_load_via_tax_term_select_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]');

                        if ($(this).prop('checked')) {
                            $(this).parent('label').addClass('wpacu_plugin_load_rule_input_checked');
                            $ddTermsWrap.removeClass('wpacu_hide');
                            wpacuInitPluginRuleDropdown($ddTermsWrap.find('select'));
                        } else {
                            $ddTermsWrap.addClass('wpacu_hide');
                            $(this).parent('label').removeClass('wpacu_plugin_load_rule_input_checked');
                        }
                    });

                    // Plugin: Load via a taxonomy term assigned to the current singular entry
                    $('.wpacu_plugin_load_via_post_tax_term').on('click change', function () {
                        let wpacuPluginPath = $(this).attr('data-wpacu-plugin-path');
                        let $ddTermsWrap = $('.wpacu_plugin_load_via_post_tax_term_select_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]');

                        if ($(this).prop('checked')) {
                            $(this).parent('label').addClass('wpacu_plugin_load_rule_input_checked');
                            $ddTermsWrap.removeClass('wpacu_hide');

                            let $ddTermsSelect = $ddTermsWrap.find('select');
                            wpacuInitPluginRuleDropdown($ddTermsSelect);
                        } else {
                            $ddTermsWrap.addClass('wpacu_hide');
                            $(this).parent('label').removeClass('wpacu_plugin_load_rule_input_checked');
                        }
                    });

                    // Plugin: Make exception to load it via archive page type
                    $('.wpacu_plugin_load_via_archive').on('click change', function () {
                        let wpacuPluginPath = $(this).attr('data-wpacu-plugin-path');
                        let $ddArchiveWrap  = $('.wpacu_plugin_load_via_archive_select_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]');

                        if ($(this).prop('checked')) {
                            // Show unload via post types drop-down
                            $ddArchiveWrap.removeClass('wpacu_hide');

                            let $ddArchiveSelect = $ddArchiveWrap.find('select');

                            if ($ddArchiveSelect.hasClass('wpacu_chosen_can_be_later_enabled')) {
                                $ddArchiveSelect.chosen({'width': '100%'});
                            }
                        } else {
                            $ddArchiveWrap.addClass('wpacu_hide');
                        }

                        wpacuRefreshSpecificAuthorArchiveRuleState(wpacuPluginPath, 'load');
                    });

                    // Plugin: Make an exception to load on selected individual author archive pages
                    $('.wpacu_plugin_load_via_author_archive').on('click change', function () {
                        let wpacuPluginPath = $(this).attr('data-wpacu-plugin-path');
                        let $authorArchivesWrap = $('.wpacu_plugin_load_via_author_archive_select_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]');

                        if ($(this).prop('checked')) {
                            $(this).parent('label').addClass('wpacu_plugin_load_rule_input_checked');
                            $authorArchivesWrap.removeClass('wpacu_hide');
                            wpacuInitPluginRuleDropdown($authorArchivesWrap.find('select'));
                        } else {
                            $authorArchivesWrap.addClass('wpacu_hide');
                            $(this).parent('label').removeClass('wpacu_plugin_load_rule_input_checked');
                        }
                    });

                    // Plugin: Make exception to load it via the user role
                    $('.wpacu_plugin_load_logged_in_via_role').on('click change', function () {
                        let wpacuPluginPath = $(this).attr('data-wpacu-plugin-path');

                        // WRAP OF "SELECT" element
                        let $ddRolesWrap = $('.wpacu_plugin_load_logged_in_via_role_select_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]');

                        if ($(this).prop('checked')) {
                            // Show unload logged-in via role drop-down
                            $ddRolesWrap.removeClass('wpacu_hide');

                            // "SELECT" element
                            let $ddRoles = $ddRolesWrap.find('select');

                            if ($ddRoles.hasClass('wpacu_chosen_can_be_later_enabled')) {
                                $ddRoles.chosen({'width': '100%'});
                            }
                        } else {
                            $ddRolesWrap.addClass('wpacu_hide');
                        }
                    });

                    // This is related to alerts
                    $(document).on('wpacu_plugin_row_show_hide_load_exceptions_area', function(e, wpacuPluginPath) {
                        $.fn.wpAssetCleanUpPro().hidePluginLoadExceptionArea(wpacuPluginPath);
                    });

                    const wpacuRefreshDashPluginGroupActions = function($group) {
                        if ( ! $group || $group.length === 0) {
                            return;
                        }

                        const $details = $group.find('.wpacu_plugin_details[data-wpacu-status-area]');
                        const total = $details.length;
                        const expandedCount = $details.filter('[data-wpacu-status-area="expanded"]').length;
                        const contractedCount = $details.filter('[data-wpacu-status-area="contracted"]').length;

                        $group.find('.wpacu_plugins_expand_all').prop('disabled', total === 0 || expandedCount === total);
                        $group.find('.wpacu_plugins_contract_all').prop('disabled', total === 0 || contractedCount === total);

                        $group.find('.wpacu-pm-dash-group-action').each(function() {
                            const $action = $(this);
                            const isDisabled = $action.find('.wpacu_plugins_contract_expand_all').prop('disabled');

                            $action.toggleClass('wpacu-pm-dash-group-action--disabled', isDisabled);

                            if (isDisabled) {
                                $action.attr('data-wpacu-tooltip', $action.attr('data-wpacu-disabled-title') || '');
                            } else {
                                $action.removeAttr('data-wpacu-tooltip');
                            }
                        });
                    };

                    const wpacuRefreshAllDashPluginGroupActions = function() {
                        $('#wpacu-plugins-load-manager-wrap.wpacu-pm-layout--dash .wpacu-pm-plugin-group').each(function() {
                            wpacuRefreshDashPluginGroupActions($(this));
                        });
                    };

                    wpacuRefreshAllDashPluginGroupActions();

                    $(document).on('wpacu_dash_plugin_group_expansion_state_changed', wpacuRefreshAllDashPluginGroupActions);

                    /* [START] Contract/Expand All Plugins From An Area (e.g. with active unload rules) */
                    $('.wpacu_plugins_groups_change_state_area').on('click', '.wpacu_plugins_contract_expand_all', function() {
                        let $currentClickedElement = $(this);

                        $currentClickedElement.prop('disabled', true);
                        $currentClickedElement.find('.wpacu_ajax_loader').removeClass('wpacu_hide'); // show the loading spinner after click

                        let targetedArea = $(this).attr('data-wpacu-for-area');
                        let managePluginsInArea = (($('#wpacu-plugins-load-manager-wrap').attr('data-wpacu-sub-page-area') === 'manage_plugins_front') ? 'front' : 'dash');

                        // Front-end layouts expose the intended action explicitly.
                        // Keep the legacy class fallback for the Dashboard manager and
                        // older templates, but do not infer the action from the icon.
                        let requestedPluginAreaState = String($(this).attr('data-wpacu-target-state') || '');
                        let newPluginAreaState = (requestedPluginAreaState === 'expanded' || requestedPluginAreaState === 'contracted')
                            ? requestedPluginAreaState
                            : ($(this).hasClass('wpacu_plugins_contract_all') ? 'contracted' : 'expanded');

                        let wpacuAllAreaPlugins = [],
                            wpacuPreviousPluginRowStates = [];

                        let $areaWrap = $('table[data-wpacu-area="' + targetedArea + '"]');

                        $areaWrap.find('.wpacu_plugin_details').each(function(index, value) {
                            let $pluginDetails = $(this);

                            $pluginDetails.find('.wpacu_plugin_expand_contract_area').find('button').prop('disabled', true);
                            $pluginDetails.find('.wpacu_ajax_loader').removeClass('wpacu_hide'); // Show the loading spinner for each plugin from the area

                            wpacuAllAreaPlugins[index] = $pluginDetails.attr('data-wpacu-plugin-path');
                            wpacuPreviousPluginRowStates.push({
                                element: this,
                                state: $pluginDetails.attr('data-wpacu-status-area')
                            });
                        }).attr('data-wpacu-status-area', newPluginAreaState);

                        wpacuRefreshDashPluginGroupActions($currentClickedElement.closest('.wpacu-pm-layout--dash .wpacu-pm-plugin-group'));

                        if (newPluginAreaState === 'expanded') {
                            let $maybeChosenSelects = $areaWrap.find('.wpacu_plugin_details').find('.wpacu_chosen_select');

                            if ($maybeChosenSelects.length > 0) {
                                $maybeChosenSelects.chosen('destroy').chosen({'width': 'auto'});
                            }

                            $areaWrap
                                .find('.wpacu_select2_ajax_taxonomy_terms, .wpacu_select2_ajax_singular_posts, .wpacu_select2_ajax_author_archives, .wpacu_chosen_compact_selections')
                                .each(function () {
                                    wpacuInitPluginRuleDropdown($(this));
                                });

                            $.fn.wpAssetCleanUp().wpacuTriggerAdjustTextAreaHeightAllTextareas();
                        }

                        $.fn.wpAssetCleanUpPro().wpacuAjaxUpdateAllAreaPluginsRowState(
                            newPluginAreaState,
                            wpacuAllAreaPlugins,
                            managePluginsInArea,
                            $areaWrap,
                            $currentClickedElement,
                            wpacuPreviousPluginRowStates
                        );
                    });
                    /* [END] Contract/Expand All Plugins From An Area (e.g. with active unload rules) */

                    /* [START] Contract/Expand SPECIFIC Plugin From An Area (e.g. with active unload rules) */
                    $('.wpacu_plugin_expand_contract_area').on('click', 'button', function() {
                        let $currentClickedElement = $(this);

                        $currentClickedElement.prop('disabled', true);
                        $currentClickedElement.find('.wpacu_ajax_loader').removeClass('wpacu_hide'); // show the loading spinner after click

                        let $pluginMainArea = $currentClickedElement.parent().parent().parent(),
                            wpacuPluginPath = $pluginMainArea.find('.wpacu_plugin_unload_rules_options_wrap').attr('data-wpacu-plugin-path'),
                            wpacuPluginArea = (($('#wpacu-plugins-load-manager-wrap').attr('data-wpacu-sub-page-area') === 'manage_plugins_front') ? 'front' : 'dash'),
                            wpacuNewPluginRowState; // to be detected below

                        if ($pluginMainArea.attr('data-wpacu-status-area') === 'expanded') {
                            $pluginMainArea.attr('data-wpacu-status-area', 'contracted');
                            wpacuNewPluginRowState = 'contracted';
                        } else if ($pluginMainArea.attr('data-wpacu-status-area') === 'contracted') {
                            $pluginMainArea.attr('data-wpacu-status-area', 'expanded');
                            wpacuNewPluginRowState = 'expanded';
                        }

                        wpacuRefreshDashPluginGroupActions($pluginMainArea.closest('.wpacu-pm-layout--dash .wpacu-pm-plugin-group'));

                        if (wpacuNewPluginRowState === 'expanded') {
                            let $maybeChosenSelect = $pluginMainArea.find('.wpacu_chosen_select');

                            if ($maybeChosenSelect.length > 0) {
                                $maybeChosenSelect.chosen('destroy').chosen({'width': '100%'});
                            }

                            $pluginMainArea.find('.wpacu_chosen_compact_selections').each(function () {
                                wpacuInitPluginRuleDropdown($(this));
                            });

                            $.fn.wpAssetCleanUp().wpacuTriggerAdjustTextAreaHeightAllTextareas();
                        }

                        // AJAX Call here to remember the state for this plugin
                        $.fn.wpAssetCleanUpPro().wpacuAjaxUpdateKeepThePluginRowState(wpacuNewPluginRowState, wpacuPluginPath, wpacuPluginArea, $currentClickedElement);
                    });
                    /* [END] Contract/Expand SPECIFIC Plugin From An Area (e.g. with active unload rules) */

                    // Modal selector helpers for singular pages, taxonomy terms and author archives.
                    const wpacuGetModalSelectionData = function ($select) {
                        const selectionData = [];

                        $select.find('option:selected').each(function () {
                            const $option = $(this);
                            selectionData.push({
                                id: String($option.val()),
                                text: $option.text(),
                                selectionText: $option.attr('data-wpacu-selection-text') || $option.text().replace(/\s+—\s+ID:\s*\d+$/, ''),
                                taxonomy: $option.attr('data-wpacu-taxonomy') || ''
                            });
                        });

                        return selectionData;
                    };

                    const wpacuRestoreModalSelection = function ($select, initialSelection) {
                        if ($select.hasClass('wpacu_select2_ajax_taxonomy_terms') || $select.hasClass('wpacu_select2_ajax_singular_posts') || $select.hasClass('wpacu_select2_ajax_author_archives')) {
                            $select.find('option').remove();

                            initialSelection.forEach(function (item) {
                                const option = new Option(item.text, item.id, true, true);
                                $(option).attr('data-wpacu-selection-text', item.selectionText)
                                    .attr('data-wpacu-taxonomy', item.taxonomy || '');
                                $select.append(option);
                            });
                        } else {
                            const initialIds = initialSelection.map(function (item) {
                                return String(item.id);
                            });

                            $select.find('option').each(function () {
                                $(this).prop('selected', initialIds.indexOf(String($(this).val())) !== -1);
                            });
                        }

                        $select.trigger('change');

                        if ($select.hasClass('wpacu_chosen_taxonomy_terms')) {
                            $select.trigger('chosen:updated');
                        }
                    };

                    const wpacuRefreshSingularSummary = function ($wrap) {
                        const $select = $wrap.find('select.wpacu_select2_ajax_singular_posts');
                        const $summary = $wrap.find('[data-wpacu-singular-summary]');
                        const selectedData = wpacuGetModalSelectionData($select);
                        const $list = $summary.find('.wpacu-singular-posts-summary-list').empty();

                        selectedData.slice(0, 3).forEach(function (item) {
                            $('<li />').attr('title', item.text).text(item.selectionText).appendTo($list);
                        });

                        const moreCount = Math.max(0, selectedData.length - 3);
                        $summary.find('[data-wpacu-more-count]').text(moreCount);
                        $summary.find('.wpacu-singular-posts-more').toggleClass('wpacu_hide', moreCount < 1);
                        $summary.find('.wpacu-singular-posts-edit').text(selectedData.length > 0 ? 'Edit selected pages' : 'Select singular pages');
                    };

                    $(document).on('select2:select', '.wpacu_select2_ajax_singular_posts, .wpacu_select2_ajax_taxonomy_terms, .wpacu_select2_ajax_author_archives', function (event) {
                        const data = event.params && event.params.data ? event.params.data : null;
                        if (data && data.id) {
                            $(this).find('option[value="' + String(data.id).replace(/"/g, '\\"') + '"]')
                                .attr('data-wpacu-selection-text', data.selection_text || data.text)
                                .attr('data-wpacu-taxonomy', data.taxonomy || '');
                        }
                    });

                    $(document).on('click', '[data-wpacu-open-singular-modal]', function () {
                        const modalSelector = $(this).attr('data-wpacu-open-singular-modal');
                        const $modal = $(modalSelector);
                        const $select = $modal.find('select.wpacu_select2_ajax_singular_posts');

                        $modal.data('wpacu-initial-selection', wpacuGetModalSelectionData($select));
                        $modal.removeClass('wpacu_hide').attr('aria-hidden', 'false');
                        $('body').addClass('wpacu-singular-modal-open');
                        wpacuInitPluginRuleDropdown($select);

                        setTimeout(function () {
                            if ($select.hasClass('select2-hidden-accessible')) {
                                $select.select2('open');
                            }
                        }, 50);
                    });

                    $(document).on('click', '[data-wpacu-apply-singular-modal]', function () {
                        const $modal = $(this).closest('.wpacu-singular-posts-modal');
                        const $wrap = $modal.closest('.wpacu_plugin_unload_via_post_select_wrap, .wpacu_plugin_load_via_post_select_wrap');
                        const $select = $modal.find('select.wpacu_select2_ajax_singular_posts');
                        const initialSelection = $modal.data('wpacu-initial-selection') || [];
                        const currentSelection = wpacuGetModalSelectionData($select);
                        const initialIds = initialSelection.map(function (item) { return String(item.id); }).sort();
                        const currentIds = currentSelection.map(function (item) { return String(item.id); }).sort();
                        const selectionChanged = initialIds.length !== currentIds.length
                            || initialIds.some(function (id, index) { return id !== currentIds[index]; });

                        wpacuRefreshSingularSummary($wrap);

                        if (selectionChanged) {
                            $wrap.find('[data-wpacu-singular-unsaved]').removeClass('wpacu_hide');
                        }

                        $modal.addClass('wpacu_hide').attr('aria-hidden', 'true');
                        $('body').removeClass('wpacu-singular-modal-open');
                    });

                    $(document).on('click', '[data-wpacu-cancel-singular-modal]', function () {
                        const $modal = $(this).closest('.wpacu-singular-posts-modal');
                        const $select = $modal.find('select.wpacu_select2_ajax_singular_posts');
                        const initialSelection = $modal.data('wpacu-initial-selection') || [];

                        wpacuRestoreModalSelection($select, initialSelection);

                        $modal.addClass('wpacu_hide').attr('aria-hidden', 'true');
                        $('body').removeClass('wpacu-singular-modal-open');
                    });

                    const wpacuRefreshTaxonomySummary = function ($wrap) {
                        const $select = $wrap.find('select.wpacu_taxonomy_terms_modal_select');
                        const $summary = $wrap.find('[data-wpacu-taxonomy-summary]');
                        const selectedData = wpacuGetModalSelectionData($select);
                        const $list = $summary.find('.wpacu-taxonomy-terms-summary-list').empty();

                        selectedData.slice(0, 3).forEach(function (item) {
                            $('<li />').attr('title', item.text).attr('data-wpacu-taxonomy', item.taxonomy).text(item.selectionText).appendTo($list);
                        });

                        const moreCount = Math.max(0, selectedData.length - 3);
                        $summary.find('[data-wpacu-taxonomy-more-count]').text(moreCount);
                        $summary.find('.wpacu-taxonomy-terms-more').toggleClass('wpacu_hide', moreCount < 1);
                        $summary.find('.wpacu-taxonomy-terms-edit').text(selectedData.length > 0 ? 'Edit selected terms' : 'Choose taxonomy terms');
                        if (window.wpacuTaxonomyCoverage) {
                            window.wpacuTaxonomyCoverage.refresh($wrap);
                        }
                    };

                    $(document).on('click', '[data-wpacu-open-taxonomy-modal]', function () {
                        const modalSelector = $(this).attr('data-wpacu-open-taxonomy-modal');
                        const $modal = $(modalSelector);
                        const $select = $modal.find('select.wpacu_taxonomy_terms_modal_select');

                        $modal.data('wpacu-initial-selection', wpacuGetModalSelectionData($select));
                        $modal.removeClass('wpacu_hide').attr('aria-hidden', 'false');
                        $('body').addClass('wpacu-singular-modal-open');
                        wpacuInitPluginRuleDropdown($select);

                        setTimeout(function () {
                            if ($select.hasClass('select2-hidden-accessible')) {
                                $select.select2('open');
                            } else if ($select.hasClass('wpacu_chosen_taxonomy_terms') && $select.data('chosen')) {
                                $select.trigger('chosen:open');
                            }
                        }, 50);
                    });

                    $(document).on('click', '[data-wpacu-apply-taxonomy-modal]', function () {
                        const $modal = $(this).closest('.wpacu-taxonomy-terms-modal');
                        const $wrap = $modal.closest(
                            '.wpacu_plugin_unload_via_post_tax_term_select_wrap, ' +
                            '.wpacu_plugin_load_via_post_tax_term_select_wrap, ' +
                            '.wpacu_plugin_unload_via_tax_term_select_wrap, ' +
                            '.wpacu_plugin_load_via_tax_term_select_wrap'
                        );
                        const $select = $modal.find('select.wpacu_taxonomy_terms_modal_select');
                        const initialSelection = $modal.data('wpacu-initial-selection') || [];
                        const currentSelection = wpacuGetModalSelectionData($select);
                        const initialIds = initialSelection.map(function (item) { return String(item.id); }).sort();
                        const currentIds = currentSelection.map(function (item) { return String(item.id); }).sort();
                        const selectionChanged = initialIds.length !== currentIds.length
                            || initialIds.some(function (id, index) { return id !== currentIds[index]; });

                        wpacuRefreshTaxonomySummary($wrap);

                        if (selectionChanged) {
                            $wrap.find('[data-wpacu-taxonomy-unsaved]').removeClass('wpacu_hide');
                        }

                        $modal.addClass('wpacu_hide').attr('aria-hidden', 'true');
                        $('body').removeClass('wpacu-singular-modal-open');
                    });

                    $(document).on('click', '[data-wpacu-cancel-taxonomy-modal]', function () {
                        const $modal = $(this).closest('.wpacu-taxonomy-terms-modal');
                        const $select = $modal.find('select.wpacu_taxonomy_terms_modal_select');
                        const initialSelection = $modal.data('wpacu-initial-selection') || [];

                        wpacuRestoreModalSelection($select, initialSelection);

                        $modal.addClass('wpacu_hide').attr('aria-hidden', 'true');
                        $('body').removeClass('wpacu-singular-modal-open');
                    });

                    const wpacuRefreshAuthorArchivesSummary = function ($wrap) {
                        const $select = $wrap.find('select.wpacu_author_archives_modal_select');
                        const $summary = $wrap.find('[data-wpacu-author-archives-summary]');
                        const selectedData = wpacuGetModalSelectionData($select);
                        const $list = $summary.find('.wpacu-author-archives-summary-list').empty();

                        selectedData.slice(0, 3).forEach(function (item) {
                            $('<li />').attr('title', item.text).text(item.selectionText).appendTo($list);
                        });

                        const moreCount = Math.max(0, selectedData.length - 3);
                        $summary.find('[data-wpacu-author-archives-more-count]').text(moreCount);
                        $summary.find('.wpacu-author-archives-more').toggleClass('wpacu_hide', moreCount < 1);
                        $summary.find('.wpacu-author-archives-edit').text(selectedData.length > 0 ? 'Edit selected authors' : 'Choose authors');
                    };

                    $(document).on('click', '[data-wpacu-open-author-archives-modal]', function () {
                        const modalSelector = $(this).attr('data-wpacu-open-author-archives-modal');
                        const $modal = $(modalSelector);
                        const $select = $modal.find('select.wpacu_author_archives_modal_select');

                        $modal.data('wpacu-initial-selection', wpacuGetModalSelectionData($select));
                        $modal.removeClass('wpacu_hide').attr('aria-hidden', 'false');
                        $('body').addClass('wpacu-singular-modal-open');
                        wpacuInitPluginRuleDropdown($select);

                        setTimeout(function () {
                            if ($select.hasClass('select2-hidden-accessible')) {
                                $select.select2('open');
                            }
                        }, 50);
                    });

                    $(document).on('click', '[data-wpacu-apply-author-archives-modal]', function () {
                        const $modal = $(this).closest('.wpacu-author-archives-modal');
                        const $wrap = $modal.closest(
                            '.wpacu_plugin_unload_via_author_archive_select_wrap, ' +
                            '.wpacu_plugin_load_via_author_archive_select_wrap'
                        );
                        const $select = $modal.find('select.wpacu_author_archives_modal_select');
                        const initialSelection = $modal.data('wpacu-initial-selection') || [];
                        const currentSelection = wpacuGetModalSelectionData($select);
                        const initialIds = initialSelection.map(function (item) { return String(item.id); }).sort();
                        const currentIds = currentSelection.map(function (item) { return String(item.id); }).sort();
                        const selectionChanged = initialIds.length !== currentIds.length
                            || initialIds.some(function (id, index) { return id !== currentIds[index]; });

                        wpacuRefreshAuthorArchivesSummary($wrap);

                        if (selectionChanged) {
                            $wrap.find('[data-wpacu-author-archives-unsaved]').removeClass('wpacu_hide');
                        }

                        $modal.addClass('wpacu_hide').attr('aria-hidden', 'true');
                        $('body').removeClass('wpacu-singular-modal-open');
                    });

                    $(document).on('click', '[data-wpacu-cancel-author-archives-modal]', function () {
                        const $modal = $(this).closest('.wpacu-author-archives-modal');
                        const $select = $modal.find('select.wpacu_author_archives_modal_select');
                        const initialSelection = $modal.data('wpacu-initial-selection') || [];

                        wpacuRestoreModalSelection($select, initialSelection);

                        $modal.addClass('wpacu_hide').attr('aria-hidden', 'true');
                        $('body').removeClass('wpacu-singular-modal-open');
                    });

                    $(document).on('keydown', function (event) {
                        if (event.key === 'Escape') {
                            const $openModal = $('.wpacu-singular-posts-modal:not(.wpacu_hide)').last();

                            if ($openModal.length > 0) {
                                if ($openModal.hasClass('wpacu-author-archives-modal')) {
                                    $openModal.find('[data-wpacu-cancel-author-archives-modal]').last().trigger('click');
                                } else if ($openModal.hasClass('wpacu-taxonomy-terms-modal')) {
                                    $openModal.find('[data-wpacu-cancel-taxonomy-modal]').last().trigger('click');
                                } else {
                                    $openModal.find('[data-wpacu-cancel-singular-modal]').last().trigger('click');
                                }
                            }
                        }
                    });

                    $('.wpacu_plugin_unload_via_post:checked, .wpacu_plugin_load_via_post:checked, .wpacu_plugin_unload_via_post_tax_term:checked, .wpacu_plugin_load_via_post_tax_term:checked, .wpacu_plugin_unload_via_tax_term:checked, .wpacu_plugin_load_via_tax_term:checked, .wpacu_plugin_unload_via_author_archive:checked, .wpacu_plugin_load_via_author_archive:checked').trigger('change');
                    wpacuRefreshAllSpecificAuthorArchiveRuleStates();
                },

                wpacuAjaxUpdateKeepThePluginRowState: function(newState, pluginPath, pluginArea, $currentClickedElement) {
                    let dataUpdateSetting = {
                            'action'                         : wpacu_object.plugin_prefix + '_update_plugin_row_state',
                            'wpacu_update_plugin_row_state' : 'yes',
                            'wpacu_plugin_row_state'        : newState, // "expanded" or "contracted"
                            'wpacu_plugin_path'             : pluginPath,
                            'wpacu_manage_plugins_in_area'  : pluginArea,
                            'wpacu_time_r'                  : new Date().getTime(), // avoid any caching
                            'wpacu_nonce'                   : wpacu_object.wpacu_update_plugin_row_state_nonce
                        },
                        $pluginMainArea = $currentClickedElement.closest('.wpacu_plugin_details'),
                        previousState = (newState === 'expanded') ? 'contracted' : 'expanded',
                        requestSucceeded = false;

                    $.ajax({
                        url: wpacu_object.ajax_url,
                        method: 'POST',
                        data: dataUpdateSetting,
                        dataType: 'json',
                        timeout: 15000
                    }).done(function (response) {
                        requestSucceeded = Boolean(response && response.success === true);
                    }).fail(function (jqXHR, textStatus) {
                        console.warn('Asset CleanUp: the plugin row state could not be saved (' + textStatus + ').');
                    }).always(function () {
                        if ( ! requestSucceeded) {
                            $pluginMainArea.attr('data-wpacu-status-area', previousState);
                        }

                        $currentClickedElement.prop('disabled', false)
                                              .find('.wpacu_ajax_loader').addClass('wpacu_hide');

                        $(document).trigger('wpacu_dash_plugin_group_expansion_state_changed');
                    });
                },

                // This triggers when all plugin rows from an area are expanded or contracted.
                wpacuAjaxUpdateAllAreaPluginsRowState: function(newState, plugins, managePluginsInArea, $areaWrap, $currentClickedElement, previousPluginRowStates) {
                    let dataUpdateSetting = {
                            'action'                              : wpacu_object.plugin_prefix + '_update_plugins_row_state_in_area',
                            'wpacu_area_update_plugins_row_state' : 'yes',
                            'wpacu_area_plugins_row_state'        : newState, // "expanded" or "contracted"
                            'wpacu_area_plugins'                  : plugins,
                            'wpacu_manage_plugins_in_area'        : managePluginsInArea,
                            'wpacu_time_r'                        : new Date().getTime(), // avoid any caching
                            'wpacu_nonce'                         : wpacu_object.wpacu_area_update_plugins_row_state_nonce
                        },
                        requestSucceeded = false;

                    $.ajax({
                        url: wpacu_object.ajax_url,
                        method: 'POST',
                        data: dataUpdateSetting,
                        dataType: 'json',
                        timeout: 15000
                    }).done(function (response) {
                        requestSucceeded = Boolean(response && response.success === true);
                    }).fail(function (jqXHR, textStatus) {
                        console.warn('Asset CleanUp: the plugin group state could not be saved (' + textStatus + ').');
                    }).always(function () {
                        if ( ! requestSucceeded) {
                            $.each(previousPluginRowStates || [], function (index, previousRowState) {
                                if (previousRowState && previousRowState.element) {
                                    $(previousRowState.element).attr('data-wpacu-status-area', previousRowState.state);
                                }
                            });
                        }

                        $currentClickedElement.prop('disabled', false)
                                              .find('.wpacu_ajax_loader').addClass('wpacu_hide');

                        $areaWrap.find('.wpacu_plugin_details').each(function() {
                            $(this).find('.wpacu_plugin_expand_contract_area button').prop('disabled', false);
                            $(this).find('.wpacu_ajax_loader').addClass('wpacu_hide');
                        });

                        $(document).trigger('wpacu_dash_plugin_group_expansion_state_changed');
                    });
                },

                showPluginLoadExceptionArea: function (wpacuPluginPath) {
                    $('.wpacu_plugin_load_exception_options_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]').removeClass('wpacu_hide')
                        .find('input[type="checkbox"]').prop('disabled', false);
                },
                hidePluginLoadExceptionArea: function (wpacuPluginPath) {
                    // Hide load exception area (if no other unload rules are set)
                    let $anyUnloadRuleChecked = $('.wpacu_plugin_unload_rules_options_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]').find('input:checked');

                    if ($anyUnloadRuleChecked.length < 1) {
                        $('.wpacu_plugin_load_exception_options_wrap[data-wpacu-plugin-path="' + wpacuPluginPath + '"]').addClass('wpacu_hide')
                            .find('input[type="checkbox"]').prop('disabled', true);
                    }
                },

                wpacuTriggerChosenForTaxDd: function() {
                    setTimeout(function() {
                        let wpacuManageViaTaxDdTarget = '.wpacu_chosen_select.wpacu_post_type_via_tax_dd';

                        if ($(wpacuManageViaTaxDdTarget).length > 0 && typeof $.fn.chosen !== 'undefined') {
                            $(wpacuManageViaTaxDdTarget).each(function () {
                                if ( ! $(this).data('chosen') && $(this).next('.chosen-container').length === 0 ) {
                                    // e.g. for drop-downs such as "Unload CSS on all WooCommerce "Product" pages when the taxonomy (e.g. Category, Tag) has a certain value"
                                    $(this).chosen({'width': '100%'});
                                }
                            });
                        }
                    }, 1000);
                },

                wpacuAjaxLoadAllSetTermsForPostType: function($termsDd, $parentLi) {
                    let fetchFor = 'unload'; // default

                    if ($termsDd.hasClass('wpacu_load_post_type_via_tax_dd')) {
                        fetchFor = 'load_exception';
                    }

                    let loadData = {
                        'action'            : wpacu_object.plugin_prefix + '_load_all_set_terms_for_post_type',
                        'wpacu_post_type'   : wpacu_object.current_post_type,
                        'wpacu_handle'      : $termsDd.attr('data-handle'),
                        'wpacu_asset_type'  : $termsDd.attr('data-handle-for'),
                        'wpacu_for'         : fetchFor,
                        'wpacu_time_r'      : new Date().getTime(), // avoid any caching
                        'wpacu_nonce'       : wpacu_object.wpacu_ajax_get_post_type_terms_nonce
                    };

                    $.post(wpacu_object.ajax_url, loadData, function (response) {
                        $termsDd.html(response);

                        setTimeout(function() {
                            if ($termsDd.hasClass('wpacu_chosen_can_be_later_enabled')) {
                                $termsDd.chosen({'width': '100%'});
                            }

                            $termsDd.parent().parent().next('div[data-wpacu-tax-terms-options-loader]').hide();

                            $termsDd.prop('disabled', false) // mark it as enabled
                                .focus() // focus on it
                                .removeClass('wpacu_disabled');

                            $parentLi.find('.wpacu_handle_manage_post_type_via_tax_input_wrap')
                                .removeClass('wpacu_hide'); // Show the input area

                            if ($termsDd.hasClass('wpacu_chosen_can_be_later_enabled')) {
                                // Focus on it to avoid an extra click
                                $termsDd.trigger('chosen:open');
                            }
                        }, 200);
                    });
                }
            }
        }
    })(jQuery);

    jQuery(document).ready(function($) {
        $.fn.wpAssetCleanUpBulkChangesAreaPro = function() {
            return {
                actions: function() {
                    $(document).on('change', '#wpacu_taxonomy_select', function() {
                        $('#wpacu_taxonomy_form').trigger('submit');
                    });

                    // "RegEx Unloads"
                    $(document).on('click', '.wpacu_remove_regex', function() {
                        let $wpacuRegExRuleRow = $(this).parents('.wpacu_regex_rule_row');

                        if ($(this).prop('checked')) {
                            $wpacuRegExRuleRow.addClass('wpacu_enabled');
                        } else {
                            $wpacuRegExRuleRow.removeClass('wpacu_enabled');
                        }
                    });

                    // "Updated CSS/JS positions"
                    $(document).on('click', '.wpacu_restore_position', function() {
                        let $wpacuRestorePositionRow = $(this).parents('.wpacu_restore_position_row');

                        if ($(this).prop('checked')) {
                            $wpacuRestorePositionRow.addClass('wpacu_selected');
                        } else {
                            $wpacuRestorePositionRow.removeClass('wpacu_selected');
                        }
                    });

                    // "Defer & Async used on all pages"
                    $(document).on('click', '.wpacu_remove_global_attr', function() {
                        let $wpacuRemoveGlobalAttrRow = $(this).parents('.wpacu_remove_global_attr_row');

                        if ($(this).prop('checked')) {
                            $wpacuRemoveGlobalAttrRow.addClass('wpacu_selected');
                        } else {
                            $wpacuRemoveGlobalAttrRow.removeClass('wpacu_selected');
                        }
                    });
                }
            }
        }
        $.fn.wpAssetCleanUpBulkChangesAreaPro().actions();

        $.fn.wpAssetCleanUpPro().initPluginLoadManager();

        /*
         * [START] License Area
         */
        $.fn.wpAssetCleanUpLicenseArea = function() {
            return {
                actions: function () {
                    $(document).on('click', '#wpacu-mark-license-valid-button', function() {
                        return confirm(wpacu_object.mark_license_valid_confirm_msg);
                    });

                    $(document).on('submit', '#wpacu-license-form', function() {
                        // Activate, Deactivate
                        $('#wpacu_license_activate_btn, #wpacu_license_deactivate_btn').prop('disabled', true);

                        $('.wpacu-license-spinner').show();
                    });
                }
            }
        }
        $.fn.wpAssetCleanUpLicenseArea().actions();
        /*
         * [END] License Area
         */
    });

                        });

/*
 * [START] Plugins Manager: native AJAX pickers and modal focus support
 */
if (typeof jQuery !== 'undefined') {
    (function ($) {
        'use strict';

        function wpacuReplaceMessageTokens(message, replacements) {
            message = String(message || '');

            $.each(replacements || {}, function (token, value) {
                message = message.split('{' + token + '}').join(String(value));
            });

            return message;
        }

        function wpacuInitNativePluginsManagerPicker(pickerElement) {
            var $picker = $(pickerElement);

            if ($picker.attr('data-wpacu-native-picker-initialized') === '1') {
                return;
            }

            var $search = $picker.find('.wpacu-native-ajax-picker__search-input').first();
            var $results = $picker.find('.wpacu-native-ajax-picker__results').first();
            var $addButton = $picker.find('[data-wpacu-native-picker-add]').first();
            var $loadMoreButton = $picker.find('[data-wpacu-native-picker-load-more]').first();
            var $selectedList = $picker.find('[data-wpacu-native-picker-selected-list]').first();
            var $selectedCount = $picker.find('[data-wpacu-native-picker-selected-count]').first();
            var $emptySelected = $picker.find('[data-wpacu-native-picker-empty]').first();
            var $status = $picker.find('[data-wpacu-native-picker-status]').first();
            var $unsaved = $picker.find('[data-wpacu-native-picker-unsaved]').first();
            var minimumInputLength = parseInt($picker.attr('data-wpacu-minimum-input-length'), 10) || 1;
            var ajaxAction = $picker.attr('data-wpacu-ajax-action') || '';
            var ajaxNonce = $picker.attr('data-wpacu-ajax-nonce') || '';
            var submittedInputName = $picker.attr('data-wpacu-input-name') || '';
            var removeButtonLabel = $picker.attr('data-wpacu-remove-button-label') || 'Remove';
            var removeAriaTemplate = $picker.attr('data-wpacu-remove-aria-template') || 'Remove {label}';
            var searchTimer = null;
            var activeRequest = null;
            var requestSequence = 0;
            var currentQuery = '';
            var currentPage = 1;
            var hasMoreResults = false;
            var $specificAuthorRule = $picker.closest('[data-wpacu-specific-author-archive-rule="true"]');
            var parentRuleObserver = null;

            if (
                $search.length < 1
                || $results.length < 1
                || $addButton.length < 1
                || $selectedList.length < 1
                || $status.length < 1
            ) {
                return;
            }

            $picker.attr('data-wpacu-native-picker-initialized', '1');

            function getMessage(key, replacements) {
                return wpacuReplaceMessageTokens(
                    $picker.attr('data-wpacu-message-' + key) || '',
                    replacements
                );
            }

            function setStatus(message) {
                $status.text(message || '');
            }

            function setBusy(isBusy) {
                $picker.attr('aria-busy', isBusy ? 'true' : 'false');
                $search.attr('aria-busy', isBusy ? 'true' : 'false');
                $results.attr('aria-busy', isBusy ? 'true' : 'false');
                $loadMoreButton.prop(
                    'disabled',
                    isBusy || ! hasMoreResults || currentQuery.length < minimumInputLength
                );
            }

            function getSelectedValuesMap() {
                var values = {};

                $selectedList.find('[data-wpacu-native-picker-selected-item]').each(function () {
                    values[String($(this).attr('data-wpacu-value'))] = true;
                });

                return values;
            }

            function updateSelectedState() {
                var totalSelected = $selectedList.find('[data-wpacu-native-picker-selected-item]').length;

                $selectedCount.text(totalSelected);
                $emptySelected.toggleClass('wpacu_hide', totalSelected > 0);
            }

            function markUnsaved() {
                $unsaved.removeClass('wpacu_hide');
            }

            function syncParentRuleKeyboardState() {
                if ($specificAuthorRule.length < 1) {
                    return;
                }

                var ruleIsRedundant = $specificAuthorRule.attr('aria-disabled') === 'true';
                var $interactiveControls = $picker.find(
                    'input:not([type="hidden"]), select, button, a[href]'
                );

                if (ruleIsRedundant) {
                    $interactiveControls.attr('tabindex', '-1');
                } else {
                    $interactiveControls.removeAttr('tabindex');
                }
            }

            function updateAddButtonState() {
                $addButton.prop('disabled', $results.find('option:selected:not(:disabled)').length < 1);
            }

            function setLoadMoreButtonVisibility(isVisible) {
                if ($loadMoreButton.length < 1) {
                    return;
                }

                if (isVisible) {
                    $loadMoreButton
                        .prop('hidden', false)
                        .removeAttr('aria-hidden')
                        .removeClass('wpacu_hide');
                } else {
                    $loadMoreButton
                        .prop('hidden', true)
                        .prop('disabled', true)
                        .attr('aria-hidden', 'true')
                        .addClass('wpacu_hide');
                }
            }

            function clearResults() {
                $results.empty().prop('disabled', true).prop('selectedIndex', -1);
                $addButton.prop('disabled', true);
                hasMoreResults = false;
                setLoadMoreButtonVisibility(false);
            }

            function cancelActiveRequest() {
                requestSequence++;

                if (activeRequest && typeof activeRequest.abort === 'function') {
                    activeRequest.abort();
                }

                activeRequest = null;
                setBusy(false);
            }

            function flattenResults(items, parentGroup, output) {
                output = output || [];

                $.each($.isArray(items) ? items : [], function (_index, item) {
                    if (! item) {
                        return;
                    }

                    if ($.isArray(item.children)) {
                        flattenResults(item.children, item.text || parentGroup || '', output);
                        return;
                    }

                    if (typeof item.id === 'undefined' || item.id === null) {
                        return;
                    }

                    output.push({
                        id: String(item.id),
                        optionLabel: String(item.text || item.id),
                        selectionLabel: String(item.selection_text || item.text || item.id),
                        groupLabel: String(parentGroup || ''),
                        taxonomy: String(item.taxonomy || '')
                    });
                });

                return output;
            }

            function getOrCreateOptgroup(groupLabel) {
                var $matchingGroup = $();

                $results.children('optgroup').each(function () {
                    if ($(this).attr('label') === groupLabel) {
                        $matchingGroup = $(this);
                        return false;
                    }
                });

                if ($matchingGroup.length < 1) {
                    $matchingGroup = $('<optgroup />').attr('label', groupLabel).appendTo($results);
                }

                return $matchingGroup;
            }

            function appendResults(items, append) {
                var selectedValues = getSelectedValuesMap();
                var existingValues = {};
                var addedCount = 0;

                if (! append) {
                    $results.empty();
                }

                $results.find('option').each(function () {
                    existingValues[String($(this).val())] = true;
                });

                $.each(items, function (_index, item) {
                    if (selectedValues[item.id] || existingValues[item.id]) {
                        return;
                    }

                    var $option = $('<option />')
                        .val(item.id)
                        .text(item.optionLabel)
                        .attr('title', item.optionLabel)
                        .attr('data-wpacu-selection-text', item.selectionLabel)
                        .attr('data-wpacu-taxonomy', item.taxonomy)
                        .attr('data-wpacu-option-label', item.optionLabel);

                    if (item.groupLabel) {
                        getOrCreateOptgroup(item.groupLabel).append($option);
                    } else {
                        $results.append($option);
                    }

                    existingValues[item.id] = true;
                    addedCount++;
                });

                var totalAvailable = $results.find('option').length;
                $results.prop('disabled', totalAvailable < 1);
                updateAddButtonState();

                return {
                    added: addedCount,
                    total: totalAvailable
                };
            }

            function normaliseAjaxPayload(response) {
                if (response && response.success === false) {
                    var errorMessage = response.data && response.data.message
                        ? response.data.message
                        : getMessage('request-failed');

                    return {
                        error: errorMessage,
                        results: [],
                        more: false
                    };
                }

                var payload = response && response.success === true && response.data
                    ? response.data
                    : response;

                if (! payload || ! $.isArray(payload.results)) {
                    return {
                        error: getMessage('request-failed'),
                        results: [],
                        more: false
                    };
                }

                return {
                    error: '',
                    results: flattenResults(payload.results, '', []),
                    more: !!(payload.pagination && payload.pagination.more)
                };
            }

            function performSearch(pageNumber, append) {
                if (typeof wpacu_object === 'undefined' || ! wpacu_object.ajax_url || ! ajaxAction || ! ajaxNonce) {
                    clearResults();
                    setStatus(getMessage('request-failed'));
                    return;
                }

                var sequence = ++requestSequence;

                if (activeRequest && typeof activeRequest.abort === 'function') {
                    activeRequest.abort();
                }

                if (! append) {
                    clearResults();
                }

                setBusy(true);
                setStatus(getMessage('searching'));

                activeRequest = $.ajax({
                    method: 'GET',
                    url: wpacu_object.ajax_url,
                    dataType: 'json',
                    cache: false,
                    data: {
                        action: ajaxAction,
                        wpacu_security: ajaxNonce,
                        keyword: currentQuery,
                        page_number: pageNumber,
                        wpacu_time_r: new Date().getTime()
                    }
                }).done(function (response) {
                    if (sequence !== requestSequence) {
                        return;
                    }

                    var payload = normaliseAjaxPayload(response);

                    if (payload.error) {
                        clearResults();
                        setStatus(payload.error);
                        return;
                    }

                    var rendered = appendResults(payload.results, append);
                    currentPage = pageNumber;
                    hasMoreResults = payload.more;
                    setLoadMoreButtonVisibility(hasMoreResults);

                    if (rendered.total < 1) {
                        setStatus(getMessage('no-results'));
                    } else if (rendered.total === 1) {
                        setStatus(getMessage('results-one'));
                    } else {
                        setStatus(getMessage('results-many', {count: rendered.total}));
                    }
                }).fail(function (jqXhr, textStatus) {
                    if (sequence !== requestSequence || textStatus === 'abort') {
                        return;
                    }

                    clearResults();

                    var responseJson = jqXhr && jqXhr.responseJSON ? jqXhr.responseJSON : null;
                    var responseMessage = responseJson && responseJson.data && responseJson.data.message
                        ? responseJson.data.message
                        : getMessage('request-failed');

                    setStatus(responseMessage);
                }).always(function () {
                    if (sequence === requestSequence) {
                        setBusy(false);
                        activeRequest = null;
                    }
                });
            }

            function startSearch(immediate) {
                window.clearTimeout(searchTimer);
                currentQuery = $.trim($search.val());
                currentPage = 1;

                // The query has changed. Abort immediately so a slower response for
                // the previous query can never replace the new result set during the
                // debounce interval.
                cancelActiveRequest();
                clearResults();

                if (currentQuery.length < minimumInputLength) {
                    setStatus(getMessage('minimum'));
                    return;
                }

                setStatus(getMessage('searching'));

                searchTimer = window.setTimeout(function () {
                    performSearch(1, false);
                }, immediate ? 0 : 300);
            }

            function removeEmptyOptgroups() {
                $results.children('optgroup').each(function () {
                    if ($(this).children('option').length < 1) {
                        $(this).remove();
                    }
                });
            }

            function appendSelectedItem(id, optionLabel, selectionLabel, taxonomy) {
                var ariaLabel = wpacuReplaceMessageTokens(removeAriaTemplate, {label: selectionLabel});
                var $item = $('<li />')
                    .attr('data-wpacu-native-picker-selected-item', '')
                    .attr('data-wpacu-taxonomy', taxonomy || '')
                    .attr('data-wpacu-value', id);
                var $text = $('<span />')
                    .addClass('wpacu-native-ajax-picker__selected-text')
                    .attr('title', optionLabel)
                    .text(selectionLabel);
                var $removeButton = $('<button />')
                    .attr('type', 'button')
                    .attr('data-wpacu-native-picker-remove', '')
                    .attr('aria-label', ariaLabel)
                    .addClass('button-link-delete wpacu-native-ajax-picker__remove')
                    .text(removeButtonLabel);
                var $hiddenInput = $('<input />')
                    .attr('type', 'hidden')
                    .attr('name', submittedInputName)
                    .val(id);

                $item.append($text, $removeButton, $hiddenInput).appendTo($selectedList);
                syncParentRuleKeyboardState();
            }

            function addSelectedResults() {
                var selectedValues = getSelectedValuesMap();
                var $chosenOptions = $results.find('option:selected:not(:disabled)');
                var addedCount = 0;
                var duplicateCount = 0;

                if ($chosenOptions.length < 1) {
                    updateAddButtonState();
                    return;
                }

                $chosenOptions.each(function () {
                    var $option = $(this);
                    var id = String($option.val());

                    if (selectedValues[id]) {
                        duplicateCount++;
                        return;
                    }

                    appendSelectedItem(
                        id,
                        $option.attr('data-wpacu-option-label') || $option.text(),
                        $option.attr('data-wpacu-selection-text') || $option.text(),
                        $option.attr('data-wpacu-taxonomy')
                    );
                    selectedValues[id] = true;
                    addedCount++;
                    $option.remove();
                });

                removeEmptyOptgroups();
                updateSelectedState();
                updateAddButtonState();
                $results.prop('disabled', $results.find('option').length < 1);

                if (addedCount > 0) {
                    markUnsaved();
                    setStatus(
                        addedCount === 1
                            ? getMessage('added-one')
                            : getMessage('added-many', {count: addedCount})
                    );
                } else if (duplicateCount > 0) {
                    setStatus(getMessage('duplicate'));
                }

                if ($results.find('option').length > 0) {
                    $results.focus();
                } else {
                    $search.focus();
                }
            }

            // The native clear button of <input type="search"> fires the
            // "search" event in some browsers. Listen for both events so clearing
            // the query always resets results and pagination immediately.
            $search.on('input.wpacuNativePicker search.wpacuNativePicker', function () {
                startSearch(false);
            });

            $search.on('keydown.wpacuNativePicker', function (event) {
                if ((event.key === 'ArrowDown' || event.which === 40) && ! $results.prop('disabled')) {
                    event.preventDefault();
                    $results.focus();

                    if ($results.prop('selectedIndex') < 0) {
                        $results.prop('selectedIndex', 0);
                    }

                    updateAddButtonState();
                } else if (event.key === 'Enter' || event.which === 13) {
                    event.preventDefault();

                    if (! $results.prop('disabled')) {
                        $results.focus();

                        if ($results.prop('selectedIndex') < 0) {
                            $results.prop('selectedIndex', 0);
                        }

                        updateAddButtonState();
                    } else {
                        startSearch(true);
                    }
                } else if (event.key === 'Escape' || event.which === 27) {
                    event.preventDefault();
                    $search.val('');
                    startSearch(true);
                }
            });

            $results.on('change.wpacuNativePicker', updateAddButtonState);

            $results.on('keydown.wpacuNativePicker', function (event) {
                if (event.key === 'Enter' || event.which === 13) {
                    event.preventDefault();
                    addSelectedResults();
                } else if (event.key === 'Escape' || event.which === 27) {
                    event.preventDefault();
                    $search.focus();
                }
            });

            $results.on('dblclick.wpacuNativePicker', 'option', function () {
                $(this).prop('selected', true);
                addSelectedResults();
            });

            $addButton.on('click.wpacuNativePicker', addSelectedResults);

            $loadMoreButton.on('click.wpacuNativePicker', function () {
                if (! hasMoreResults || ! currentQuery) {
                    return;
                }

                performSearch(currentPage + 1, true);
            });

            $picker.on('click.wpacuNativePicker', '[data-wpacu-native-picker-remove]', function () {
                var $item = $(this).closest('[data-wpacu-native-picker-selected-item]');
                var label = $item.find('.wpacu-native-ajax-picker__selected-text').first().text();

                $item.remove();
                updateSelectedState();
                markUnsaved();
                setStatus(getMessage('removed', {label: label}));
                $search.focus();

                if ($.trim($search.val()).length >= minimumInputLength) {
                    window.setTimeout(function () {
                        startSearch(true);
                    }, 100);
                }
            });

            updateSelectedState();
            updateAddButtonState();
            syncParentRuleKeyboardState();

            if ($specificAuthorRule.length > 0 && typeof window.MutationObserver === 'function') {
                parentRuleObserver = new window.MutationObserver(function (mutations) {
                    $.each(mutations, function (_index, mutation) {
                        if (mutation.type === 'attributes' && mutation.attributeName === 'aria-disabled') {
                            syncParentRuleKeyboardState();
                            return false;
                        }
                    });
                });

                parentRuleObserver.observe($specificAuthorRule.get(0), {
                    attributes: true,
                    attributeFilter: ['aria-disabled']
                });
            }
        }

        function wpacuInitNativePluginsManagerPickers(context) {
            var $context = $(context || document);
            var $pickers = $context.filter('[data-wpacu-native-ajax-picker]')
                .add($context.find('[data-wpacu-native-ajax-picker]'));

            $pickers.each(function () {
                wpacuInitNativePluginsManagerPicker(this);
            });
        }

        function wpacuGetPluginsManagerModalSelector($opener) {
            return $opener.attr('data-wpacu-open-singular-modal')
                || $opener.attr('data-wpacu-open-taxonomy-modal')
                || $opener.attr('data-wpacu-open-author-archives-modal')
                || '';
        }

        function wpacuGetModalFocusableElements($modal) {
            return $modal.find(
                'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), ' +
                'select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
            ).filter(':visible');
        }

        function wpacuEnhancePluginsManagerModalFocus() {
            var openSelector = [
                '[data-wpacu-open-singular-modal]',
                '[data-wpacu-open-taxonomy-modal]',
                '[data-wpacu-open-author-archives-modal]'
            ].join(',');
            var closeSelector = [
                '[data-wpacu-cancel-singular-modal]',
                '[data-wpacu-apply-singular-modal]',
                '[data-wpacu-cancel-taxonomy-modal]',
                '[data-wpacu-apply-taxonomy-modal]',
                '[data-wpacu-cancel-author-archives-modal]',
                '[data-wpacu-apply-author-archives-modal]'
            ].join(',');

            $(document).on('click.wpacuPluginsManagerModalFocus', openSelector, function () {
                var $opener = $(this);
                var modalSelector = wpacuGetPluginsManagerModalSelector($opener);
                var $modal = modalSelector ? $(modalSelector) : $();

                if ($modal.length < 1) {
                    return;
                }

                $modal.data('wpacu-focus-opener', this);
                $opener.attr('aria-expanded', 'true');

                window.setTimeout(function () {
                    if ($modal.hasClass('wpacu_hide')) {
                        return;
                    }

                    if (! $.contains($modal.get(0), document.activeElement)) {
                        var $focusable = wpacuGetModalFocusableElements($modal);

                        if ($focusable.length > 0) {
                            $focusable.first().focus();
                        } else {
                            $modal.find('[role="dialog"]').first().attr('tabindex', '-1').focus();
                        }
                    }
                }, 120);
            });

            $(document).on('click.wpacuPluginsManagerModalFocus', closeSelector, function () {
                var $modal = $(this).closest('.wpacu-singular-posts-modal');
                var opener = $modal.data('wpacu-focus-opener');

                window.setTimeout(function () {
                    if (! $modal.hasClass('wpacu_hide')) {
                        return;
                    }

                    if (opener && document.documentElement.contains(opener)) {
                        $(opener).attr('aria-expanded', 'false');
                        opener.focus();
                    }
                }, 80);
            });

            $(document).on('keydown.wpacuPluginsManagerModalFocus', '.wpacu-singular-posts-modal:not(.wpacu_hide)', function (event) {
                if (event.key !== 'Tab' && event.which !== 9) {
                    return;
                }

                var $modal = $(this);
                var $focusable = wpacuGetModalFocusableElements($modal);

                if ($focusable.length < 1) {
                    event.preventDefault();
                    $modal.find('[role="dialog"]').first().attr('tabindex', '-1').focus();
                    return;
                }

                var firstElement = $focusable.get(0);
                var lastElement = $focusable.get($focusable.length - 1);

                if (event.shiftKey && document.activeElement === firstElement) {
                    event.preventDefault();
                    lastElement.focus();
                } else if (! event.shiftKey && document.activeElement === lastElement) {
                    event.preventDefault();
                    firstElement.focus();
                }
            });
        }

        $(function () {
            var $initialPickers = $('[data-wpacu-native-ajax-picker]');

            // A Plugins Manager page can contain several pickers for every plugin.
            // Initialize the ones that are currently useful, and defer untouched,
            // hidden rule panels until the user reaches them.
            $initialPickers.filter(function () {
                var $picker = $(this);

                return $picker.is(':visible')
                    || $picker.find('[data-wpacu-native-picker-selected-item]').length > 0;
            }).each(function () {
                wpacuInitNativePluginsManagerPicker(this);
            });

            $(document).on(
                'focusin.wpacuNativePickerLazy mousedown.wpacuNativePickerLazy touchstart.wpacuNativePickerLazy',
                '[data-wpacu-native-ajax-picker]:not([data-wpacu-native-picker-initialized="1"]) ' +
                    'input, [data-wpacu-native-ajax-picker]:not([data-wpacu-native-picker-initialized="1"]) ' +
                    'select, [data-wpacu-native-ajax-picker]:not([data-wpacu-native-picker-initialized="1"]) button',
                function () {
                    wpacuInitNativePluginsManagerPicker(
                        $(this).closest('[data-wpacu-native-ajax-picker]').get(0)
                    );
                }
            );

            wpacuEnhancePluginsManagerModalFocus();
        });

        window.wpacuInitNativePluginsManagerPickers = wpacuInitNativePluginsManagerPickers;
    }(jQuery));
}
/*
 * [END] Plugins Manager: native AJAX pickers and modal focus support
 */

/**
 * [END] Pro features
 */

//
// [START] Core file
//

// Shared by CSS/JS and Plugins Manager settings. Interrupt an unfinished
// transition at its current position, so repeated toggles never queue up.
window.wpacuAnimateSettingsPanel = function ($panel, visible, animate) {
    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    $panel.each(function () {
        var $element = jQuery(this);
        var properties = ['height', 'paddingTop', 'paddingBottom', 'marginTop', 'marginBottom', 'opacity'];
        var original = $element.data('wpacuSettingsPanelStyles');
        $element.stop(true, false);
        if (!original) {
            original = {overflow: this.style.overflow, transition: this.style.transition};
            properties.forEach(function (property) { original[property] = $element[0].style[property]; });
        }
        if (animate === false || reducedMotion) {
            $element.css(original).toggle(visible).removeData('wpacuSettingsPanelStyles');
            return;
        }

        var hidden = $element.css('display') === 'none';
        var start = {}, end = {};
        properties.forEach(function (property) { start[property] = hidden ? 0 : $element.css(property); });
        // Measure the natural size without painting the intermediate state.
        // Retain original inline styles across interrupted transitions.
        // Avoid a CSS opacity transition competing with the animation frames.
        $element.css(original).css('transition', 'none').show();
        properties.forEach(function (property) { end[property] = visible ? $element.css(property) : 0; });
        $element.data('wpacuSettingsPanelStyles', original).css(start).css('overflow', 'hidden');
        $element.animate(end, 300, 'swing', function () {
            $element.toggle(visible).css(original).removeData('wpacuSettingsPanelStyles');
        });
    });
};

/*
 * Shared interface helpers
 *
 * Keep all Chosen checks and lifecycle operations in one place. This prevents
 * dynamically inserted controls from calling jQuery Chosen while the native
 * interface is active or while the library is not loaded.
 */
(function (window) {
    'use strict';

    function getInputStyle() {
        // Read the interface that was used to render the current page. Changing
        // the preference takes effect after saving/reloading; applying only part
        // of the new mode before then would leave the page in a mixed state.
        var inputStyleContainer = document.querySelector('[data-wpacu-input-style]');

        if (inputStyleContainer) {
            var inputStyle = inputStyleContainer.getAttribute('data-wpacu-input-style');

            if (inputStyle === 'standard' || inputStyle === 'enhanced') {
                return inputStyle;
            }
        }

        if (typeof window.wpacu_object !== 'undefined' &&
            (window.wpacu_object.input_style === 'standard' || window.wpacu_object.input_style === 'enhanced')) {
            return window.wpacu_object.input_style;
        }

        if (document.querySelector('.wpacu-input-style-standard, .wpacu-switch-standard')) {
            return 'standard';
        }

        return 'enhanced';
    }

    window.wpacuGetInputStyle = getInputStyle;

    window.wpacuUsesEnhancedInputs = function () {
        return window.wpacuGetInputStyle() === 'enhanced';
    };

    window.wpacuInitChosen = function (elements, options) {
        var $ = window.jQuery;

        if ( ! window.wpacuUsesEnhancedInputs() || ! $ || typeof $.fn.chosen !== 'function') {
            return elements;
        }

        var $elements = elements && elements.jquery ? elements : $(elements || []);

        $elements.filter('select').each(function () {
            var $select = $(this);
            var defaultOptions = {};

            if ($select.hasClass('wpacu_access_via_specific_users_dd_search')) {
                defaultOptions = {
                    'width'                                       : '100%',
                    // Results are loaded asynchronously. Suppress Chosen's immediate
                    // "no results" message while the AJAX request is still pending.
                    'no_results_text'                             : '&nbsp;',
                    'reset_search_field_on_update'                : false,
                    'reset_multiple_search_field_on_focus_change' : false
                };
            } else if ($select.hasClass('wpacu_access_via_specific_users_dd')) {
                defaultOptions = {
                    'width' : '100%'
                };
            }

            if ($select.data('chosen') || $select.next('.chosen-container').length > 0) {
                return;
            }

            $select.chosen($.extend({}, defaultOptions, options || {}));
        });

        return $elements;
    };

    window.wpacuRefreshChosen = function (elements) {
        var $ = window.jQuery;

        if ( ! window.wpacuUsesEnhancedInputs() || ! $ || typeof $.fn.chosen !== 'function') {
            return elements;
        }

        var $elements = elements && elements.jquery ? elements : $(elements || []);

        $elements.filter('select').each(function () {
            var $select = $(this);

            if ($select.data('chosen') || $select.next('.chosen-container').length > 0) {
                $select.trigger('chosen:updated');
            }
        });

        return $elements;
    };

    window.wpacuGetChosenSearchInput = function (selectElement) {
        var $ = window.jQuery;

        if ( ! $) {
            return null;
        }

        var $select = selectElement && selectElement.jquery ? selectElement : $(selectElement || []);

        return $select.next('.chosen-container').find('.chosen-search-input').first();
    };
})(window);

/* Animate the optimization settings disclosures while preserving native <details> semantics. */
function wpacuHighlightSourceViewerCode(rootElement) {
    const root = rootElement || document;
    const codeElements = root.querySelectorAll('.wpacu-source-viewer-modal__body code:not([data-wpacu-highlighted])');

    codeElements.forEach(function(codeElement) {
        const source = codeElement.textContent || '';
        const lines = source.replace(/\r\n?/g, '\n').split('\n');
        const fragment = document.createDocumentFragment();

        lines.forEach(function(line, lineIndex) {
            const lineElement = document.createElement('span');
            const numberElement = document.createElement('span');
            const contentElement = document.createElement('span');
            const tokenPattern = /(\/\*[\s\S]*?\*\/|\/\/.*$|<!--[\s\S]*?-->|"(?:\\.|[^"\\])*"|'(?:\\.|[^'\\])*'|#[0-9a-fA-F]{3,8}\b|\b\d+(?:\.\d+)?(?:px|em|rem|vh|vw|%|s|ms)?\b|@[\w-]+|--[\w-]+|[.#]?[a-zA-Z_][\w-]*(?=\s*:)|[{}()[\];,:<>])/g;
            let cursor = 0;
            let match;

            lineElement.className = 'wpacu-code-line';
            numberElement.className = 'wpacu-code-line-number';
            numberElement.textContent = String(lineIndex + 1);
            contentElement.className = 'wpacu-code-line-content';

            while ((match = tokenPattern.exec(line)) !== null) {
                if (match.index > cursor) {
                    contentElement.appendChild(document.createTextNode(line.slice(cursor, match.index)));
                }

                const token = document.createElement('span');
                const value = match[0];
                let tokenType = 'punctuation';

                if (/^(?:\/\*|\/\/|<!--)/.test(value)) {
                    tokenType = 'comment';
                } else if (/^["']/.test(value)) {
                    tokenType = 'string';
                } else if (/^#(?:[0-9a-fA-F]{3,8})$|^\d/.test(value)) {
                    tokenType = 'number';
                } else if (/^@/.test(value)) {
                    tokenType = 'keyword';
                } else if (/^--/.test(value)) {
                    tokenType = 'variable';
                } else if (/^[.#a-zA-Z_]/.test(value)) {
                    tokenType = 'property';
                }

                token.className = 'wpacu-code-token wpacu-code-token--' + tokenType;
                token.textContent = value;
                contentElement.appendChild(token);
                cursor = match.index + value.length;
            }

            if (cursor < line.length) {
                contentElement.appendChild(document.createTextNode(line.slice(cursor)));
            }

            lineElement.appendChild(numberElement);
            lineElement.appendChild(contentElement);
            fragment.appendChild(lineElement);
        });

        codeElement.textContent = '';
        codeElement.appendChild(fragment);
        codeElement.setAttribute('data-wpacu-highlighted', '1');
    });
}

document.addEventListener('DOMContentLoaded', function () {
    wpacuHighlightSourceViewerCode(document);
    var $ = window.jQuery;
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if ( ! $ || reduceMotion) {
        return;
    }

    $('.wpacu-opt-details > summary').on('click', function (event) {
        var details = this.parentNode;
        var $details = $(details);
        var $body = $details.children('.wpacu-opt-details-body');

        if ($body.length === 0 || $details.data('wpacuDetailsAnimating')) {
            return;
        }

        event.preventDefault();
        $details.data('wpacuDetailsAnimating', true);

        if (details.open) {
            $details.addClass('wpacu-is-closing');
            $body.slideUp(200, function () {
                details.open = false;
                $details.removeClass('wpacu-is-closing').removeData('wpacuDetailsAnimating');
                $body.removeAttr('style');
            });
            return;
        }

        details.open = true;
        $body.hide().slideDown(200, function () {
            $details.removeData('wpacuDetailsAnimating');
            $body.removeAttr('style');
        });
    });
});

document.addEventListener("DOMContentLoaded", function () {
    if (typeof jQuery === "undefined") {
        console.error("jQuery is not loaded. Asset CleanUp needs the jQuery library, so make sure it is loaded.");
        return;
    }

    (function ($) {
        $.fn.wpAssetCleanUp = function () {
            let metaBoxContent = '#wpacu_meta_box_content';

            return {
                getParameterByName: function (name, url = (wpacu_object.frontend_manager_url || window.location.href)) {
                    // Source: https://stackoverflow.com/questions/901115/how-can-i-get-query-string-values-in-javascript
                    name = name.replace(/[\[\]]/g, '\\$&');
                    var regex = new RegExp('[?&]' + name + '(=([^&#]*)|&|#|$)'),
                        results = regex.exec(url);
                    if (!results) return null;
                    if (!results[2]) return '';
                    return decodeURIComponent(results[2].replace(/\+/g, ' '));
                },

                addExtraRequiredParamsToGetLoadedAssets: function(dataGetLoadedAssets) {

                    // Does it have a post ID? Singular page
                    if (typeof wpacu_object.post_id !== 'undefined') {
                        dataGetLoadedAssets['post_id'] = wpacu_object.post_id;
                    }

                    if ($('#wpacu_archive_page_type').length > 0 && $('#wpacu_archive_page_type').val()) {
                        // Get it from the HTML (hidden input field)
                        dataGetLoadedAssets['page_type'] = $('#wpacu_archive_page_type').val();
                    } else if (typeof wpacu_object.page_type !== 'undefined' && wpacu_object.page_type) {
                        dataGetLoadedAssets['page_type'] = wpacu_object.page_type;
                    }

                    let authorIdField = '#wpacu_archive_author_id';

                    if (dataGetLoadedAssets['page_type'] === 'author') {
                        if (typeof wpacu_object.author_id !== 'undefined' && wpacu_object.author_id) {
                            dataGetLoadedAssets['author_id'] = wpacu_object.author_id;
                        } else if ($(authorIdField).length > 0 && $(authorIdField).val()) {
                            dataGetLoadedAssets['author_id'] = $(authorIdField).val();
                        }
                    }

                    if (dataGetLoadedAssets['page_type'] === 'custom_post_type_archive') {
                        let archivePostTypeField = '#wpacu_archive_post_type';

                        if ($(archivePostTypeField).length > 0 && $(archivePostTypeField).val()) {
                            dataGetLoadedAssets['archive_post_type'] = $(archivePostTypeField).val();
                            dataGetLoadedAssets['archive_name'] = $(archivePostTypeField).val();
                        }
                    }

                    if (typeof wpacu_object.tag_id !== 'undefined' && wpacu_object.tag_id) {
                        dataGetLoadedAssets['tag_id'] = wpacu_object.tag_id;
                    }

                    if (typeof wpacu_object.wpacu_taxonomy !== 'undefined' && wpacu_object.wpacu_taxonomy) {
                        dataGetLoadedAssets['wpacu_taxonomy'] = wpacu_object.wpacu_taxonomy;
                    }

                    if ($.fn.wpAssetCleanUp().getParameterByName('page') === wpacu_object.plugin_prefix + '_assets_manager') {
                        // Called from plugin's own area: "CSS & JS MANAGER" -- "MANAGE CSS/JS"
                        dataGetLoadedAssets['called_from_plugin_own_asset_manager'] = true;
                    }

                    return dataGetLoadedAssets;
                },

                cssJsManagerActions: function () {
                    // Trigger any Pro actions
                    if (wpacu_object.plugin_slug === 'wp-asset-clean-up-pro') {
                        $.fn.wpAssetCleanUpPro().cssJsManagerActions();
                    }

                    // When editing the CSS/JS manager in an edit post page (legacy), update the "wpacu_object" when the retrieval method is changed
                    // This is required, Ssnce the Gutenberrg editor is likely used, AJAX calls will be made to update the CSS/JS rules
                    // after the "Submit" button is clicked (without any standard page reloading)
                    $(document).on('click change', 'input.wpacu-dom-get-type-from-css-js-manager', function () {
                        if (typeof wpacu_object.dom_get_type !== 'undefined' && wpacu_object.dom_get_type) {
                            wpacu_object.dom_get_type = $(this).val();
                        }
                    });

                    let cbSelector = '.input-unload-on-this-page',
                        cbSelectorNotLocked = '.input-unload-on-this-page.wpacu-not-locked',
                        cbSelectorMakeExceptionOnPage = '.wpacu_load_it_option_on_this_page.wpacu_load_exception',
                        handle, handleFor, $targetedAssetRow;

                    // live() is deprecated and if used and jQuery Migrate is disabled
                    // it could break the website's front-end functionality
                    $(document).on('click change', cbSelector, function (event) {
                        handle = $(this).attr('data-handle');
                        handleFor = $(this).hasClass('wpacu_unload_rule_for_style') ? 'style' : 'script';

                        if ($(this).prop('checked')) {
                            if (event.type === 'click' && ( ! $.fn.wpAssetCleanUp().triggerAlertWhenAnyUnloadRuleIsChosen(handle, handleFor)) ) {
                                return false;
                            }

                            if ($('#wpacu_load_it_option_' + handleFor + '_' + handle).is(':checked')) {
                                $('#wpacu_load_it_option_' + handleFor + '_' + handle).prop('checked', false).trigger('change');
                            }

                            $.fn.wpAssetCleanUp().uncheckAllOtherBulkUnloadRules($(this), false); // skip Unload via RegEx as both can be used

                            // Show load exceptions area (for exceptions like load it if the user is logged in)
                            $.fn.wpAssetCleanUp().showHandleLoadExceptionArea(handleFor, handle);
                            $(this).closest('tr').addClass('wpacu_not_load');
                        } else {
                            $(this).closest('tr').removeClass('wpacu_not_load');
                            $targetedAssetRow = $(this).parents('.wpacu_asset_row');
                            $.fn.wpAssetCleanUp().hideHandleLoadExceptionArea($targetedAssetRow, handle, handleFor);
                        }
                    });

                    /*
                     * [Start] Unload on this page
                     */
                    // Check All
                    $('.wpacu-area-check-all').on('click', function (e) {
                        e.preventDefault();

                        let wpacuPluginTarget = $(this).attr('data-wpacu-plugin');
                        //console.log(wpacuPluginTarget);

                        $('table.wpacu_list_by_location[data-wpacu-plugin="' + wpacuPluginTarget + '"]')
                            .find(cbSelectorNotLocked)
                            .prop('checked', true).closest('tr').addClass('wpacu_not_load');
                    });

                    // Uncheck All
                    $('.wpacu-area-uncheck-all').on('click', function (e) {
                        e.preventDefault();

                        let wpacuPluginTarget = $(this).attr('data-wpacu-plugin');

                        $('table.wpacu_list_by_location[data-wpacu-plugin="' + wpacuPluginTarget + '"]')
                            .find(cbSelectorNotLocked)
                            .prop('checked', false).closest('tr').removeClass('wpacu_not_load');
                    });
                    /*
                     * [End] Unload on this page
                     */

                    /*
                    * [Start] Make exception, Load it on this page
                    */
                    // Check all, when the assets are sorted by their location
                    $('.wpacu-area-check-load-all').on('click change', function (e) {
                        e.preventDefault();

                        let wpacuPluginTarget = $(this).attr('data-wpacu-plugin');
                        let $wpacuPluginList = $('table.wpacu_list_by_location[data-wpacu-plugin="' + wpacuPluginTarget + '"]');

                        $wpacuPluginList
                            .find(cbSelectorMakeExceptionOnPage)
                            .prop('checked', true).closest('tr.wpacu_is_bulk_unloaded').removeClass('wpacu_not_load');

                        $wpacuPluginList.find(cbSelectorNotLocked).prop('checked', false).trigger('change');
                    });

                    // Uncheck all, when the assets are sorted by their location
                    $('.wpacu-area-uncheck-load-all').on('click change', function (e) {
                        e.preventDefault();

                        let wpacuPluginTarget = $(this).attr('data-wpacu-plugin');
                        let $wpacuPluginList = $('table.wpacu_list_by_location[data-wpacu-plugin="' + wpacuPluginTarget + '"]');

                        $wpacuPluginList
                            .find(cbSelectorMakeExceptionOnPage)
                            .prop('checked', false).closest('tr.wpacu_is_bulk_unloaded').addClass('wpacu_not_load');

                        $wpacuPluginList.find(cbSelectorNotLocked).prop('checked', false).trigger('change');
                    });
                    /*
                    * [End] Make exception, Load it on this page
                    */

                    $(document).on('click', '.wpacu_keep_bulk_rule', function () {
                        if ($(this).prop('checked')) {
                            $(this).parents('li').next().removeClass('remove_rule');
                        }
                    });

                    $(document).on('click', '.wpacu_remove_bulk_rule', function () {
                        if ($(this).prop('checked')) {
                            $(this).parents('li').addClass('remove_rule');
                        }
                    });

                    // Unload on All Pages of post/page/custom post type / site-wide (everywhere) / based on taxonomy
                    $(document).on('change', '.wpacu_bulk_unload', function (event) {
                        let $mainThis = $(this);
                        handle = $(this).attr('data-handle');
                        handleFor = $(this).attr('data-handle-for'); // 'style' or 'script' (e.g. 'contact-form-7' has the same name for both)
                        $targetedAssetRow = $('[data-' + handleFor + '-handle-row="' + handle + '"]');

                        let $parentLi = $(this).parents('li');

                        /**************************************************************
                         * STATE 1: The checkbox IS CHECKED (show multiple drop-down)
                         * ************************************************************
                         */
                        if ($(this).prop('checked')) {
                            if (event.type === 'click' && ( ! $.fn.wpAssetCleanUp().triggerAlertWhenAnyUnloadRuleIsChosen(handle, handleFor)) ) {
                                return false;
                            }

                            if ($(this).hasClass('wpacu_global_unload') ||
                                $(this).hasClass('wpacu_post_type_unload')
                                || $(this).hasClass('wpacu_taxonomy_unload')
                                || $(this).hasClass('wpacu_author_unload')
                            ) {
                                /*
                                 * Clicked: "Unload site-wide" (.wpacu_global_unload) or "Unload on all posts of the same [post_type]" (.wpacu_post_type_unload)
                                 */
                                $(this).parent('label').addClass('wpacu_input_load_checked');
                                $(this).closest('tr').addClass('wpacu_not_load');
                            }

                            if ($(this).hasClass('wpacu_unload_it_regex_checkbox')) {
                                /*
                                 * "Unload via RegEx" is clicked
                                 */
                                $parentLi.find('label').addClass('wpacu_unload_checked');
                                $parentLi.find('textarea')
                                    .prop('disabled', false) // mark it as enabled
                                    .focus() // focus on it
                                    .removeClass('wpacu_disabled');
                                $parentLi.find('.wpacu_handle_unload_regex_input_wrap')
                                    .removeClass('wpacu_hide'); // Show the input area
                            } else if ($(this).hasClass('wpacu_unload_it_post_type_via_tax_checkbox')) {
                                /*
                                 * "Unload via Taxonomy" is clicked
                                 */
                                var $termsDd = $parentLi.find('select');

                                $termsDd.on('chosen:hiding_dropdown change', function (evt, params) {
                                    //console.log($termsDd.val());
                                    if ($termsDd.val() === '[]' || $termsDd.val() === '' || $termsDd.val().length === 0) {
                                        //console.log($termsDd.val());
                                        $mainThis.prop('checked', false).trigger('change');
                                    }
                                });

                                $parentLi.find('label').addClass('wpacu_unload_checked');

                                if ($termsDd.html() === '') {
                                    $termsDd.parent().parent().next('div[data-wpacu-tax-terms-options-loader]').show();
                                    // Load the drop-down (while keeping it hidden and showing a preloader image)
                                    // and then show the area when it's done and remove the preloader image

                                    $.fn.wpAssetCleanUpPro().wpacuAjaxLoadAllSetTermsForPostType($termsDd, $parentLi);
                                } else {
                                    // The options were already loaded (no more preloading needed)
                                    $termsDd.prop('disabled', false) // mark it as enabled
                                        .focus() // focus on it
                                        .removeClass('wpacu_disabled');

                                    $parentLi.find('.wpacu_handle_manage_post_type_via_tax_input_wrap')
                                        .removeClass('wpacu_hide'); // Show the input area
                                }
                            }

                            // Show load exceptions area if Unload everywhere or other bulk unload rule is chosen
                            $.fn.wpAssetCleanUp().showHandleLoadExceptionArea(handleFor, handle);

                            if ($(this).hasClass('wpacu_global_unload')) {
                                // CSS/JS: Unload Site-Wide (Everywhere) was clicked
                                $.fn.wpAssetCleanUp().uncheckAllOtherBulkUnloadRules($(this), true);

                                // Obviously, "Unload on this page" should be unchecked as the rule overwrites it
                                $('.input-unload-on-this-page[data-handle-for="' + handleFor + '"][data-handle="' + handle + '"]')
                                    .prop('checked', false);

                            } else if ($(this).hasClass('wpacu_post_type_unload') || $(this).hasClass('wpacu_taxonomy_unload')) {
                                // An unconditional post-type or taxonomy unload covers the current page.
                                $.fn.wpAssetCleanUp().uncheckAllOtherBulkUnloadRules($(this), false);

                                // Obviously, "Unload on this page" should be unchecked as the rule overwrites it
                                $('.input-unload-on-this-page[data-handle-for="' + handleFor + '"][data-handle="' + handle + '"]')
                                    .prop('checked', false);
                            }
                            } else {
                            /***********************************************************************************
                             * STATE 2: The checkbox IS UNCHECKED / UNMARKED (the multiple drop-down is hidden)
                             ***********************************************************************************
                             */
                            if ( ! $(this).hasClass('wpacu_unload_it_regex_checkbox') && ! $(this).hasClass('wpacu_unload_it_post_type_via_tax_checkbox') ) {
                                /*
                                 * Clicked: "Unload site-wide" or "Unload on all posts of the same [post_type]"
                                 */
                                $(this).parent('label').removeClass('wpacu_input_load_checked');
                                $(this).closest('tr').removeClass('wpacu_not_load');
                            } else if ( $(this).hasClass('wpacu_unload_it_regex_checkbox') ) {
                                /*
                                 * "Unload via RegEx" is clicked
                                 */
                                $parentLi.find('label').removeClass('wpacu_unload_checked');
                                $parentLi.find('textarea')
                                    .blur() // lose focus
                                    .addClass('wpacu_disabled');

                                // Action taken if the input has no value
                                if ($parentLi.find('textarea').val().trim() === '') {
                                    $parentLi.find('textarea')
                                        .prop('disabled', true).val(''); // unchecked with no value added to the input

                                    $parentLi.find('.wpacu_handle_unload_regex_input_wrap')
                                        .addClass('wpacu_hide'); // Hide the input area
                                }
                            } else if ( $(this).hasClass('wpacu_unload_it_post_type_via_tax_checkbox') ) {
                                /*
                                 * "Unload via taxonomy" (post type) is clicked
                                 */
                                $parentLi.find('label').removeClass('wpacu_unload_checked');
                                $parentLi.find('.wpacu_handle_manage_post_type_via_tax_input_wrap').addClass('wpacu_hide'); // Hide the input area
                            }

                            // If it's NOT already unloaded (on page load)
                            // All bulk unloads are unchecked
                            // Then HIDE make exceptions area
                            $.fn.wpAssetCleanUp().hideHandleLoadExceptionArea($targetedAssetRow, handle, handleFor);
                        }

                        // No bulk rule already applied (red background) and none of the bulk unloads (except RegEx) checkboxes are checked
                        if (!$targetedAssetRow.hasClass('wpacu_is_bulk_unloaded') && !$('.wpacu_bulk_unload:not(.wpacu_unload_it_regex_checkbox)').is(':checked')) {
                            $(this).closest('tr').removeClass('wpacu_not_load');
                        }
                    });

                    // "Load it on this page" / "Load it on all pages of this post type" is clicked
                    $(document).on(
                        'click change', // when these actions are taken
                        cbSelectorMakeExceptionOnPage + ',' + '.wpacu_load_it_option_post_type', // on these elements
                        function () { // trigger the following function
                            let handle = $(this).attr('data-handle');

                            if ($(this).prop('checked')) {
                                $(this).parent('label').addClass('wpacu_global_unload_exception');

                                // Uncheck "Unload on this page" as it's not relevant anymore
                                let asset_type = '';

                                if ($(this).hasClass('wpacu_style')) {
                                    asset_type = 'style';
                                } else if ($(this).hasClass('wpacu_script')) {
                                    asset_type = 'script';
                                }

                                let unloadOnThisPageCurrentHandle = '#' + asset_type + '_' + handle,
                                    loadOnThisPageCurrentHandle = '#wpacu_load_it_option_' + asset_type + '_' + handle;

                                // "Load it on this page" was clicked, and it checked
                                if ($(this).hasClass('wpacu_load_it_option_on_this_page')) {
                                    // If "Unload on this page" is checked, and "Load it on this page" is checked as well (as it's the case if this area is reached)
                                    // Make sure both are turned off as they cancel each other (do not make any sense)
                                    if ( $(unloadOnThisPageCurrentHandle).is(':checked') ) {
                                        $(unloadOnThisPageCurrentHandle).prop('checked', false).trigger('change');
                                        $(this).prop('checked', false).trigger('change');
                                    }

                                    // e.g. If "On this page" (load exception) is clicked, 'On all pages of "post" post type' gets unchecked (if already checked)
                                    // As it doesn't make any sense to have both checked
                                    if ( $('#wpacu_load_it_option_post_type_' + asset_type + '_' + handle).is(':checked') ) {
                                        $('#wpacu_load_it_option_post_type_' + asset_type + '_' + handle).prop('checked', false).trigger('change');
                                    }

                                    $(this).closest('tr').removeClass('wpacu_not_load');
                                }

                                // e.g. If 'On all pages of "post" post type' is clicked, "On this page" gets unchecked (if already checked)
                                // As it doesn't make any sense to have both checked
                                else if ($(this).hasClass('wpacu_load_it_option_post_type')) {
                                    if ($(loadOnThisPageCurrentHandle).is(':checked')) {
                                        $(loadOnThisPageCurrentHandle).prop('checked', false).trigger('change');
                                    } else if ($('#wpacu_global_unload_post_type_' + asset_type + '_' + handle).is(':checked')) {
                                        $('#wpacu_global_unload_post_type_' + asset_type + '_' + handle).prop('checked', false).trigger('change');
                                        $(this).prop('checked', false).trigger('change');
                                    } else {
                                        $(this).closest('tr').removeClass('wpacu_not_load');
                                    }
                                }
                            } else {
                                $(this).parent('label').removeClass('wpacu_global_unload_exception');
                            }
                        }
                    );

                    // Taxonomy exceptions are available in both editions; scope updates to this asset row.
                    $(document).on('change', cbSelectorMakeExceptionOnPage + ', .wpacu_load_it_option_tax_type', function () {
                        const $input = $(this), $row = $input.closest('tr.wpacu_asset_row');
                        if (!$row.find('.wpacu_load_it_option_tax_type').length || $input.prop('disabled')) {
                            return;
                        }

                        $input.parent('label').toggleClass('wpacu_global_unload_exception', $input.prop('checked'));
                        if (!$input.prop('checked')) {
                            return;
                        }

                        if ($input.hasClass('wpacu_load_it_option_on_this_page')) {
                            $row.find('.wpacu_load_it_option_tax_type:enabled:checked').prop('checked', false).trigger('change');
                        } else {
                            $row.find('.input-unload-on-this-page:enabled:checked, .wpacu_load_it_option_on_this_page:enabled:checked')
                                .prop('checked', false).trigger('change');

                            // A new unload and load exception for the same scope cancel each other.
                            const $bulk = $row.find('.wpacu_taxonomy_unload:enabled:checked');
                            if ($bulk.length) {
                                $bulk.prop('checked', false).trigger('change');
                                $input.prop('checked', false).trigger('change');
                            }
                            if ($input.prop('checked')) {
                                // Clearing a narrower unload may hide/disable its exceptions.
                                // The selected taxonomy exception remains meaningful and must be submitted.
                                $input.prop('disabled', false);
                                $input.closest('.wpacu_exception_options_area_wrap').parent('div').removeClass('wpacu_hide');
                            }
                        }
                        $row.removeClass('wpacu_not_load');
                    });

                    // Put back the red background in case all load exceptions were unchecked
                    // and there's an unloading option there such as "site-wide" or "on all pages of [post] type"
                    $(document).on('click change', '.wpacu_load_exception', function() {
                        handle    = $(this).attr('data-handle');
                        handleFor = $(this).attr('data-handle-for'); // "style" or "script"

                        let targetedTr = 'tr.wpacu_asset_row.' + handleFor + '_' + handle;

                        if ( ! $(targetedTr).find('.wpacu_load_exception').is(':checked') ) {
                            // When the red background was already there (rule set before the CSS/JS manager was loaded)
                            if ($(targetedTr).hasClass('wpacu_is_bulk_unloaded')) {
                                $(targetedTr).addClass('wpacu_not_load');
                            }

                            // When the rule is set on the spot (after the CSS/JS manager loads), and the red background shows up
                            if ($(targetedTr).find('.wpacu_bulk_unload').is(':checked')) {
                                $(targetedTr).addClass('wpacu_not_load');
                            }
                        }
                    });

                    // Reconcile saved bulk choices after the individual control handlers.
                    // The initial wpacu_is_bulk_unloaded class does not reflect Keep/Remove edits.
                    $(document).on('click change', '.wpacu_keep_bulk_rule, .wpacu_remove_bulk_rule, .wpacu_keep_site_wide_rule, .wpacu_remove_site_wide_rule, .wpacu_bulk_unload, .wpacu_load_exception, .input-unload-on-this-page', function () {
                        const $row = $(this).closest('tr.wpacu_asset_row');

                        if (!$row.find('.wpacu_keep_bulk_rule, .wpacu_taxonomy_unload, .wpacu_load_it_option_tax_type').length) {
                            return;
                        }

                        // Conditional URI/taxonomy rules retain their existing preview handling;
                        // a checked conditional rule alone does not prove a match on this page.
                        const conditionalRules = '.wpacu_unload_it_regex_checkbox, .wpacu_unload_it_post_type_via_tax_checkbox, .wpacu_load_it_option_regex, .wpacu_load_it_post_type_via_tax_checkbox';
                        if ($row.find(conditionalRules).filter(':enabled:checked').length) {
                            return;
                        }

                        const hasUnload = $row.find('.wpacu_keep_bulk_rule, .wpacu_keep_site_wide_rule, .wpacu_bulk_unload, .input-unload-on-this-page').filter(':enabled:checked').length > 0;
                        const hasException = $row.find('.wpacu_load_exception').filter(':enabled:checked').length > 0;

                        $row.toggleClass('wpacu_not_load', hasUnload && !hasException);
                    });

                    // Ordinary bulk scopes are already included in a site-wide unload.
                    const syncSiteWideBulkCoverage = function ($row) {
                        const covered = $row.find('.wpacu_global_unload, .wpacu_keep_site_wide_rule').filter(':enabled:checked').length > 0;
                        const bulkInputs = '.wpacu_post_type_unload, .wpacu_taxonomy_unload, .wpacu_author_unload';
                        const addCoverageNote = function ($wrap, message) {
                            if (!$wrap.children('.wpacu-sitewide-bulk-note').length) {
                                $('<p>', {class: 'wpacu-sitewide-bulk-note'})
                                    .text(message || 'Included in the site-wide unload rule.')
                                    .css({margin: '6px 0 0', fontSize: '12px', lineHeight: '1.5'})
                                    .appendTo($wrap);
                            }
                        };

                        $row.find('.wpacu-sitewide-bulk-note').remove();
                        $row.find(bulkInputs).each(function () {
                            const $input = $(this), $label = $input.closest('label');
                            const disabledHere = $input.data('wpacuDisabledBySiteWide') === true;

                            // Do not unlock controls disabled by permissions or read-only previews.
                            if ($input.prop('disabled') && !disabledHere) {
                                return;
                            }

                            if (covered) {
                                if (!disabledHere) {
                                    $input.data('wpacuSiteWideLabelOpacity', $label[0].style.opacity);
                                }
                                $input.prop({checked: false, disabled: true}).data('wpacuDisabledBySiteWide', true);
                                $label.removeClass('wpacu_input_load_checked wpacu_unload_checked').css('opacity', 0.55);
                                addCoverageNote($input.closest('.wpacu_asset_options_wrap'), wpacu_object.bulk_included_in_site_wide);
                            } else if (disabledHere) {
                                $input.prop('disabled', false).removeData('wpacuDisabledBySiteWide');
                                $label.css('opacity', $input.data('wpacuSiteWideLabelOpacity'));
                                $input.removeData('wpacuSiteWideLabelOpacity');
                            }
                        });

                        // Saved rules remain editable and submitted; do not discard them.
                        if (covered) {
                            $row.find('.wpacu_keep_bulk_rule:enabled:checked').each(function () {
                                addCoverageNote($(this).closest('.wpacu_asset_options_wrap'), wpacu_object.bulk_saved_covered_by_site_wide);
                            });
                        }
                    };

                    const coverageControls = '.wpacu_bulk_unload, .wpacu_keep_site_wide_rule, .wpacu_remove_site_wide_rule, .wpacu_keep_bulk_rule, .wpacu_remove_bulk_rule, .input-unload-on-this-page';
                    $(document).off('click.wpacuSiteWideCoverage change.wpacuSiteWideCoverage', coverageControls)
                        .on('click.wpacuSiteWideCoverage change.wpacuSiteWideCoverage', coverageControls, function () {
                            syncSiteWideBulkCoverage($(this).closest('tr.wpacu_asset_row'));
                        });
                    $('tr.wpacu_asset_row').each(function () {
                        syncSiteWideBulkCoverage($(this));
                    });

                    // Handle Notes
                    $(document).on('click', '.wpacu-add-handle-note', function (e) {
                        e.preventDefault();

                        let wpacuHandle = $(this).attr('data-handle'), $wpacuNotesFieldArea, $wpacuNoteInput;

                        if ($(this).hasClass('wpacu-for-script')) {
                            $wpacuNotesFieldArea = $('.wpacu-handle-notes-field[data-script-handle="' + wpacuHandle + '"]');
                        } else if ($(this).hasClass('wpacu-for-style')) {
                            $wpacuNotesFieldArea = $('.wpacu-handle-notes-field[data-style-handle="' + wpacuHandle + '"]');
                        }

                        if ($wpacuNotesFieldArea.length < 1) {
                            return;
                        }

                        $wpacuNoteInput = $wpacuNotesFieldArea.find(':input');

                        if ($wpacuNotesFieldArea.is(':hidden')) {
                            // When "Add Note" is clicked, mark the textarea as visible and not disabled
                            $wpacuNotesFieldArea.show();
                            $wpacuNoteInput.prop('disabled', false);
                        } else {
                            $wpacuNotesFieldArea.hide();

                            // Was the area hidden without any textarea value and the value was null on page load?
                            // Mark it as disabled (save total sent inputs for PHP processing)
                            // If there's ONLY space added (could be by mistake) to the textarea, ignore it as it's irrelevant
                            if ($wpacuNoteInput.val().trim() === '' && $wpacuNoteInput.attr('data-wpacu-is-empty-on-page-load') === 'true') {
                                $wpacuNoteInput.prop('disabled', true).val('');
                            }
                        }
                    });

                    // [Get external asset size]
                    $(document).on('click', '.wpacu-external-file-size', function (e) {
                        e.preventDefault();

                        let $wpacuCurrentTarget = $(this),
                            $wpacuFileSizeArea,
                            wpacuRemoteFile = $wpacuCurrentTarget.attr('data-src');

                        $wpacuCurrentTarget.hide();

                        $wpacuFileSizeArea = $wpacuCurrentTarget.next();
                        $wpacuFileSizeArea.show();

                        if (wpacu_object.current_host_same_as_host_from_target_url && wpacuRemoteFile.includes('/?')) { // Dynamic CSS/JS
                            $.get(wpacuRemoteFile, {}, function (output, textStatus, request) {
                                if (textStatus !== 'success') {
                                    return 'N/A';
                                }

                                $wpacuFileSizeArea.html($.fn.wpAssetCleanUp().wpacuBytesToSize(output.length));
                            });
                        } else {
                            $.post(wpacu_object.ajax_url, {
                                'action':             wpacu_object.plugin_prefix + '_get_external_file_size',
                                'wpacu_remote_file':  wpacuRemoteFile,
                                'wpacu_nonce':        wpacu_object.wpacu_ajax_check_remote_file_size_nonce
                            }, function (size) {
                                $wpacuFileSizeArea.html(size);
                            });
                        }
                    });
                    // [/Get external asset size]

                    // Note: Starting from July 24, 2021, AJAX is used to save the state
                    $(document).on('click', '.wpacu_handle_row_expand_contract', function (e) {
                        e.preventDefault();

                        let wpacuAssetHandle = $(this).attr('data-wpacu-handle'),
                            wpacuAssetHandleFor = $(this).attr('data-wpacu-handle-for'),
                            wpacuNewAssetRowState;

                        if ($(this).find('span').hasClass('dashicons-minus')) {
                            /*
                             * Already expanded when clicked (had minus sign)
                             */
                            wpacuNewAssetRowState = 'contracted';

                            $(this).parents('td').attr('data-wpacu-row-status', wpacuNewAssetRowState)
                                .find('.wpacu_handle_row_expanded_area').addClass('wpacu_hide');
                            $(this).find('span').removeClass('dashicons-minus').addClass('dashicons-plus');

                            } else if ($(this).find('span').hasClass('dashicons-plus')) {
                            /*
                             * Already contracted when clicked (had plus sign)
                             */
                            wpacuNewAssetRowState = 'expanded';

                            $(this).parents('td').attr('data-wpacu-row-status', wpacuNewAssetRowState).find('.wpacu_handle_row_expanded_area').removeClass('wpacu_hide');
                            $(this).find('span').removeClass('dashicons-plus').addClass('dashicons-minus');

                            }

                        $.fn.wpAssetCleanUp().wpacuAjaxUpdateKeepTheAssetRowState(wpacuNewAssetRowState, wpacuAssetHandle, wpacuAssetHandleFor, $(this));
                    });

                    $(document).on('click', '.wpacu_area_handles_row_expand_contract', function (e) {
                        e.preventDefault();

                        let wpacuAreaName = $(this).attr('data-wpacu-area'),
                            wpacuNewAreaAssetsRowState,
                            wpacuAllAreaHandles = [],
                            wpacuPreviousAreaAssetStates = [],
                            $areaWrap = $('table.wpacu_list_table[data-wpacu-area="' + wpacuAreaName + '"]');

                        if ($(this).hasClass('wpacu-area-contract-all-assets')) {
                            wpacuNewAreaAssetsRowState = 'contracted';
                        } else if ($(this).hasClass('wpacu-area-expand-all-assets')) {
                            wpacuNewAreaAssetsRowState = 'expanded';
                        }

                        // Get all plugin / area handles and wrap them in a list together with their type ("style" or "script")
                        $areaWrap.find('tr.wpacu_asset_row').each(function (index, value) {
                            var handleStyleAttr = $(this).attr('data-style-handle-row');
                            var handleScriptAttr = $(this).attr('data-script-handle-row');

                            if (typeof handleStyleAttr !== 'undefined' && handleStyleAttr !== false) {
                                wpacuAllAreaHandles[index] = handleStyleAttr + '_style';
                            } else if (typeof handleScriptAttr !== 'undefined' && handleScriptAttr !== false) {
                                wpacuAllAreaHandles[index] = handleScriptAttr + '_script';
                            }

                            var $tdAssetRow = $(this).find('td[data-wpacu-row-status]');

                            wpacuPreviousAreaAssetStates.push({
                                element: $tdAssetRow.get(0),
                                state: $tdAssetRow.attr('data-wpacu-row-status')
                            });

                            if (wpacuNewAreaAssetsRowState === 'contracted') {
                                $tdAssetRow.attr('data-wpacu-row-status', wpacuNewAreaAssetsRowState)
                                    .find('.wpacu_handle_row_expanded_area').addClass('wpacu_hide');
                                $tdAssetRow.find('a.wpacu_handle_row_expand_contract').find('span').removeClass('dashicons-minus').addClass('dashicons-plus');
                            } else if (wpacuNewAreaAssetsRowState === 'expanded') {
                                $tdAssetRow.attr('data-wpacu-row-status', wpacuNewAreaAssetsRowState)
                                    .find('.wpacu_handle_row_expanded_area').removeClass('wpacu_hide');
                                $tdAssetRow.find('a.wpacu_handle_row_expand_contract').find('span').removeClass('dashicons-plus').addClass('dashicons-minus');
                            }
                        });

                        $.fn.wpAssetCleanUp().wpacuAjaxUpdateAllAreaAssetsRowState(
                            wpacuNewAreaAssetsRowState,
                            wpacuAllAreaHandles,
                            $areaWrap,
                            wpacuPreviousAreaAssetStates
                        );
                    });
                },

                triggerAlertWhenAnyUnloadRuleIsChosen: function (handle, handleFor) {
                    // The moment the load exception area is shown, it means at least one unload rule was set
                    // There are cases when the admin needs to be alerted

                    // Dashicons
                    if (handle === 'dashicons' && handleFor === 'style') {
                        if ($('input[name="wpacu_ignore_child[styles][nf-display]').length > 0 && !confirm(wpacu_object.dashicons_unload_alert_ninja_forms_alert)) {
                            return false;
                        }
                    }

                    if (handleFor === 'script') {
                        // jQuery library
                        if ((handle === 'jquery' || handle === 'jquery-core')) {
                            if ($('#script_jquery_ignore_children').length > 0 && !confirm(wpacu_object.jquery_unload_alert)) {
                                return false;
                            }
                        }

                        // JavaScript Cookie (https://github.com/js-cookie/js-cookie)
                        // Parent of: wc-cart-fragments, woocommerce
                        if (handle === 'js-cookie') {
                            if ( ! confirm(wpacu_object.woo_js_cookie_unload_alert) ) {
                                return false;
                            }
                        }

                        // WooCommerce's "wc-cart-fragments" JS file
                        if (handle === 'wc-cart-fragments') {
                            if ( ! confirm(wpacu_object.woo_wc_cart_fragments_unload_alert) ) {
                                return false;
                            }
                        }

                        // Other JS files
                        if ((handle === 'backbone' || handle === 'underscore')) {
                            if (!confirm(wpacu_object.sensitive_library_unload_alert)) {
                                return false;
                            }
                        }
                    }

                    return true;
                },

                showHandleLoadExceptionArea: function (handleFor, handle) {
                    let $targetedLoadExceptionArea = $('div.wpacu_exception_options_area_wrap[data-' + handleFor + '-handle="' + handle + '"]');
                    $targetedLoadExceptionArea.parent('div').removeClass('wpacu_hide');
                    // Remove "disabled" attribute to any load exceptions checkboxes
                    $targetedLoadExceptionArea.find('input[type="checkbox"]')
                        .prop('disabled', false);
                },
                hideHandleLoadExceptionArea: function ($targetedAssetRow, handle, handleFor) {
                    // If it's NOT already unloaded (on page load)
                    // All bulk unloads are unchecked
                    // Then HIDE make exceptions area
                    if ( ! $targetedAssetRow.hasClass('wpacu_is_bulk_unloaded') ) {
                        if ( ! $targetedAssetRow.find('.wpacu_bulk_unload').is(':checked') ) {
                            let $targetedLoadExceptionArea = $('div.wpacu_exception_options_area_wrap[data-' + handleFor + '-handle="' + handle + '"]');
                            $targetedLoadExceptionArea.parent('div').addClass('wpacu_hide');
                            // Set "disabled" attribute any load exceptions checkboxes as they are irrelevant in this instance
                            $targetedLoadExceptionArea.find('input[type="checkbox"]').prop('disabled', true);
                        }
                    }
                },

                uncheckAllOtherBulkUnloadRules: function ($targetInput, includingUnloadViaRegEx) {
                    let wpacuToFind = '.wpacu_bulk_unload';

                    if (includingUnloadViaRegEx === false) {
                        wpacuToFind = '.wpacu_bulk_unload:not(.wpacu_unload_it_regex_checkbox)';
                    }

                    $targetInput.closest('tr').find(wpacuToFind).not($targetInput) // all except the target one
                        // uncheck it
                        .prop('checked', false)
                        // remove the "checked" style from the label
                        .parent('label').removeClass('wpacu_input_load_checked')
                        .removeClass('wpacu_unload_checked');
                },

                limitSubmittedFields: function () {
                    if (wpacu_object.plugin_slug === 'wp-asset-clean-up-pro') {
                        return $.fn.wpAssetCleanUpPro().limitSubmittedFields();
                    }

                    let preloadTargetInput = '[data-wpacu-input="preload"]',
                        wpacuListToCheck = [];

                    // Edit post/page area (e.g. /wp-admin/post.php?post=[POST_ID_HERE]&action=edit)
                    // OR edit taxonomy area (e.g. /wp-admin/term.php?taxonomy=category&tag_ID=63&post_type=post)
                    if ($('body.wp-admin form#post').length > 0 || $('body.wp-admin form#edittag').length > 0) {
                        if ($('#wpacu_unload_assets_area_loaded').length < 1) {
                            return; // the CSS/JS area is not loaded on edit post/page area, thus no reason to continue
                        }

                        return true; // leave it always to true as the edit post/page/taxonomy form needs to always submit (might be edited later on)
                    }

                    if ($(preloadTargetInput).length > 0) {
                        wpacuListToCheck.push(preloadTargetInput);
                    }

                    if (wpacuListToCheck.length > 0) {
                        $(wpacuListToCheck.join()).each(function () {
                            let $thisEl = $(this);

                            // Empty preload values explicitly clear saved rules; disabled previews must stay disabled.
                            if ($thisEl.is(preloadTargetInput)) {
                                return;
                            }

                            if ( ! $thisEl.val() ) {
                                $thisEl.prop('disabled', 'disabled');

                                setTimeout(function () {
                                    $thisEl.prop('disabled', false);
                                }, 2000); // restore them in case the user pressed "Preview Changes"
                            }
                        });
                    }

                    return true;
                },

                wpacuUrlsPointToDifferentLocations: function (requestedUrl, finalUrl) {
                    if (!requestedUrl || !finalUrl) {
                        return false;
                    }

                    let requestedUrlObject, finalUrlObject;

                    try {
                        requestedUrlObject = new URL(requestedUrl, window.location.origin);
                        finalUrlObject = new URL(finalUrl, window.location.origin);
                    } catch (e) {
                        return false;
                    }

                    const normalizeHost = function (host) {
                        host = String(host || '').toLowerCase();

                        return host.indexOf('www.') === 0 ? host.substring(4) : host;
                    };

                    if (normalizeHost(requestedUrlObject.hostname) !== normalizeHost(finalUrlObject.hostname)) {
                        return true;
                    }

                    const getEffectivePort = function (urlObject) {
                        if (urlObject.port) {
                            return parseInt(urlObject.port, 10);
                        }

                        return urlObject.protocol === 'https:' ? 443 : 80;
                    };

                    const usesDefaultPort = function (urlObject) {
                        if (!urlObject.port) {
                            return true;
                        }

                        const port = parseInt(urlObject.port, 10);

                        return (urlObject.protocol === 'http:' && port === 80)
                            || (urlObject.protocol === 'https:' && port === 443);
                    };

                    const requestedPort = getEffectivePort(requestedUrlObject);
                    const finalPort = getEffectivePort(finalUrlObject);

                    if (
                        requestedPort !== finalPort
                        && !(usesDefaultPort(requestedUrlObject) && usesDefaultPort(finalUrlObject))
                    ) {
                        return true;
                    }

                    const normalizePath = function (path) {
                        try {
                            path = decodeURIComponent(path || '/');
                        } catch (e) {
                            path = path || '/';
                        }

                        if (path.length > 1) {
                            path = path.replace(/\/+$/, '');
                        }

                        return path || '/';
                    };

                    if (normalizePath(requestedUrlObject.pathname) !== normalizePath(finalUrlObject.pathname)) {
                        return true;
                    }

                    const ignoredParams = [
                        wpacu_object.plugin_prefix + '_load',
                        'wpacu_time_r',
                        'wpacu_asset_list_challenge',
                        'wpacu_manage_dash',
                        'force_manage_dash'
                    ];

                    ignoredParams.forEach(function (paramName) {
                        requestedUrlObject.searchParams.delete(paramName);
                        finalUrlObject.searchParams.delete(paramName);
                    });

                    requestedUrlObject.searchParams.sort();
                    finalUrlObject.searchParams.sort();

                    return requestedUrlObject.searchParams.toString() !== finalUrlObject.searchParams.toString();
                },

                wpacuShowRedirectedFetchUrlReminder: function (redirectedFetchUrl) {
                    $('.wpacu-redirected-fetch-url-reminder').remove();

                    if (!redirectedFetchUrl || redirectedFetchUrl === wpacu_object.page_url) {
                        return;
                    }

                    const escapeHtml = function (value) {
                        return $('<div>').text(value).html();
                    };

                    const escapedUrl = escapeHtml(redirectedFetchUrl);
                    const reminderHtml =
                        '<div class="wpacu-redirected-fetch-url-reminder" style="margin-top: 10px;">'
                        + '<span class="dashicons dashicons-migrate"></span> <strong>' + escapeHtml(wpacu_object.redirected_fetch_final_url) + '</strong> '
                        + '<a target="_blank" href="' + escapedUrl + '"><span>' + escapedUrl + '</span></a>'
                        + '</div>';

                    const $slot = $('.wpacu-redirected-fetch-url-reminder-slot').first();

                    if ($slot.length > 0) {
                        $slot.html(reminderHtml);
                    }
                },

                wpacuShowRedirectedFetchNotice: function (requestedUrl, finalUrl) {
                    const escapeHtml = function (value) {
                        return $('<div>').text(value).html();
                    };

                    const escapeAttribute = function (value) {
                        return escapeHtml(value).replace(/"/g, '&quot;').replace(/'/g, '&#039;');
                    };

                    let canFetchRedirectedUrl = false;
                    let redirectedFetchUrl = finalUrl;
                    let redirectedUrlIsHomePage = false;

                    try {
                        const requestedUrlObject = new URL(requestedUrl, window.location.origin);
                        const finalUrlObject = new URL(finalUrl, window.location.origin);
                        const homeUrlObject = new URL(wpacu_object.home_url, window.location.origin);

                        [
                            wpacu_object.plugin_prefix + '_load',
                            'wpacu_time_r',
                            'wpacu_asset_list_challenge',
                            'wpacu_manage_dash',
                            'force_manage_dash'
                        ].forEach(function (paramName) {
                            finalUrlObject.searchParams.delete(paramName);
                        });

                        redirectedFetchUrl = finalUrlObject.toString();

                        canFetchRedirectedUrl =
                            (finalUrlObject.protocol === 'http:' || finalUrlObject.protocol === 'https:')
                            && requestedUrlObject.host.toLowerCase() === finalUrlObject.host.toLowerCase();

                        const normalizeHost = function (host) {
                            host = String(host || '').toLowerCase();

                            return host.indexOf('www.') === 0 ? host.substring(4) : host;
                        };

                        const normalizePath = function (path) {
                            try {
                                path = decodeURIComponent(path || '/');
                            } catch (e) {
                                path = path || '/';
                            }

                            if (path.length > 1) {
                                path = path.replace(/\/+$/, '');
                            }

                            return path || '/';
                        };

                        const homepageQueryStringsToIgnore = Array.isArray(wpacu_object.homepage_query_strings_to_ignore)
                            ? wpacu_object.homepage_query_strings_to_ignore
                            : [];

                        let finalUrlHasOnlyIgnoredHomepageQueryStrings = true;

                        finalUrlObject.searchParams.forEach(function (_value, paramName) {
                            if (homepageQueryStringsToIgnore.indexOf(paramName) === -1) {
                                finalUrlHasOnlyIgnoredHomepageQueryStrings = false;
                            }
                        });

                        redirectedUrlIsHomePage =
                            finalUrlHasOnlyIgnoredHomepageQueryStrings
                            && normalizeHost(finalUrlObject.host) === normalizeHost(homeUrlObject.host)
                            && normalizePath(finalUrlObject.pathname) === normalizePath(homeUrlObject.pathname);
                    } catch (e) {
                        canFetchRedirectedUrl = false;
                    }

                    const redirectedToHomePageFromDifferentContext =
                        canFetchRedirectedUrl
                        && redirectedUrlIsHomePage
                        && !wpacu_object.selected_context_is_homepage;

                    let redirectedUrlAction = '<p>' + escapeHtml(wpacu_object.redirected_fetch_external_url) + '</p>';

                    if (redirectedToHomePageFromDifferentContext) {
                        redirectedUrlAction = '<p>' + escapeHtml(wpacu_object.redirected_fetch_homepage_url) + '</p>';
                    } else if (canFetchRedirectedUrl) {
                        redirectedUrlAction =
                            '<p>' + escapeHtml(wpacu_object.redirected_fetch_suggestion) + '</p>'
                            + '<p><button type="button" class="button button-primary wpacu-manage-redirected-fetch-url"'
                            + ' data-wpacu-redirected-fetch-url="' + escapeAttribute(redirectedFetchUrl) + '">'
                            + escapeHtml(wpacu_object.redirected_fetch_button)
                            + '</button><span class="spinner" style="float: none; margin: 0 0 0 6px;"></span></p>'
                            + '<p><small>' + escapeHtml(wpacu_object.redirected_fetch_caution) + '</small></p>';
                    }

                    const output =
                        '<div class="wpacu-ajax-error" data-wpacu-ajax-error="1" data-wpacu-fetch-redirect-detected="1">'
                        + '<p><span class="dashicons dashicons-warning"></span> <strong>'
                        + escapeHtml(wpacu_object.redirected_fetch_title)
                        + '</strong></p>'
                        + '<p>' + escapeHtml(wpacu_object.redirected_fetch_message) + '</p>'
                        + '<p><strong>' + escapeHtml(wpacu_object.redirected_fetch_requested_url) + '</strong><br />'
                        + '<code>' + escapeHtml(requestedUrl) + '</code></p>'
                        + '<p><strong>' + escapeHtml(wpacu_object.redirected_fetch_final_url) + '</strong><br />'
                        + '<code>' + escapeHtml(redirectedFetchUrl) + '</code></p>'
                        + redirectedUrlAction
                        + '</div>';

                    $(metaBoxContent).html(output);

                    $('.wpacu_asset_row, .wpacu-page-options .wpacu-assets-collapsible-content')
                        .removeClass('wpacu_loading');

                    $('#wpacu-assets-reloading-in-edit-post-area').remove();
                },

                wpacuDirectFetchBlocks: function (contents, start, end, challenge) {
                    if (typeof contents !== 'string' || !/^[a-f0-9]{32}$/.test(challenge)) {
                        return '';
                    }

                    // Send only framed candidates for this scan. PHP verifies their signatures.
                    const prefix = start + challenge + '.';
                    return contents.split(prefix).slice(1).map(function (part) {
                        const endIndex = part.indexOf(end);
                        const frame = endIndex < 0 ? '' : part.slice(0, endIndex);
                        return /^[a-f0-9]{64}\.[A-Za-z0-9+/]+={0,2}$/.test(frame) ? prefix + frame + end : '';
                    }).join('');
                },

                wpacuShowDirectVerificationError: function () {
                    $(metaBoxContent).text(wpacu_object.direct_verification_error);
                    $('.wpacu_asset_row, .wpacu-page-options .wpacu-assets-collapsible-content').removeClass('wpacu_loading');
                    $('#wpacu-assets-reloading-in-edit-post-area').remove();
                },

                wpacuParseContentsForDirectCall: function (contents, statusCode, finalUrl, requestedFetchUrl, challenge) {
                    requestedFetchUrl = requestedFetchUrl || wpacu_object.page_url;

                    if (finalUrl && $.fn.wpAssetCleanUp().wpacuUrlsPointToDifferentLocations(requestedFetchUrl, finalUrl)) {
                        $.fn.wpAssetCleanUp().wpacuShowRedirectedFetchNotice(requestedFetchUrl, finalUrl);
                        return;
                    }

                    const manager = $.fn.wpAssetCleanUp();
                    const wpacuListE = manager.wpacuDirectFetchBlocks(contents, wpacu_object.start_del_e, wpacu_object.end_del_e, challenge);
                    const wpacuListH = manager.wpacuDirectFetchBlocks(contents, wpacu_object.start_del_h, wpacu_object.end_del_h, challenge);
                    if (!wpacuListE || !wpacuListH) {
                        manager.wpacuShowDirectVerificationError();
                        return;
                    }

                    let dataGetLoadedAssets = {
                        'action'            : wpacu_object.plugin_prefix + '_get_loaded_assets',
                        'wpacu_asset_list_challenge': challenge,
                        'wpacu_list_e'      : wpacuListE,
                        'wpacu_list_h'      : wpacuListH,
                        'page_url'          : wpacu_object.page_url,
                        'redirected_to_url' : requestedFetchUrl !== wpacu_object.page_url ? requestedFetchUrl : '',
                        'force_manage_dash' : wpacu_object.force_manage_dash,
                        'wpacu_nonce'       : wpacu_object.wpacu_ajax_get_loaded_assets_nonce,
                        'wpacu_time_r'      : new Date().getTime()
                    };

                    dataGetLoadedAssets = $.fn.wpAssetCleanUp().addExtraRequiredParamsToGetLoadedAssets(dataGetLoadedAssets);

                    $.post(wpacu_object.ajax_url, dataGetLoadedAssets, function (response) {
                        let $response = $('<div>').append(
                            $.parseHTML(String(response), document, true)
                        );

                        if ($response.find('[data-wpacu-ajax-error="1"]').length > 0) {
                            $(metaBoxContent).html(response);

                            $('.wpacu_asset_row, .wpacu-page-options .wpacu-assets-collapsible-content')
                                .removeClass('wpacu_loading');

                            return;
                        }

                        $(metaBoxContent).html(response);
                        $.fn.wpAssetCleanUp().wpacuShowRedirectedFetchUrlReminder(requestedFetchUrl);

                        const is404Response = Number(statusCode) === 404;

                        if (is404Response) {
                            if (wpacu_object.page_type === '404') {
                                $(metaBoxContent).prepend(
                                    '<p><span class="dashicons dashicons-yes"></span> '
                                    + wpacu_object.server_returned_404_not_found_in_404_tab
                                    + '</p><hr />'
                                );
                            } else {
                                $(metaBoxContent).prepend(
                                    '<p><span class="dashicons dashicons-warning"></span> '
                                    + wpacu_object.server_returned_404_not_found
                                    + '</p><hr />'
                                );
                            }
                        }

                        if ($('#wpacu_dash_assets_manager_form').length > 0) {
                            $('#wpacu-update-button-area .submit input').removeClass('hidden');
                        }

                        setTimeout(function () {
                            $.fn.wpAssetCleanUp().cssJsManagerActions();
                            $('.wpacu_asset_row, .wpacu-page-options .wpacu-assets-collapsible-content').removeClass('wpacu_loading'); // hide loading spinner after post is updated

                            $.fn.wpAssetCleanUpPro().wpacuTriggerChosenForTaxDd();
                            $.fn.wpAssetCleanUpPro().triggerForHardcodedAssets();

                            $.fn.wpAssetCleanUp().wpacuCheckSourcesFor404Errors();
                        }, 200);
                    });
                },

                wpacuRequestDirectAssetList: function (requestedFetchUrl, challenge) {
                    const dataDirect = { wpacu_asset_list_challenge: challenge };
                    dataDirect[wpacu_object.plugin_prefix + '_load'] = 1;
                    dataDirect['wpacu_time_r'] = new Date().getTime();

                    $.ajax({
                        method: 'GET',
                        url: requestedFetchUrl,
                        data: dataDirect,
                        xhrFields: { withCredentials: true }, // Ensures authentication cookies are sent
                        cache: false,
                        complete: function (xhr, textStatus) {
                            if (xhr.statusText === 'error') {
                                // Make exception for 404 errors as there could be plugin used such as "404page – your smart custom 404 error page"
                                if (xhr.status === 404) {
                                    $.fn.wpAssetCleanUp().wpacuParseContentsForDirectCall(xhr.responseText, xhr.status, xhr.responseURL, requestedFetchUrl, challenge);
                                    return;
                                }

                                // Strip any tags (Source: https://css-tricks.com/snippets/javascript/strip-html-tags-in-javascript/)
                                let errorTextOutput = xhr.responseText.replace(/(<([^>]+)>)/ig, '');

                                // htmlEntities() PHP equivalent: https://css-tricks.com/snippets/javascript/htmlentities-for-javascript/
                                try {
                                    errorTextOutput = String(errorTextOutput).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
                                } catch (e) {
                                    console.log(e);
                                }

                                let wpacuOutputError = wpacu_object.ajax_direct_fetch_error;
                                wpacuOutputError = wpacuOutputError.replace(/{wpacu_output}/, errorTextOutput);
                                wpacuOutputError = wpacuOutputError.replace(/{wpacu_status_code_error}/, xhr.status);

                                $(metaBoxContent).html(wpacuOutputError);
                            }
                        }
                    }).done(function (contents, _textStatus, jqXHR) {
                        // "Step 1" (Fetch the assets from the home page) is now completed
                        $('#wpacu-fetch-list-step-1-wrap').addClass('wpacu-completed');
                        $('#wpacu-fetch-list-step-1-status').html($('#wpacu-list-step-completed-status').html());

                        // "Step 2" is in progress, mark it as such
                        $('#wpacu-fetch-list-step-2-status').html($('#wpacu-list-step-default-status').html());

                        $.fn.wpAssetCleanUp().wpacuParseContentsForDirectCall(contents, jqXHR.status, jqXHR.responseURL, requestedFetchUrl, challenge);
                    });
                },

                wpacuAjaxGetAssetsArea: function (forceFetch, requestedFetchUrl) {
                    // A confirmed redirect changes only the URL used to collect assets.
                    // The selected post/archive context is still sent separately with the AJAX request.
                    requestedFetchUrl = requestedFetchUrl || wpacu_object.page_url;

                    // Do not make any AJAX call unless force fetch is enabled
                    if (!forceFetch && !$('#wpacu_ajax_fetch_assets_list_dashboard_view').length) {
                        return false;
                    }

                    // Was "Do not load Asset CleanUp Pro on this page (this will disable any functionality of the plugin)" ticked?
                    // Do not load any list! Instead, make an AJAX call to load the restricted area mentioning that the restriction took effect

                    let pageOptionNoPluginLoadTarget = '#wpacu_page_options_no_wpacu_load';
                    if ($(pageOptionNoPluginLoadTarget).length > 0 && $(pageOptionNoPluginLoadTarget).prop('checked')) {
                        let dataLoadPageRestrictedArea = {
                            'action'      : wpacu_object.plugin_prefix + '_load_page_restricted_area',
                            'post_id'     : wpacu_object.post_id,
                            'page_type'   : wpacu_object.page_type,
                            'wpacu_nonce' : wpacu_object.wpacu_ajax_load_page_restricted_area_nonce,
                            'wpacu_time_r'      : new Date().getTime()
                        };

                        $.post(wpacu_object.ajax_url, dataLoadPageRestrictedArea, function (response) {
                            if (!response) {
                                return false;
                            }

                            $(metaBoxContent).html(response);

                            $('.wpacu_asset_row, .wpacu-page-options .wpacu-assets-collapsible-content').removeClass('wpacu_loading'); // hide loading spinner after post is updated
                            $('#wpacu-assets-reloading-in-edit-post-area').remove();
                        });

                        return;
                    }

                    const manager = $.fn.wpAssetCleanUp();
                    function startDirectFetch(result) {
                        if (!result || result.success !== true || typeof result.data !== 'string' || !/^[a-f0-9]{32}$/.test(result.data)) {
                            manager.wpacuShowDirectVerificationError();
                            return;
                        }
                        manager.wpacuRequestDirectAssetList(requestedFetchUrl, result.data);
                    }

                    if (wpacu_object.dom_get_type === 'direct') {
                        const prepare = manager.addExtraRequiredParamsToGetLoadedAssets({
                            action: wpacu_object.plugin_prefix + '_get_loaded_assets',
                            wpacu_prepare_direct: 'direct',
                            page_url: wpacu_object.page_url,
                            redirected_to_url: requestedFetchUrl !== wpacu_object.page_url ? requestedFetchUrl : '',
                            force_manage_dash: wpacu_object.force_manage_dash,
                            wpacu_nonce: wpacu_object.wpacu_ajax_get_loaded_assets_nonce
                        });
                        $.post(wpacu_object.ajax_url, prepare, function (result) {
                            if (result && result.success === true && result.data === 'wp_remote_post') {
                                wpacu_object.dom_get_type = 'wp_remote_post';
                                manager.wpacuAjaxGetAssetsArea(true, requestedFetchUrl);
                                return;
                            }
                            startDirectFetch(result);
                        }, 'json').fail(manager.wpacuShowDirectVerificationError);
                    } else if (wpacu_object.dom_get_type === 'wp_remote_post') {
                        let dataGetLoadedAssets = {
                            'action':             wpacu_object.plugin_prefix + '_get_loaded_assets',
                            // A post can become private while the editor stays open.
                            'wpacu_prepare_direct': 'wp_remote_post',
                            'page_url':           wpacu_object.page_url,
                            'redirected_to_url':  requestedFetchUrl !== wpacu_object.page_url ? requestedFetchUrl : '',
                            'force_manage_dash':  wpacu_object.force_manage_dash,
                            'wpacu_nonce':        wpacu_object.wpacu_ajax_get_loaded_assets_nonce,
                            'wpacu_time_r':       new Date().getTime()
                        };

                        dataGetLoadedAssets = $.fn.wpAssetCleanUp().addExtraRequiredParamsToGetLoadedAssets(dataGetLoadedAssets);

                        $.post(wpacu_object.ajax_url, dataGetLoadedAssets, function (response) {
                            if (typeof response !== 'string') {
                                startDirectFetch(response);
                                return;
                            }
                            if (!response) {
                                return false;
                            }

                            let $response = $('<div>').append(
                                $.parseHTML(String(response), document, true)
                            );

                            if ($response.find('[data-wpacu-ajax-error="1"]').length > 0) {
                                $(metaBoxContent).html(response);

                                $('.wpacu_asset_row, .wpacu-page-options .wpacu-assets-collapsible-content')
                                    .removeClass('wpacu_loading');

                                $('#wpacu-assets-reloading-in-edit-post-area').remove();
                                return;
                            }

                            $(metaBoxContent).html(response);
                            $.fn.wpAssetCleanUp().wpacuShowRedirectedFetchUrlReminder(requestedFetchUrl);

                            const is404Response = $(metaBoxContent).find('#wpacu_is_404_wp_remote_post_response').attr('value') === '1';
    
                            if (is404Response) {
                                if (wpacu_object.page_type === '404') {
                                    $(metaBoxContent).prepend(
                                        '<p><span class="dashicons dashicons-yes"></span> '
                                            + wpacu_object.server_returned_404_not_found_in_404_tab
                                        + '</p><hr />'
                                    );
                                } else {
                                    $(metaBoxContent).prepend(
                                        '<p><span class="dashicons dashicons-warning"></span> '
                                            + wpacu_object.server_returned_404_not_found
                                        + '</p><hr />'
                                    );
                                }
                            }

                            if ($('#wpacu_dash_assets_manager_form').length > 0) {
                                $('#wpacu-update-button-area .submit input').removeClass('hidden');
                            }

                            setTimeout(function () {
                                $.fn.wpAssetCleanUp().cssJsManagerActions();

                                if ($('#wpacu-assets-reloading-in-edit-post-area').length > 0) {
                                    $('#wpacu-assets-reloading-in-edit-post-area').remove();
                                }

                                $.fn.wpAssetCleanUpPro().wpacuTriggerChosenForTaxDd();
                                $.fn.wpAssetCleanUpPro().triggerForHardcodedAssets();

                                $.fn.wpAssetCleanUp().wpacuCheckSourcesFor404Errors();
                            }, 200);
                        });
                    }
                },

                wpacuParseResultsForHarcodedAssets: function (contents, challenge) {
                    const $wrap = $('#wpacu-assets-collapsible-wrap-hardcoded-list');
                    const showError = function () {
                        // Keep the hidden inputs that preserve existing rules if the fetch fails.
                        $wrap.find('> .wpacu-assets-collapsible-content > div').first().text(wpacu_object.direct_verification_error);
                    };
                    const wpacuListH = $.fn.wpAssetCleanUp().wpacuDirectFetchBlocks(contents, wpacu_object.start_del_h, wpacu_object.end_del_h, challenge);
                    if (!wpacuListH) {
                        showError();
                        return;
                    }

                    let wpacuSettings = $('#wpacu-assets-collapsible-wrap-hardcoded-list').attr('data-wpacu-settings-frontend');

                    let dataGetLoadedHardcodedAssets = {
                        'action'          : wpacu_object.plugin_prefix + '_print_loaded_hardcoded_assets',
                        'wpacu_list_h'    : wpacuListH,
                        'wpacu_asset_list_challenge': challenge,
                        'wpacu_settings'  : wpacuSettings, // includes $data values as well (with rules) to pass to the hardcoded list
                        'wpacu_time_r'    : new Date().getTime(),
                        'wpacu_nonce'     : wpacu_object.wpacu_print_loaded_hardcoded_assets_nonce
                    };

                    dataGetLoadedHardcodedAssets = $.fn.wpAssetCleanUp().addExtraRequiredParamsToGetLoadedAssets(dataGetLoadedHardcodedAssets);

                    if ($.fn.wpAssetCleanUp().getParameterByName('wpacu_ignore_no_load_option') !== null) {
                        dataGetLoadedHardcodedAssets['wpacu_ignore_no_load_option'] = 1;
                    }

                    $.post(wpacu_object.ajax_url, dataGetLoadedHardcodedAssets, function (response) {
                        let $mainJQuerySelector = '#wpacu-assets-collapsible-wrap-hardcoded-list';

                        let responseJson;
                        try {
                            responseJson = typeof response === 'string' ? JSON.parse(response) : response;
                        } catch (e) {
                            showError();
                            return;
                        }

                        if (!responseJson || typeof responseJson.output !== 'string') {
                            showError();
                            return;
                        }

                        $('[data-wpacu-external-srcs-ref]').attr('data-wpacu-external-srcs-ref', responseJson.external_srcs_ref);

                        $.fn.wpAssetCleanUp().wpacuCheckSourcesFor404Errors();

                        $($mainJQuerySelector).find('> .wpacu-assets-collapsible-content').html(responseJson.output);
                        $($mainJQuerySelector).find('a.wpacu-assets-collapsible').append(responseJson.after_hardcoded_title);

                        $.fn.wpAssetCleanUpPro().wpacuTriggerChosenForTaxDd();
                        $.fn.wpAssetCleanUpPro().triggerForHardcodedAssets();
                    }).fail(showError);
                },

                wpacuCheckSourcesFor404Errors: function () {
                    let targetExternalSrcsRefAttr = 'data-wpacu-external-srcs-ref';

                    if ($('[' + targetExternalSrcsRefAttr + ']').length < 1) {
                        return;
                    }

                    let externalSrcsRef = $('[' + targetExternalSrcsRefAttr + ']').attr(targetExternalSrcsRefAttr);

                    if (externalSrcsRef) {
                        $.post(wpacu_object.ajax_url, {
                            'action': wpacu_object.plugin_prefix + '_check_external_urls_for_status_code',
                            'wpacu_nonce': wpacu_object.wpacu_ajax_check_external_urls_nonce,
                            'wpacu_external_srcs_ref': externalSrcsRef
                        }, function (response) {
                            let urlsList = (typeof response === 'string') ? $.parseJSON(response) : response;

                            if (! Array.isArray(urlsList)) {
                                return;
                            }

                            $.each(urlsList, function (index, sourceToHi) {
                                $('[data-wpacu-external-source="' + sourceToHi + '"]')
                                    .css({'color': '#cc0000'})
                                    .parent('div')
                                    .find('[data-wpacu-external-source-status]')
                                    .html('<small>* <em style="font-weight: 600;">' + wpacu_object.source_load_error_msg + '</em></small>');
                            });
                        });
                    }

                    },

                wpacuBytesToSize: function (bytes) {
                    /**
                     * Inspired from: https://web.archive.org/web/20120507054320/http://codeaid.net/javascript/convert-size-in-bytes-to-human-readable-format-(javascript)
                     * Bytes to KB
                     */
                    if (bytes === 0) {
                        return 'N/A';
                    }

                    return (bytes / 1024).toFixed(4) + ' KB';
                },

                wpacuAjaxUpdateKeepTheGroupsState: function (newState, btnIdClicked) {
                    let $stateArea = $('#wpacu-assets-groups-change-state-area'),
                        dataCurrentState = $stateArea.attr('data-wpacu-groups-current-state'),
                        requestSucceeded = false;

                    if (dataCurrentState === newState) {
                        $('#' + btnIdClicked).prop('disabled', false);

                        if (typeof window.wpacuRefreshAssetGroupActions === 'function') {
                            window.wpacuRefreshAssetGroupActions();
                        }

                        return;
                    }

                    $stateArea.attr('data-wpacu-groups-saving', '1');
                    $('#' + btnIdClicked).attr('aria-busy', 'true');

                    if (typeof window.wpacuRefreshAssetGroupActions === 'function') {
                        window.wpacuRefreshAssetGroupActions();
                    }

                    let dataUpdateSetting = {
                        'action'                       : wpacu_object.plugin_prefix + '_update_settings',
                        'wpacu_nonce'                  : wpacu_object.wpacu_update_specific_settings_nonce,
                        'wpacu_update_keep_the_groups' : 'yes',
                        'wpacu_keep_the_groups_state'  : newState, // "expanded" or "contracted"
                        'wpacu_time_r'                 : new Date().getTime() // avoid any caching
                    };

                    $.ajax({
                        url: wpacu_object.ajax_url,
                        method: 'POST',
                        data: dataUpdateSetting,
                        dataType: 'text',
                        timeout: 15000
                    }).done(function (response) {
                        requestSucceeded = String(response || '').trim() === 'done';

                        if (requestSucceeded) {
                            $stateArea.attr('data-wpacu-groups-current-state', newState);
                        }
                    }).fail(function (jqXHR, textStatus) {
                        console.warn('Asset CleanUp: the asset-group state could not be saved (' + textStatus + ').');
                    }).always(function () {
                        if ( ! requestSucceeded) {
                            if (dataCurrentState === 'contracted' && typeof window.wpacuContractAllMainAreas === 'function') {
                                window.wpacuContractAllMainAreas();
                            } else if (typeof window.wpacuExpandAllMainAreas === 'function') {
                                window.wpacuExpandAllMainAreas();
                            }
                        }

                        $('#' + btnIdClicked).prop('disabled', false).removeAttr('aria-busy');
                        $stateArea.removeAttr('data-wpacu-groups-saving');

                        if (typeof window.wpacuRefreshAssetGroupActions === 'function') {
                            window.wpacuRefreshAssetGroupActions();
                        }
                    });
                },

                wpacuAjaxUpdateKeepTheAssetRowState: function (newState, handle, handleFor, $currentElement) {
                    let dataUpdateSetting = {
                            'action'                       : wpacu_object.plugin_prefix + '_update_asset_row_state',
                            'wpacu_update_asset_row_state' : 'yes',
                            'wpacu_asset_row_state'        : newState, // "expanded" or "contracted"
                            'wpacu_handle'                 : handle,
                            'wpacu_handle_for'             : handleFor,
                            'wpacu_time_r'                 : new Date().getTime(), // avoid any caching
                            'wpacu_nonce'                  : wpacu_object.wpacu_update_asset_row_state_nonce
                        },
                        $assetCell = $currentElement.closest('td[data-wpacu-row-status]'),
                        previousState = (newState === 'expanded') ? 'contracted' : 'expanded',
                        requestSucceeded = false;

                    $currentElement.addClass('wpacu_hide');

                    $.ajax({
                        url: wpacu_object.ajax_url,
                        method: 'POST',
                        data: dataUpdateSetting,
                        dataType: 'json',
                        timeout: 15000
                    }).done(function (response) {
                        requestSucceeded = Boolean(response && response.success === true);
                    }).fail(function (jqXHR, textStatus) {
                        console.warn('Asset CleanUp: the asset row state could not be saved (' + textStatus + ').');
                    }).always(function () {
                        if ( ! requestSucceeded) {
                            $assetCell.attr('data-wpacu-row-status', previousState);

                            if (previousState === 'contracted') {
                                $assetCell.find('.wpacu_handle_row_expanded_area').addClass('wpacu_hide');
                                $currentElement.find('span').removeClass('dashicons-minus').addClass('dashicons-plus');
                            } else {
                                $assetCell.find('.wpacu_handle_row_expanded_area').removeClass('wpacu_hide');
                                $currentElement.find('span').removeClass('dashicons-plus').addClass('dashicons-minus');
                            }
                        }

                        $currentElement.removeClass('wpacu_hide');
                    });
                },

                // This triggers when all asset rows from an area are expanded or contracted.
                wpacuAjaxUpdateAllAreaAssetsRowState: function (newState, handles, $areaWrap, previousAreaAssetStates) {
                    let dataUpdateSetting = {
                            'action'                             : wpacu_object.plugin_prefix + '_area_update_assets_row_state',
                            'wpacu_area_update_assets_row_state' : 'yes',
                            'wpacu_area_assets_row_state'        : newState, // "expanded" or "contracted"
                            'wpacu_area_handles'                 : handles,
                            'wpacu_time_r'                       : new Date().getTime(), // avoid any caching
                            'wpacu_nonce'                        : wpacu_object.wpacu_area_update_assets_row_state_nonce
                        },
                        requestSucceeded = false;

                    $areaWrap.find('.wpacu_handle_row_expand_contract').addClass('wpacu_hide');

                    $.ajax({
                        url: wpacu_object.ajax_url,
                        method: 'POST',
                        data: dataUpdateSetting,
                        dataType: 'json',
                        timeout: 15000
                    }).done(function (response) {
                        requestSucceeded = Boolean(response && response.success === true);
                    }).fail(function (jqXHR, textStatus) {
                        console.warn('Asset CleanUp: the asset-area state could not be saved (' + textStatus + ').');
                    }).always(function () {
                        if ( ! requestSucceeded) {
                            $.each(previousAreaAssetStates || [], function (index, previousRowState) {
                                if ( ! previousRowState || ! previousRowState.element) {
                                    return;
                                }

                                let $assetCell = $(previousRowState.element),
                                    $toggle = $assetCell.find('.wpacu_handle_row_expand_contract');

                                $assetCell.attr('data-wpacu-row-status', previousRowState.state);

                                if (previousRowState.state === 'contracted') {
                                    $assetCell.find('.wpacu_handle_row_expanded_area').addClass('wpacu_hide');
                                    $toggle.find('span').removeClass('dashicons-minus').addClass('dashicons-plus');
                                } else {
                                    $assetCell.find('.wpacu_handle_row_expanded_area').removeClass('wpacu_hide');
                                    $toggle.find('span').removeClass('dashicons-plus').addClass('dashicons-minus');
                                }
                            });
                        }

                        $areaWrap.find('.wpacu_handle_row_expand_contract').removeClass('wpacu_hide');
                    });
                },

                wpacuTriggerAdjustTextAreaHeightAllTextareas: function () {
                    // We use the "data-wpacu-adapt-height" attribute as a marker
                    let wpacuTextAreas = [].slice.call(document.querySelectorAll('textarea[data-wpacu-adapt-height="1"]'));

                    // Iterate through all the textareas on the page
                    wpacuTextAreas.forEach(function (el) {
                        // we need box-sizing: border-box, if the textarea has padding
                        el.style.boxSizing = el.style.mozBoxSizing = 'border-box';

                        // we don't need any scrollbars, do we? :)
                        el.style.overflowY = 'hidden';

                        // the minimum height initiated through the "rows" attribute
                        let minHeight = el.scrollHeight;

                        el.addEventListener('input', function () {
                            $.fn.wpAssetCleanUp().wpacuAdjustTextareaHeight(el, minHeight);
                        });

                        // we have to readjust when window size changes (e.g. orientation change)
                        window.addEventListener('resize', function () {
                            $.fn.wpAssetCleanUp().wpacuAdjustTextareaHeight(el, minHeight);
                        });

                        // we adjust height to the initial content
                        $.fn.wpAssetCleanUp().wpacuAdjustTextareaHeight(el, minHeight);
                    });
                },

                wpacuAdjustTextareaHeight: function (el, minHeight) {
                    if (! el || ! el.offsetParent) {
                        return;
                    }

                    /* Original Source: http://bdadam.com/blog/automatically-adapting-the-height-textarea.html */
                    // compute the height difference which is caused by border and outline
                    let computedStyle = window.getComputedStyle(el);

                    let outerHeight = parseInt(computedStyle.height, 10);
                    let diff = outerHeight - el.clientHeight;

                    let lineHeight = parseInt(computedStyle.lineHeight, 10);

                    if (isNaN(lineHeight)) {
                        lineHeight = 18;
                    }

                    // Reset height so it can shrink
                    el.style.height = '0';

                    // Add one extra line after the actual content
                    let newHeight = el.scrollHeight + diff + lineHeight;

                    el.style.height = Math.max(minHeight, newHeight) + 'px';
                }
            }
        }
    })(jQuery);

    jQuery(document).ready(function ($) {
        /*
        * [START] "Settings" (menu)
         */
        $.fn.wpAssetCleanUpSettingsArea = function () {
            return {
                actions: function () {
                    /*
                    * Settings: A link is clicked that should trigger a vertical menu link from the plugin
                     */
                    $(document).on('click', 'a[data-wpacu-vertical-link-target]', function (e) {
                        // Keep normal new-tab navigation and the URL fallback when a target is absent.
                        if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || (e.which && e.which !== 1)) {
                            return;
                        }
                        var target = document.getElementById($(this).attr('data-wpacu-vertical-link-target'));
                        var subTabId = $(this).attr('data-wpacu-sub-tab-target');
                        var subTab = subTabId ? document.getElementById(subTabId + '-tab-item') : null;
                        if (!target || (subTabId && (!subTab || !target.contains(subTab)))) {
                            return;
                        }
                        e.preventDefault();
                        $.fn.wpAssetCleanUpSettingsArea().tabOpenSettingsArea(e, target.id);
                        if (subTab) {
                            $(subTab).prop('checked', true).trigger('click');
                            var label = document.querySelector('label[for="' + subTab.id + '"]');
                            if (label) {
                                label.setAttribute('tabindex', '-1');
                                label.focus({preventScroll: true});
                                label.scrollIntoView({block: 'center'});
                            }
                        }
                    });

                    /*
                     * A vertical tab is clicked
                     */
                    $(document).on('click', 'a[data-wpacu-settings-tab-key]', function (e) {
                        e.preventDefault();
                        $.fn.wpAssetCleanUpSettingsArea().tabOpenSettingsArea(e, $(this).attr('data-wpacu-settings-tab-key'));
                    });

                    $(document).on('click', 'input[type="checkbox"]#wpacu_disable_rss_feed', function () {
                        if ($(this).is(':checked')) {
                            $('#wpacu_remove_main_feed_link, #wpacu_remove_comment_feed_link').prop('checked', true);
                        } else {
                            $('#wpacu_remove_main_feed_link, #wpacu_remove_comment_feed_link').prop('checked', false);
                        }
                    });

                    /*
                    * Settings: Sub-tab within tab clicked
                    */
                    $(document).on('click', 'input.wpacu-nav-input-sub-tab-area', function (e) {
                        if ($(this).closest('.wpacu-sub-tabs-wrap').hasClass('wpacu-tabs-not-ready')) {
                            e.preventDefault();
                            return false;
                        }

                        $('.wpacu-sub-tabs-item').removeClass('wpacu-visible');

                        if ($(this).is(':checked')) {
                            let refId = $(this).attr('id');
                            $('#' + refId + '-area').addClass('wpacu-visible');

                            let $mainTabArea = $(this).parent('.wpacu-sub-tabs-wrap').parents('.wpacu-settings-tab-content');
                            let mainTabAreaId = $mainTabArea.attr('id');

                            $.fn.wpAssetCleanUpSettingsArea().updateUriParamWithTabArea(mainTabAreaId);
                            $.fn.wpAssetCleanUpSettingsArea().updateUriParamWithSubTabArea($(this).val());

                            setTimeout(function () {
                                $.fn.wpAssetCleanUp().wpacuTriggerAdjustTextAreaHeightAllTextareas();
                            }, 0);
                        }
                    });

                    $('.wpacu-sub-tabs-wrap').removeClass('wpacu-tabs-not-ready');

                    /* [Start] Enable/Disable Status circles */
                    $(document).on('click', 'input[id$="_enable"], input[id$="_enabled"]', function () {
                        var $input = $(this);
                        var inputId = $input.attr('id');

                        // Safety check
                        if ( ! inputId ) {
                            return;
                        }

                        var $linkedElements = $('[data-linked-to="' + inputId + '"]');

                        // Nothing linked? Stop here
                        if (!$linkedElements.length) {
                            return;
                        }

                        var $statusCircle = $linkedElements.find('.wpacu-circle-status');

                        if (!$statusCircle.length) {
                            return;
                        }

                        $statusCircle
                            .toggleClass('wpacu-on', $input.prop('checked'))
                            .toggleClass('wpacu-off', !$input.prop('checked'));
                    });
                    /* [End] Enable/Disable Status circles */

                    /* [Start] Inline Stylesheet (.css) Files Smaller Than (x) KB */
                    $(document).on('click', '#wpacu_inline_css_files_below_size_checkbox', function () {
                        // The checkbox is not 'checked' and it was clicked
                        if ($(this).is(':checked')) {
                            $('#wpacu_inline_css_files_enable').prop('checked', true).trigger('tick');
                        } else {
                            if ($('#wpacu_inline_css_files_list').val() === '') {
                                $('#wpacu_inline_css_files_enable').prop('checked', false).trigger('tick');
                            }
                        }
                    });
                    /* [End] Inline Stylesheet (.css) Files Smaller Than (x) KB */

                    /* [Start] Inline JavaScript (.js) Files Smaller Than (x) KB */
                    $(document).on('click', '#wpacu_inline_js_files_below_size_checkbox', function () {
                        // The checkbox is not 'checked' and it was clicked
                        if ($(this).is(':checked')) {
                            if (!confirm(wpacu_object.inline_auto_js_files_confirm_msg)) {
                                return false;
                            }

                            $('#wpacu_inline_js_files_enable').prop('checked', true).trigger('tick');
                        } else {
                            if ($('#wpacu_inline_js_files_list').val() === '') {
                                $('#wpacu_inline_js_files_enable').prop('checked', false).trigger('tick');
                            }
                        }
                    });
                    /* [End] Inline JavaScript (.js) Files Smaller Than (x) KB */

                    // "Manage in the Dashboard?" Clicked
                    $(document).on('click', '#wpacu_dashboard', function () {
                        if ($(this).prop('checked')) {
                            $('#wpacu-settings-assets-retrieval-mode, .wpacu-cssjs-embedded-manager').show();
                            } else {
                            $('#wpacu-settings-assets-retrieval-mode, .wpacu-cssjs-embedded-manager').hide();
                            }
                    });

                    // "Manage in the Dashboard?" radio selection
                    $(document).on('change', '.wpacu-dom-get-type-selection', function () {
                        if ($(this).is(':checked')) {
                            $('.wpacu-dom-get-type-info').hide();
                            $('#' + $(this).attr('data-target')).fadeIn('fast');
                        }
                    });

                    // "Manage in the Front-end?" Clicked
                    $(document).on('click', '#wpacu_frontend', function () {
                        if ($(this).prop('checked')) {
                            $('#wpacu-settings-frontend-exceptions').show();
                        } else {
                            $('#wpacu-settings-frontend-exceptions').hide();
                        }
                    });

                    // Google Fonts: Load Optimizer (render-blocking or asynchronous)
                    $(document).on('change', '.google_fonts_combine_type', function () {
                        $('.wpacu_google_fonts_combine_type_area').hide();

                        if ($(this).val() === 'async') {
                            $('#wpacu_google_fonts_combine_type_async_info_area').fadeIn();
                        } else if ($(this).val() === 'async_preload') {
                            $('#wpacu_google_fonts_combine_type_async_preload_info_area').fadeIn();
                        } else {
                            $('#wpacu_google_fonts_combine_type_rb_info_area').fadeIn();
                        }
                    });

                    if (  $('#wpacu-allow-manage-assets-to-select-list-area').length > 0 &&
                        ! $('#wpacu-allow-manage-assets-to-select-list-area').hasClass('wpacu_hide') &&
                        $('#wpacu-allow-manage-assets-to-select-list').hasClass('wpacu_chosen_can_be_later_enabled')
                    ) {
                        setTimeout(function () {
                            window.wpacuInitChosen(jQuery('#wpacu-allow-manage-assets-to-select-list'));
                        }, 200);
                    }

                    $('#wpacu-allow-manage-assets-to-select').on('click change', function () {
                        if ($(this).val() === 'chosen') {
                            $('#wpacu-allow-manage-assets-to-select-list-area').removeClass('wpacu_hide');
                            setTimeout(function () {
                                if (jQuery('#wpacu-allow-manage-assets-to-select-list').hasClass('wpacu_chosen_can_be_later_enabled')) {
                                    window.wpacuInitChosen(jQuery('#wpacu-allow-manage-assets-to-select-list'));
                                }
                            }, 200);
                        } else {
                            $('#wpacu-allow-manage-assets-to-select-list-area').addClass('wpacu_hide');
                        }
                    });

                    $('#wpacu_assets_list_layout').on('click change', function () {
                        if ($(this).val() === 'by-location') {
                            $('#wpacu-assets-list-by-location-selected').fadeIn('fast');
                        } else {
                            $('#wpacu-assets-list-by-location-selected').fadeOut('fast');
                        }
                    });

                    $('#wpacu_disable_jquery_migrate').on('click', function () {
                        // It was checked and the user unchecked it
                        if ( ! $(this).is(':checked') ) {
                            return true;
                        }

                        // It was unchecked and the user checked it, needs confirmation
                        // Otherwise, it would be reversed as not checked
                        if ($(this).is(':checked') && confirm(wpacu_object.jquery_migration_disable_confirm_msg)) {
                            return true;
                        } else {
                            // Not confirmed?
                            $(this).prop('checked', false);
                            return false;
                        }
                    });

                    $('#wpacu_disable_comment_reply').on('click', function () {
                        // It was checked and the user unchecked it
                        if ( ! $(this).is(':checked') ) {
                            return true;
                        }

                        // It was unchecked and the user checked it, needs confirmation
                        // Otherwise, it would be reversed as not checked
                        if ($(this).is(':checked') && confirm(wpacu_object.comment_reply_disable_confirm_msg)) {
                            return true;
                        } else {
                            // Not confirmed?
                            $(this).prop('checked', false);
                            return false;
                        }
                    });

                    // "Settings" - When an option is enabled/disabled
                    $(document).on('click change tick', '[data-target-opacity]', function () {
                        var targetSelector = $(this).attr('data-target-opacity');

                        $(targetSelector).css({
                            'opacity': $(this).prop('checked') ? 1 : 0.4
                        });
                    });

                    $('#wpacu-show-assets-meta-box-checkbox').on('change', function () {
                        window.wpacuAnimateSettingsPanel($('#wpacu-show-assets-enabled-area'), this.checked);
                        window.wpacuAnimateSettingsPanel($('#wpacu-show-assets-disabled-area'), !this.checked);
                    });

                    // "Combine JS Files" - "Select a combination method:"
                    $(document).on('change', '.wpacu-combine-loaded-js-level', function () {
                        if ($(this).is(':checked')) {
                            $('.wpacu_combine_loaded_js_level_area').removeClass('wpacu_active');
                            $('#' + $(this).attr('data-target')).addClass('wpacu_active');
                        }
                    });

                    $(document).on('click', '.wpacu-add-new-no-features-rule-row', function (e) {
                        e.preventDefault();

                        // Show the spinner
                        let $spinnerAfterLink = $(this).next('.wpacu-add-new-no-features-rule-row-loader');
                        $spinnerAfterLink.show();

                        $.post(wpacu_object.ajax_url, {
                            'action': wpacu_object.plugin_prefix + '_add_new_no_features_load_row',
                            'wpacu_nonce': wpacu_object.wpacu_add_new_no_features_load_row_nonce,
                            'wpacu_input_style': window.wpacuGetInputStyle(),
                            'wpacu_time_r': new Date().getTime()
                        }, function (newRowOutput) {
                            $('#wpacu-prevent-feature-rule-areas-wrap').append(newRowOutput);

                            let $lastNoFeatureAreaWithChosen = $('#wpacu-prevent-feature-rule-areas-wrap > .wpacu-prevent-feature-rule-area:last')
                                .find('.wpacu_chosen_can_be_later_enabled');

                            if ($lastNoFeatureAreaWithChosen.length > 0) {
                                window.wpacuInitChosen($lastNoFeatureAreaWithChosen);
                            }

                            // Hide the spinner
                            $spinnerAfterLink.hide();
                        });
                    });

                    $(document).on('click', '.wpacu-delete-no-features-rule-row', function (e) {
                        e.preventDefault();
                        let $lastNoFeatureArea = $(this).parent('.wpacu-prevent-feature-rule-area');
                        $lastNoFeatureArea.find(':input').prop('disabled', true);
                        $lastNoFeatureArea.remove();
                    });

                    // Submit button (Dashboard) is clicked
                    let settingSubmitBtn = '#wpacu-update-button-area input[type="submit"]';

                    // Show the loading spinner
                    $(document).on('submit', '#wpacu-settings-form, .wpacu_settings_form', function () {
                        $(settingSubmitBtn).attr('disabled', true);
                        $('#wpacu-updating-settings').addClass('wpacu-show').removeClass('wpacu-hide');
                    });

                    // Once the form is submitted, disable the submit button to prevent any double submission
                    // Settings & Homepage Buttons
                    $(document).on('submit', 'form#wpacu-settings-form, form#wpacu_dash_assets_manager_form', function () {
                        $(settingSubmitBtn).attr('disabled', true);
                        $('#wpacu-updating-settings').show();
                        return true;
                    });

                    // [START] AJAX user search (for plugin access)
                    // Enabled in "Settings" -> "Plugin Usage Preferences" -> "Plugin Access"
                    // when the site has too many non-administrator users for one full drop-down.
                    var $specificNonAdminUserSearchArea = $('[data-wpacu-specific-non-admin-user-search="1"]');

                    // Backward-compatible fallback for a build where the JavaScript master
                    // is compiled before the matching PHP template has been synchronized.
                    if ($specificNonAdminUserSearchArea.length < 1 && $('#wpacu-access-via-specific-users-dd-search').length > 0) {
                        $specificNonAdminUserSearchArea = $('#wpacu-area-option-give-access-specific-non-admin-users').first();
                    }

                    if ($specificNonAdminUserSearchArea.length > 0) {
                        var $enhancedUserSearchSelect = $('#wpacu-access-via-specific-users-dd-search');
                        var $nativeUserSearchInput = $('#wpacu-access-via-specific-users-native-search');
                        var $nativeUserSearchResults = $('#wpacu-access-via-specific-users-native-results');
                        var $nativeUserSearchResultsWrap = $('#wpacu-access-via-specific-users-native-results-wrap');
                        var $nativeUserSearchAddButton = $('#wpacu-access-via-specific-users-native-add');
                        var $userSearchStatus = $('#wpacu-access-via-specific-users-search-status');
                        var $userSearchingNotice = $('#wpacu-access-via-specific-user-searching-notice');
                        var $userAddingNotice = $('#wpacu-access-via-specific-user-adding-notice');
                        var useEnhancedUserSearch = window.wpacuUsesEnhancedInputs() && $enhancedUserSearchSelect.length > 0;
                        var minimumUserSearchLength = 2;
                        var userSearchTimer = null;
                        var userSearchRequest = null;
                        var latestUserSearchTerm = '';

                        function wpacuUserSearchMessage(objectKey, fallback) {
                            if (typeof wpacu_object !== 'undefined' && wpacu_object[objectKey]) {
                                return wpacu_object[objectKey];
                            }

                            return fallback;
                        }

                        function wpacuSetUserSearchStatus(message) {
                            if ($userSearchStatus.length > 0) {
                                $userSearchStatus.text(message || '');
                            }
                        }

                        function wpacuAbortNonAdminUserSearchRequest() {
                            if (userSearchRequest && typeof userSearchRequest.abort === 'function') {
                                var requestToAbort = userSearchRequest;
                                userSearchRequest = null;
                                requestToAbort.abort();
                            }
                        }

                        function wpacuGetSelectedNonAdminUserIds() {
                            var selectedUserIds = [];

                            $('[data-wpacu-non-admin-chosen-user-id]').each(function () {
                                selectedUserIds.push(String($(this).attr('data-wpacu-non-admin-chosen-user-id')));
                            });

                            return selectedUserIds;
                        }

                        function wpacuNormalizeNonAdminUserSearchResponse(response) {
                            if (response && response.success === true && response.data && $.isArray(response.data.results)) {
                                return response.data.results;
                            }

                            // Temporary compatibility with an older PHP endpoint that returns
                            // raw <option> elements instead of a WordPress JSON response.
                            if (typeof response === 'string') {
                                var results = [];
                                var $legacyOptions = $('<select>').html(response).find('option');

                                $legacyOptions.each(function () {
                                    var userId = parseInt($(this).val(), 10);

                                    if (userId) {
                                        results.push({
                                            id: userId,
                                            text: $(this).text()
                                        });
                                    }
                                });

                                return results;
                            }

                            return null;
                        }

                        function wpacuNormalizeAddNonAdminUserResponse(response) {
                            if (response && response.success === true && response.data && response.data.html) {
                                return String(response.data.html);
                            }

                            // Temporary compatibility with the previous raw-HTML add endpoint.
                            if (typeof response === 'string') {
                                var legacyHtml = $.trim(response);

                                if (legacyHtml && legacyHtml !== '0' && legacyHtml !== '-1') {
                                    return legacyHtml;
                                }
                            }

                            return '';
                        }

                        function wpacuBindEnhancedUserSearchInput() {
                            if ( ! useEnhancedUserSearch) {
                                return $();
                            }

                            window.wpacuInitChosen($enhancedUserSearchSelect);

                            var $chosenSearchInput = window.wpacuGetChosenSearchInput($enhancedUserSearchSelect);

                            $chosenSearchInput
                                .off('.wpacuNonAdminUserSearch')
                                .on('input.wpacuNonAdminUserSearch keyup.wpacuNonAdminUserSearch', function () {
                                    wpacuScheduleNonAdminUserSearch($(this).val());
                                });

                            return $chosenSearchInput;
                        }

                        function wpacuClearNonAdminUserSearchResults(preserveSearchTerm) {
                            if (useEnhancedUserSearch) {
                                $enhancedUserSearchSelect.empty().append($('<option>', { value: '' }));
                                window.wpacuRefreshChosen($enhancedUserSearchSelect);

                                var $chosenSearchInput = wpacuBindEnhancedUserSearchInput();

                                if (preserveSearchTerm) {
                                    $chosenSearchInput.val(latestUserSearchTerm);
                                }

                                return;
                            }

                            $nativeUserSearchResults.empty().prop('disabled', true);
                            $nativeUserSearchAddButton.prop('disabled', true);
                            $nativeUserSearchResultsWrap.addClass('wpacu_hide');
                        }

                        function wpacuRenderNonAdminUserSearchResults(results, searchTerm) {
                            var selectedUserIds = wpacuGetSelectedNonAdminUserIds();
                            var usableResults = [];

                            $.each(results || [], function (_index, result) {
                                if ( ! result || ! result.id || selectedUserIds.indexOf(String(result.id)) !== -1) {
                                    return;
                                }

                                usableResults.push(result);
                            });

                            if (useEnhancedUserSearch) {
                                $enhancedUserSearchSelect.empty().append($('<option>', { value: '' }));

                                $.each(usableResults, function (_index, result) {
                                    $enhancedUserSearchSelect.append(
                                        $('<option>', {
                                            value: String(result.id),
                                            text: String(result.text || '')
                                        })
                                    );
                                });

                                window.wpacuRefreshChosen($enhancedUserSearchSelect);
                                $enhancedUserSearchSelect.trigger('chosen:open');

                                var $chosenSearchInput = wpacuBindEnhancedUserSearchInput();
                                $chosenSearchInput.val(searchTerm).focus().trigger('keyup.chosen');
                            } else {
                                $nativeUserSearchResults.empty();

                                $.each(usableResults, function (_index, result) {
                                    $nativeUserSearchResults.append(
                                        $('<option>', {
                                            value: String(result.id),
                                            text: String(result.text || '')
                                        })
                                    );
                                });

                                if (usableResults.length > 0) {
                                    $nativeUserSearchResults
                                        .prop('disabled', false)
                                        .prop('selectedIndex', -1);
                                    $nativeUserSearchResultsWrap.removeClass('wpacu_hide');
                                    $nativeUserSearchAddButton.prop('disabled', true);
                                } else {
                                    $nativeUserSearchResults.prop('disabled', true);
                                    $nativeUserSearchResultsWrap.addClass('wpacu_hide');
                                    $nativeUserSearchAddButton.prop('disabled', true);
                                }
                            }

                            if (usableResults.length > 0) {
                                wpacuSetUserSearchStatus(
                                    wpacuUserSearchMessage('user_search_results_found', 'Matching users found: %d.')
                                        .replace('%d', usableResults.length)
                                );
                            } else {
                                wpacuSetUserSearchStatus(
                                    wpacuUserSearchMessage('user_search_no_results', 'No matching non-administrator users were found.')
                                );
                            }
                        }

                        function wpacuRequestNonAdminUserSearch(searchTerm) {
                            latestUserSearchTerm = $.trim(String(searchTerm || ''));

                            wpacuAbortNonAdminUserSearchRequest();

                            if (latestUserSearchTerm.length < minimumUserSearchLength) {
                                wpacuClearNonAdminUserSearchResults(true);
                                wpacuSetUserSearchStatus(
                                    latestUserSearchTerm.length > 0
                                        ? wpacuUserSearchMessage('user_search_min_characters', 'Type at least 2 characters to search.')
                                        : ''
                                );
                                $userSearchingNotice.addClass('wpacu_hide');
                                $specificNonAdminUserSearchArea.removeAttr('aria-busy');
                                return;
                            }

                            var requestedSearchTerm = latestUserSearchTerm;
                            wpacuClearNonAdminUserSearchResults(true);
                            wpacuSetUserSearchStatus('');
                            $userSearchingNotice.removeClass('wpacu_hide');
                            $specificNonAdminUserSearchArea.attr('aria-busy', 'true');

                            var userSearchRequestData = {
                                action: wpacu_object.plugin_prefix + '_search_non_admin_users_for_dd',
                                wpacu_query: requestedSearchTerm,
                                wpacu_exclude_user_ids: wpacuGetSelectedNonAdminUserIds(),
                                wpacu_time_r: new Date().getTime()
                            };

                            if (wpacu_object.wpacu_search_non_admin_users_for_dd_nonce) {
                                userSearchRequestData.wpacu_security = wpacu_object.wpacu_search_non_admin_users_for_dd_nonce;
                            }

                            var currentUserSearchRequest = $.ajax({
                                method: 'post',
                                url: wpacu_object.ajax_url,
                                data: userSearchRequestData,
                                cache: false
                            });

                            userSearchRequest = currentUserSearchRequest;

                            currentUserSearchRequest.done(function (response) {
                                if (requestedSearchTerm !== latestUserSearchTerm) {
                                    return;
                                }

                                var normalizedResults = wpacuNormalizeNonAdminUserSearchResponse(response);

                                if (normalizedResults === null) {
                                    wpacuClearNonAdminUserSearchResults(true);
                                    wpacuSetUserSearchStatus(
                                        wpacuUserSearchMessage('user_search_request_failed', 'The user search could not be completed. Please try again.')
                                    );
                                    return;
                                }

                                wpacuRenderNonAdminUserSearchResults(normalizedResults, requestedSearchTerm);
                            }).fail(function (_jqXhr, textStatus) {
                                if (textStatus === 'abort' || requestedSearchTerm !== latestUserSearchTerm) {
                                    return;
                                }

                                wpacuClearNonAdminUserSearchResults(true);
                                wpacuSetUserSearchStatus(
                                    wpacuUserSearchMessage('user_search_request_failed', 'The user search could not be completed. Please try again.')
                                );
                            }).always(function () {
                                if (userSearchRequest !== currentUserSearchRequest) {
                                    return;
                                }

                                $userSearchingNotice.addClass('wpacu_hide');
                                $specificNonAdminUserSearchArea.removeAttr('aria-busy');
                                userSearchRequest = null;
                            });
                        }

                        function wpacuScheduleNonAdminUserSearch(searchTerm) {
                            latestUserSearchTerm = $.trim(String(searchTerm || ''));
                            clearTimeout(userSearchTimer);

                            if (latestUserSearchTerm.length < minimumUserSearchLength) {
                                wpacuRequestNonAdminUserSearch(latestUserSearchTerm);
                                return;
                            }

                            userSearchTimer = setTimeout(function () {
                                wpacuRequestNonAdminUserSearch(latestUserSearchTerm);
                            }, 300);
                        }

                        function wpacuResetNonAdminUserSearch(focusSearchField) {
                            clearTimeout(userSearchTimer);
                            wpacuAbortNonAdminUserSearchRequest();
                            latestUserSearchTerm = '';
                            wpacuClearNonAdminUserSearchResults(false);
                            wpacuSetUserSearchStatus('');
                            $userSearchingNotice.addClass('wpacu_hide');
                            $specificNonAdminUserSearchArea.removeAttr('aria-busy');

                            if (useEnhancedUserSearch) {
                                var $chosenSearchInput = wpacuBindEnhancedUserSearchInput();
                                $chosenSearchInput.val('');

                                if (focusSearchField) {
                                    $chosenSearchInput.focus();
                                }
                            } else {
                                $nativeUserSearchInput.val('');

                                if (focusSearchField) {
                                    $nativeUserSearchInput.focus();
                                }
                            }
                        }

                        function wpacuSetAddNonAdminUserBusy(isBusy) {
                            $userAddingNotice.toggleClass('wpacu_hide', ! isBusy);
                            $specificNonAdminUserSearchArea.attr('aria-busy', isBusy ? 'true' : 'false');

                            if (useEnhancedUserSearch) {
                                $enhancedUserSearchSelect.prop('disabled', isBusy);
                                window.wpacuRefreshChosen($enhancedUserSearchSelect);
                            } else {
                                $nativeUserSearchInput.prop('disabled', isBusy);
                                $nativeUserSearchResults.prop('disabled', isBusy || $nativeUserSearchResults.find('option').length === 0);
                                $nativeUserSearchAddButton.prop('disabled', isBusy || ! $nativeUserSearchResults.val());
                            }
                        }

                        function wpacuAddNonAdminUserToAccessList(userId) {
                            userId = parseInt(userId, 10);

                            if ( ! userId) {
                                return;
                            }

                            if ($('[data-wpacu-non-admin-chosen-user-id="' + userId + '"]').length > 0) {
                                window.alert(
                                    wpacuUserSearchMessage('user_already_added', 'This non-administrator user is already in the access list.')
                                );
                                wpacuResetNonAdminUserSearch(true);
                                return;
                            }

                            clearTimeout(userSearchTimer);
                            wpacuAbortNonAdminUserSearchRequest();
                            $userSearchingNotice.addClass('wpacu_hide');
                            wpacuSetAddNonAdminUserBusy(true);

                            var addUserRequestData = {
                                action: wpacu_object.plugin_prefix + '_add_non_admin_users_to_chosen_list',
                                wpacu_user_id: userId,
                                wpacu_time_r: new Date().getTime()
                            };

                            if (wpacu_object.wpacu_search_non_admin_users_for_dd_nonce) {
                                addUserRequestData.wpacu_security = wpacu_object.wpacu_search_non_admin_users_for_dd_nonce;
                            }

                            $.ajax({
                                method: 'post',
                                url: wpacu_object.ajax_url,
                                data: addUserRequestData,
                                cache: false
                            }).done(function (response) {
                                var selectedUserHtml = wpacuNormalizeAddNonAdminUserResponse(response);

                                if ( ! selectedUserHtml) {
                                    var responseMessage = response && response.data && response.data.message
                                        ? response.data.message
                                        : wpacuUserSearchMessage('user_add_request_failed', 'The user could not be added. Please try again.');

                                    window.alert(responseMessage);
                                    return;
                                }

                                var $selectedUsersList = $('[data-wpacu-non-admin-chosen-users-list]');
                                $selectedUsersList.append(selectedUserHtml);

                                $selectedUsersList
                                    .children('[data-wpacu-non-admin-chosen-user-id]:last')
                                    .hide()
                                    .fadeIn(300);

                                // Re-enable the search controls before attempting to restore focus.
                                wpacuSetAddNonAdminUserBusy(false);
                                wpacuResetNonAdminUserSearch(true);
                            }).fail(function (jqXhr) {
                                var responseMessage = jqXhr.responseJSON && jqXhr.responseJSON.data && jqXhr.responseJSON.data.message
                                    ? jqXhr.responseJSON.data.message
                                    : wpacuUserSearchMessage('user_add_request_failed', 'The user could not be added. Please try again.');

                                window.alert(responseMessage);
                            }).always(function () {
                                wpacuSetAddNonAdminUserBusy(false);
                            });
                        }

                        if (useEnhancedUserSearch) {
                            window.wpacuInitChosen($enhancedUserSearchSelect);
                            wpacuBindEnhancedUserSearchInput();

                            $enhancedUserSearchSelect
                                .off('change.wpacuNonAdminUserSearch')
                                .on('change.wpacuNonAdminUserSearch', function () {
                                    wpacuAddNonAdminUserToAccessList($(this).val());
                                });
                        } else {
                            $nativeUserSearchInput
                                .off('.wpacuNonAdminUserSearch')
                                .on('input.wpacuNonAdminUserSearch search.wpacuNonAdminUserSearch', function () {
                                    wpacuScheduleNonAdminUserSearch($(this).val());
                                })
                                .on('keydown.wpacuNonAdminUserSearch', function (event) {
                                    if (event.key === 'ArrowDown' && ! $nativeUserSearchResults.prop('disabled')) {
                                        event.preventDefault();
                                        $nativeUserSearchResults.focus();
                                    }
                                });

                            $nativeUserSearchResults
                                .off('.wpacuNonAdminUserSearch')
                                .on('change.wpacuNonAdminUserSearch', function () {
                                    $nativeUserSearchAddButton.prop('disabled', ! $(this).val());
                                })
                                .on('dblclick.wpacuNonAdminUserSearch', function () {
                                    wpacuAddNonAdminUserToAccessList($(this).val());
                                })
                                .on('keydown.wpacuNonAdminUserSearch', function (event) {
                                    if (event.key === 'Enter') {
                                        event.preventDefault();
                                        wpacuAddNonAdminUserToAccessList($(this).val());
                                    }
                                });

                            $nativeUserSearchAddButton
                                .off('click.wpacuNonAdminUserSearch')
                                .on('click.wpacuNonAdminUserSearch', function () {
                                    wpacuAddNonAdminUserToAccessList($nativeUserSearchResults.val());
                                });
                        }

                        // Remove a selected non-administrator user from the list.
                        $(document)
                            .off('click.wpacuNonAdminUserSearch', '[data-clear-wpacu-non-admin-chosen-user-id]')
                            .on('click.wpacuNonAdminUserSearch', '[data-clear-wpacu-non-admin-chosen-user-id]', function (event) {
                                event.preventDefault();

                                var selectedUserId = $(this).attr('data-clear-wpacu-non-admin-chosen-user-id');
                                var $selectedUserRow = $('[data-wpacu-non-admin-chosen-user-id="' + selectedUserId + '"]');

                                // Make the removal effective immediately for form submission,
                                // while keeping the short fade-out as visual feedback.
                                $selectedUserRow.find(':input').prop('disabled', true);
                                $selectedUserRow.fadeOut(300, function () {
                                    $(this).remove();

                                    if (latestUserSearchTerm.length >= minimumUserSearchLength) {
                                        wpacuScheduleNonAdminUserSearch(latestUserSearchTerm);
                                    }
                                });
                            });
                    }
                    // [END] AJAX user search (for plugin access)
                },

                tabOpenSettingsArea: function (evt, settingName) {
                    /*
                    * Only relevant in the "Settings" area
                    */
                    evt.preventDefault();

                    let i, wpacuVerticalTabContent, wpacuVerticalTabLinks;

                    wpacuVerticalTabContent = document.getElementsByClassName("wpacu-settings-tab-content");

                    for (i = 0; i < wpacuVerticalTabContent.length; i++) {
                        wpacuVerticalTabContent[i].style.display = "none";
                    }

                    wpacuVerticalTabLinks = document.getElementsByClassName("wpacu-settings-tab-link");

                    for (i = 0; i < wpacuVerticalTabLinks.length; i++) {
                        wpacuVerticalTabLinks[i].className = wpacuVerticalTabLinks[i].className.replace(" active", "");
                    }

                    document.getElementById(settingName).style.display = "table-cell";

                    $('a[href="#' + settingName + '"]').addClass('active');
                    $('#wpacu-selected-tab-area').val(settingName);

                    $.fn.wpAssetCleanUpSettingsArea().updateUriParamWithTabArea(settingName);

                    // Any sub-tabs within the tab area?
                    let $anyAlreadySelectedFirstSubTabInput = $('#' + settingName)
                        .find('.wpacu-sub-tabs-wrap .wpacu-nav-input')
                        .filter(':checked')
                        .first();

                    if ($anyAlreadySelectedFirstSubTabInput.length > 0) {
                        $('#' + $anyAlreadySelectedFirstSubTabInput.attr('id')).prop('checked', true);
                        $('#' + $anyAlreadySelectedFirstSubTabInput.attr('id') + '-area').addClass('wpacu-visible');
                        $.fn.wpAssetCleanUpSettingsArea().updateUriParamWithSubTabArea($anyAlreadySelectedFirstSubTabInput.val());
                    } else {
                        $.fn.wpAssetCleanUpSettingsArea().updateUriParamWithSubTabArea('');
                    }

                    setTimeout(function () {
                        $.fn.wpAssetCleanUp().wpacuTriggerAdjustTextAreaHeightAllTextareas();
                    }, 0);

                    },

                updateUriParamWithTabArea: function (selectedTabArea) {
                    // Construct URLSearchParams object instance from current URL querystring.
                    var queryParams = new URLSearchParams(window.location.search);

                    // Set new or modify existing parameter value.
                    queryParams.set('wpacu_selected_tab_area', selectedTabArea);

                    // Replace current querystring with the new one.
                    history.replaceState(null, null, '?' + queryParams.toString());
                },

                updateUriParamWithSubTabArea: function (selectedSubTabArea) {
                    // Construct URLSearchParams object instance from current URL querystring.
                    var queryParams = new URLSearchParams(window.location.search);

                    if (selectedSubTabArea !== '') {
                        // Set new or modify existing parameter value.
                        queryParams.set('wpacu_selected_sub_tab_area', selectedSubTabArea);
                    } else {
                        // Remove existing parameter value.
                        queryParams.delete('wpacu_selected_sub_tab_area');
                    }

                    // Replace current querystring with the new one.
                    history.replaceState(null, null, '?' + queryParams.toString());

                    // Old reference fallback | $_REQUEST is used to get the value in case the URI param fails to update
                    $('#wpacu-selected-sub-tab-area').val(selectedSubTabArea);
                }
            }
        }
        $.fn.wpAssetCleanUpSettingsArea().actions();
        /*
        * [END] "Settings" (menu)
         */

        /*
        * [START] "Tools" (menu)
         */
        $.fn.wpAssetCleanUpToolsArea = function () {
            return {
                actions: function () {
                    /*
                    * "Tools" -> "Reset"
                    */
                    let wpacuResetDdSelector = '#wpacu-reset-drop-down', $wpacuOptionSelected, wpacuMsgToShow;
                    let $wpacuResetSubmitButton = $('#wpacu-reset-submit-btn');
                    let $wpacuResetConfirm = $('#wpacu-reset-confirm');

                    function wpacuUpdateResetSubmitButton() {
                        let wpacuResetAction = $(wpacuResetDdSelector).val();
                        let wpacuNeedsExplicitConfirmation = wpacuResetAction === 'reset_everything' ||
                            wpacuResetAction === 'remove_all_data_for_uninstall' || wpacuResetAction === 'clear_pro_traces';
                        let wpacuCanSubmit = wpacuResetAction !== '' &&
                            (wpacuResetAction !== 'clear_pro_traces' || $('#wpacu-warning-clear-pro-traces').attr('data-can-clear') === '1') &&
                            ( ! wpacuNeedsExplicitConfirmation || $wpacuResetConfirm.is(':checked'));

                        $wpacuResetSubmitButton.prop('disabled', ! wpacuCanSubmit)
                            .toggleClass('button-primary', wpacuCanSubmit && ! wpacuNeedsExplicitConfirmation)
                            .toggleClass('button-secondary', ! wpacuCanSubmit)
                            .toggleClass('wpacu-button-destructive', wpacuNeedsExplicitConfirmation);
                    }

                    $(wpacuResetDdSelector).on('change', function () {
                        let wpacuResetAction = $(this).val();
                        let wpacuIsResetEverything = wpacuResetAction === 'reset_everything';
                        let wpacuNeedsExplicitConfirmation = wpacuIsResetEverything ||
                            wpacuResetAction === 'remove_all_data_for_uninstall' || wpacuResetAction === 'clear_pro_traces';

                        $wpacuOptionSelected = $(this).find('option:selected');
                        $('[data-wpacu-reset-button-label]').text(
                            $wpacuOptionSelected.attr('data-submit-label') || $wpacuOptionSelected.text()
                        );

                        if (wpacuResetAction === '') {
                            $('#wpacu-warning-read').removeClass('wpacu-visible');
                        } else {
                            $('#wpacu-warning-read').addClass('wpacu-visible');
                        }

                        $('#wpacu-reset-additional-options')
                            .toggleClass('wpacu-visible', wpacuIsResetEverything)
                            .attr('aria-hidden', wpacuIsResetEverything ? 'false' : 'true');
                        $('#wpacu-license-data-remove-area, #wpacu-cache-assets-remove-area')
                            .toggleClass('wpacu-visible', wpacuIsResetEverything);
                        $('#wpacu-reset-confirm-area').toggleClass('wpacu-visible', wpacuNeedsExplicitConfirmation);

                        // A confirmation belongs to the action that was reviewed.
                        // Require a fresh confirmation whenever the selected action changes.
                        $wpacuResetConfirm.prop('checked', false);

                        $('.wpacu-tools-area .wpacu-warning').hide();
                        $('#' + $wpacuOptionSelected.attr('data-id')).show();

                        wpacuUpdateResetSubmitButton();
                    }).trigger('change');

                    $wpacuResetConfirm.on('change', wpacuUpdateResetSubmitButton);

                    $('#wpacu-reset-submit-btn').on('click', function () {
                        let wpacuResetAction = $(wpacuResetDdSelector).val();

                        let wpacuNeedsExplicitConfirmation = wpacuResetAction === 'reset_everything' ||
                            wpacuResetAction === 'remove_all_data_for_uninstall' || wpacuResetAction === 'clear_pro_traces';

                        if (wpacuNeedsExplicitConfirmation && ! $wpacuResetConfirm.is(':checked')) {
                            return false;
                        }

                        if (wpacuResetAction === 'reset_settings') {
                            wpacuMsgToShow = wpacu_object.reset_settings_confirm_msg;
                        } else if (wpacuResetAction === 'reset_critical_css') {
                            wpacuMsgToShow = wpacu_object.reset_critical_css_confirm_msg;
                        } else if (wpacuResetAction === 'reset_plugins_manager_front') {
                            wpacuMsgToShow = wpacu_object.reset_plugins_manager_front_confirm_msg;
                        } else if (wpacuResetAction === 'reset_plugins_manager_dash') {
                            wpacuMsgToShow = wpacu_object.reset_plugins_manager_dash_confirm_msg;
                        } else if (wpacuResetAction === 'reset_everything_except_settings') {
                            wpacuMsgToShow = wpacu_object.reset_everything_except_settings_confirm_msg;
                        }

                        // Destructive full cleanup actions already have an explicit confirmation checkbox.
                        if ( ! wpacuNeedsExplicitConfirmation && ! confirm(wpacuMsgToShow)) {
                            return false;
                        }

                        $('#wpacu-action-confirmed').val('yes');
                    });

                    $('#wpacu-tools-form').on('submit', function () {
                        // System Info shares this form; only reset actions require confirmation.
                        if ( ! $(this).find('[name="wpacu-tools-reset"]').length) {
                            return;
                        }

                        if ($('#wpacu-action-confirmed').val() !== 'yes') {
                            return false;
                        }

                        $wpacuResetSubmitButton.prop('disabled', true).attr('aria-busy', 'true');
                    });

                    /*
                    * "Tools" -> "Import"
                    */
                    var $importForm = $('#wpacu-import-form');
                    var $importFile = $importForm.find('#wpacu-import-file');
                    var $importButton = $importForm.find('button[type="submit"]');
                    var $importFileStatus = $importForm.find('[data-wpacu-import-file-status]');

                    $importFile.on('change', function () {
                        var file = this.files && this.files.length ? this.files[0] : null;
                        var isValidJson = file && /\.json$/i.test(file.name);
                        var maxFileBytes = Number($importFile.attr('data-max-bytes')) || 0;
                        var isWithinSizeLimit = ! file || ! maxFileBytes || file.size <= maxFileBytes;
                        var isValidImportFile = file && isValidJson && isWithinSizeLimit;

                        $importButton.prop('disabled', ! isValidImportFile);

                        if ( ! file) {
                            $importFileStatus.text($importFileStatus.attr('data-empty-label'));
                        } else if ( ! isValidJson) {
                            $importFileStatus.text($importFileStatus.attr('data-invalid-label'));
                        } else if ( ! isWithinSizeLimit) {
                            $importFileStatus.text($importFileStatus.attr('data-too-large-label'));
                        } else {
                            $importFileStatus.text(file.name + ' · ' + Math.max(1, Math.round(file.size / 1024)) + ' KB');
                        }
                    });

                    $(document).on('submit', '#wpacu-import-form', function () {
                        if ( ! confirm(wpacu_object.import_confirm_msg) ) {
                            return false;
                        }

                        var $button = $(this).find('button[type="submit"]');
                        $button.find('[data-wpacu-button-label]').text($button.attr('data-busy-label'));
                        $button.addClass('wpacu-importing').prop('disabled', true);
                    });

                    /*
                     * "Tools" -> "Export"
                     */
                    var $exportForm = $('#wpacu-export-form');
                    var $exportSelection = $exportForm.find('#wpacu-export-selection');
                    var $exportButton = $exportForm.find('button[type="submit"]');
                    var $exportDescription = $exportForm.find('[data-wpacu-export-description]');

                    $exportSelection.on('change', function () {
                        var selectedOption = this.options[this.selectedIndex];
                        $exportButton.prop('disabled', ! this.value);
                        $exportDescription.text(selectedOption ? selectedOption.getAttribute('data-description') : '');
                    }).trigger('change');

                    // Downloads keep the page open: show brief feedback, then allow another download.
                    $exportForm.add($('#wpacu-tools-form').has('#wpacu-download-system-info-btn')).on('submit', function (event) {
                        var $button = $(this).find('button[type="submit"][data-busy-label]');
                        if ($button.prop('disabled')) {
                            event.preventDefault();
                            return;
                        }

                        var $label = $button.find('[data-wpacu-button-label]');
                        var defaultLabel = $label.text();
                        var originalMinWidth = $button[0].style.minWidth;
                        $button.css('min-width', $button.outerWidth() + 'px');

                        $label.text($button.attr('data-busy-label'));
                        $button.prop('disabled', true).attr('aria-busy', 'true');

                        window.setTimeout(function () {
                            $label.text(defaultLabel);
                            $button.prop('disabled', $button.is($exportButton) && ! $exportSelection.val())
                                .removeAttr('aria-busy').css('min-width', originalMinWidth);
                        }, 1500);
                    });
                }
            }
        }
        $.fn.wpAssetCleanUpToolsArea().actions();
        /*
        * [END] "Tools" (menu)
         */

        /*
         * [START] Front-end CSS/JS Manager
         */
        $.fn.wpAssetCleanUpFrontendCssJsManagerArea = function () {
            return {
                actions: function () {
                    // "Update" button is clicked within front-end view
                    let $updateBtnFrontEnd = $('#wpacu-update-front-settings-area .wpacu_update_btn');

                    // Show the loading spinner
                    $(document).on('submit', '#wpacu-frontend-form', function () {
                        $updateBtnFrontEnd.attr('disabled', true).addClass('wpacu_submitting');
                        $('#wpacu-updating-front-settings').show();
                        return true;
                    });

                    // Asset Front-end Edit (if setting is enabled)
                    if ($('#wpacu_wrap_assets').length > 0) {
                        setTimeout(function () {
                            $.fn.wpAssetCleanUp().cssJsManagerActions();
                        }, 200);
                    }

                    // The code below is for the pages loaded in the front-end view
                    // Fetch hardcoded assets
                    if ($('#wpacu-assets-collapsible-wrap-hardcoded-list').length > 0) {
                        const challenge = $('#wpacu-assets-collapsible-wrap-hardcoded-list').attr('data-wpacu-direct-challenge');
                        let dataFetchHardcodedList = { wpacu_asset_list_challenge: challenge };
                        dataFetchHardcodedList[wpacu_object.plugin_prefix + '_load']   = 1;
                        dataFetchHardcodedList['wpacu_time_r'] = new Date().getTime();
                        dataFetchHardcodedList['wpacu_just_hardcoded']                 = 1;

                        if ($.fn.wpAssetCleanUp().getParameterByName('wpacu_ignore_no_load_option') !== null) {
                            dataFetchHardcodedList['wpacu_ignore_no_load_option']      = 1;
                        }

                        $.ajax({
                            method: 'GET',
                            url: wpacu_object.page_url,
                            data: dataFetchHardcodedList,
                            cache: false,
                            complete: function (xhr, textStatus) {
                                if (xhr.statusText === 'error') {
                                    $.fn.wpAssetCleanUp().wpacuParseResultsForHarcodedAssets(xhr.responseText, challenge);
                                    }
                            }
                        }).done(function (contents) {
                            $.fn.wpAssetCleanUp().wpacuParseResultsForHarcodedAssets(contents, challenge);
                        });
                    }
                }
            }
        }
        $.fn.wpAssetCleanUpFrontendCssJsManagerArea().actions();
        /*
         * [END] Front-end CSS/JS Manager
         */

        /*
        * [START] Dashboard CSS/JS Manager
        */
        $.fn.wpAssetCleanUpDashboardCssJsManagerArea = function () {
            return {
                actions: function () {
                    // Option #1: Fetch the assets automatically and show the list (Default) is chosen
                    // Or "Homepage" from "CSS & JavaScript Load Manager" is loaded
                    if (wpacu_object.list_show_status === 'default' ||
                        wpacu_object.list_show_status === '' ||
                        (typeof wpacu_object.override_assets_list_load !== 'undefined' && wpacu_object.override_assets_list_load)) {
                        $.fn.wpAssetCleanUp().wpacuAjaxGetAssetsArea(false);
                    }

                    $(document).on('click', '.wpacu-manage-redirected-fetch-url', function (event) {
                        event.preventDefault();

                        const $button = $(this);
                        const redirectedFetchUrl = $button.attr('data-wpacu-redirected-fetch-url');

                        if (!redirectedFetchUrl) {
                            return;
                        }

                        $button.prop('disabled', true);
                        $button.siblings('.spinner').addClass('is-active');

                        $.fn.wpAssetCleanUp().wpacuAjaxGetAssetsArea(true, redirectedFetchUrl);
                    });

                    // Option #2: Fetch the assets on button click
                    // This takes effect only when edit post/page is used - e.g. /wp-admin/post.php?post=[post_id_here]&action=edit
                    if (wpacu_object.list_show_status === 'fetch_on_click') {
                        $(document).on('click', '#wpacu_ajax_fetch_on_click_btn', function (e) {
                            e.preventDefault();
                            $(this).hide(); // Hide the button
                            $('#wpacu_fetching_assets_list_wrap').show(); // Show the loading information
                            $.fn.wpAssetCleanUp().wpacuAjaxGetAssetsArea(true); // Fetch the assets list
                        });
                    }

                    // Better compatibility with WordPress 5.0 as edit post/page is not refreshed after update
                    // Asset CleanUp meta box's content is refreshed to show the latest changes as if the page was refreshed
                    // This takes effect only when edit post/page is used and Gutenberg editor is used - e.g. /wp-admin/post.php?post=[post_id_here]&action=edit
                    $(document).on('click',
                        '.wp-admin.post-php .editor-header__settings button.is-primary, ' +
                        '.wp-admin.post-php .edit-post-header__settings button.is-primary',
                        function () {
                            let $thisUpdateBtn = $(this);

                            let parentClassElementIdentifier = '.editor-header__settings';
                            let isSavingIdentifier = '.is-busy';

                            // Fallback (old WordPress version)
                            if ($thisUpdateBtn.parent().hasClass('edit-post-header__settings')) {
                                parentClassElementIdentifier = '.edit-post-header__settings';
                                isSavingIdentifier = '.is-saving';
                            }

                            // Wait until triggering it around half a second after the "Update" button is clicked
                            setTimeout(function () {
                                let wpacuIntervalUpdateAction = function () {
                                    // If it's in the updating status, don't do anything
                                    if ($thisUpdateBtn.attr('aria-disabled') === 'true' || $('#editor').hasClass('is-validating')) {
                                        return;
                                    }

                                    // If the button "Fetch CSS & JavaScript Management List" is there, stop here as the list shouldn't be loaded
                                    // since the admin didn't use the button in the first place
                                    if ($('#wpacu_ajax_fetch_on_click_btn').length > 0) {
                                        return;
                                    }

                                    // Updating status is over. Reload the CSS/JS manager which would show the new list
                                    // (e.g. a site-wide rule could be applied, and it needs to show the removing "radio input" option)
                                    if ($(parentClassElementIdentifier + ' ' + isSavingIdentifier).length === 0) {
                                        let wpacuMetaBoxContentTarget = '#wpacu_meta_box_content';

                                        if ($(wpacuMetaBoxContentTarget).length > 0) {
                                            if ($('#wpacu-assets-reloading-in-edit-post-area').length === 0) {
                                                let wpacuAppendToPostWhileUpdating = '<span id="wpacu-assets-reloading-in-edit-post-area">' + wpacu_object.reload_icon + '&nbsp;<strong>' + wpacu_object.reload_msg + '</strong></span>';
                                                $('.wp-admin.post-php ' + parentClassElementIdentifier).prepend(wpacuAppendToPostWhileUpdating);
                                            }

                                            //console.log('.wp-admin.post-php ' + parentClassElementIdentifier);

                                            $('.wpacu_asset_row, .wpacu-page-options .wpacu-assets-collapsible-content').addClass('wpacu_loading'); // show loading spinner once "Update" is clicked

                                            $.fn.wpAssetCleanUp().wpacuAjaxGetAssetsArea(true);
                                            window.wpacuCacheManager.wpacuAjaxClearCache();

                                            // Finally, after the list is fetched and the caching is cleared,
                                            // do not keep checking any "saving" status as all the needed actions have been taken
                                            clearInterval(wpacuUpdateIntervalId);
                                        }
                                    }
                                };

                                let wpacuUpdateIntervalId = setInterval(wpacuIntervalUpdateAction, 900);
                            }, 500);
                        });

                    return $.fn.wpAssetCleanUp().limitSubmittedFields();
                }
            }
        }
        $.fn.wpAssetCleanUpDashboardCssJsManagerArea().actions();
        /*
        * [END] Dashboard CSS/JS Manager
        */

        /*
        * [START] Common CSS/JS Manager (Dashboard & Front-end)
        */
        $.fn.wpAssetCleanUpCommonCssJsManagerArea = function () {
            return {
                actions: function () {
                    // Mark specific inputs as disabled if they are not needed to further reduce the total PHP inputs
                    // if "max_input_vars" from php.ini is not set high enough
                    $(document).on('submit', 'form#wpacu-frontend-form, form#wpacu_dash_assets_manager_form, body.wp-admin form#post, body.wp-admin #edittag', function () {
                        return $.fn.wpAssetCleanUp().limitSubmittedFields();
                    });

                    // Source (updated)
                    $(document).on('click', '.wpacu-filter-handle', function (event) {
                        alert($(this).attr('data-wpacu-filter-handle-message'));
                        event.preventDefault();
                    });

                    // "Contract All Groups"
                    $(document).on('click', '#wpacu-assets-contract-all', function (event) {
                        event.preventDefault();

                        if (typeof window.wpacuContractAllMainAreas === 'function') {
                            window.wpacuContractAllMainAreas();
                        }

                        $(this).prop('disabled', true); // avoid multiple clicks and AJAX calls
                        $.fn.wpAssetCleanUp().wpacuAjaxUpdateKeepTheGroupsState('contracted', $(this).attr('id'));
                    });

                    // "Expand All Groups"
                    $(document).on('click', '#wpacu-assets-expand-all', function (event) {
                        event.preventDefault();

                        if (typeof window.wpacuExpandAllMainAreas === 'function') {
                            window.wpacuExpandAllMainAreas();
                        }

                        $(this).prop('disabled', true); // avoid multiple clicks and AJAX calls
                        $.fn.wpAssetCleanUp().wpacuAjaxUpdateKeepTheGroupsState('expanded', $(this).attr('id'));
                    });
                }
            }
        }
        $.fn.wpAssetCleanUpCommonCssJsManagerArea().actions();
        /*
        * [END] Common CSS/JS Manager (Dashboard & Front-end)
        */

        $.fn.wpAssetCleanUp().wpacuTriggerAdjustTextAreaHeightAllTextareas();

        /*
        * [START] Bulk Changes
        */
        $.fn.wpAssetCleanUpBulkChangesArea = function () {
            return {
                actions: function () {
                    // Items are marked for removal from the unload list
                    // from either "Everywhere" or "Post Type"
                    $(document).on('click', '.wpacu_bulk_rule_checkbox, .wpacu_remove_preload', function () {
                        let $wpacuBulkChangeRow = $(this).parents('.wpacu_bulk_change_row');

                        if ($(this).prop('checked')) {
                            $wpacuBulkChangeRow.addClass('wpacu_selected');
                        } else {
                            $wpacuBulkChangeRow.removeClass('wpacu_selected');
                        }
                    });

                    $(document).on('change', '#wpacu_post_type_select', function () {
                        $('#wpacu_post_type_form').trigger('submit');
                    });
                }
            }
        }
        $.fn.wpAssetCleanUpBulkChangesArea().actions();
        /*
        * [END] Bulk Changes
        */
    });

    (function ($) {
        $(window).on('load', function () {
            $.fn.wpAssetCleanUp().wpacuCheckSourcesFor404Errors();
        });
    })(jQuery);
});

/*
    * [START INFO MODAL BOX]
    */
document.addEventListener("DOMContentLoaded", () => {
    function wpacuShowHideInfoModal(targetedModalId) {
        const targetedModal = document.getElementById(targetedModalId);

        if (! targetedModal) {
            return;
        }

        wpacuHighlightSourceViewerCode(targetedModal);

        // Show the modal
        targetedModal.style.display = 'block';

        // Clicking outside the modal area (close it)
        targetedModal.addEventListener('click', function (event) {
            if (event.target.id === targetedModalId) {
                targetedModal.style.display = 'none';
            }
        });
    }

    document.body.addEventListener('click', function (event) {
        // Support clicks on icons or text nested inside the modal trigger link.
        const wpacuModalTrigger = event.target.closest('a[data-wpacu-modal-target]');

        if (wpacuModalTrigger) {
            const wpacuLinkRef = wpacuModalTrigger.getAttribute('data-wpacu-modal-target');

            if (wpacuLinkRef && wpacuLinkRef.startsWith('wpacu-')) {
                const wpacuPossibleModalId = wpacuLinkRef.replace('-target', '');

                if (document.getElementById(wpacuPossibleModalId)) {
                    wpacuShowHideInfoModal(wpacuPossibleModalId);
                    event.preventDefault();
                }
            }
        }

        // "x" is clicked within the modal box. Support both the legacy SPAN
        // control and modern BUTTON controls (including nested icons).
        const wpacuModalCloseControl = event.target.closest('.wpacu-close');

        if (wpacuModalCloseControl) {
            const wpacuModal = wpacuModalCloseControl.closest('.wpacu-modal');

            if (wpacuModal) {
                wpacuModal.style.display = 'none';
                event.preventDefault();
            }
        }
    });
});
/*
* [END INFO MODAL BOX]
*/

//
// [END] Core file
//

