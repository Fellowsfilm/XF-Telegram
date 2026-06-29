/**
 * This file is a part of [Telegram] Two Factor Authentication.
 * All rights reserved.
 *
 * Developed by SourceModders.
 */

$(function() {
    const $form = $('.js-telegramLoginApprovalRow').closest('form');
    const formData = XF.getDefaultFormData($form);

    $form.find('.formSubmitRow').hide();

    let makeRequest = function() {
        XF.ajax('post', $form.attr('action'), formData, function(data) {
            if (data.errors && data.errors.length > 0) {
                const error = data.errors[0];
                if (error === 'smtgtfa_denied') {
                    // quite an explicit user choice so display message and redirect to index
                    XF.flashMessage(XF.phrase(error), 3000, function() {
                        XF.redirect(XF.canonicalizeUrl(''));
                    });

                    return;
                }
            } else if (data.redirect) {
                XF.flashMessage(XF.phrase('smtgtfa_success'), 3000, function() {
                    XF.redirect(data.redirect);
                });

                return;
            }

            setTimeout(makeRequest, 1000);
        }, {
            skipDefault: true
        });
    };

    XF.ElementTooltip
    setTimeout(makeRequest, 1000);
});
