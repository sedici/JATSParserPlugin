/**
 * @file plugins/generic/jatsParser/js/pdfPartsConfirm.js
 *
 * Copyright (c) 2017-2026 SEDICI / Vitalii Bezsheiko
 * Distributed under the GNU GPL v3.
 *
 * @brief PDF template parts settings: confirm the reset actions with the OJS dialog.
 *
 * Links with the class "jatsConfirmReset" (data-confirm-title, data-confirm-message) open the
 * OJS confirmation dialog; when accepted, their URL is sent as a POST with the CSRF token.
 */
(function () {
	var cfg = window.jatsParserPartsConfig || {};

	function submit(url) {
		var form = document.createElement('form');
		form.method = 'post';
		form.action = url;
		var token = document.createElement('input');
		token.type = 'hidden';
		token.name = 'csrfToken';
		token.value = (window.pkp && pkp.currentUser && pkp.currentUser.csrfToken) || '';
		form.appendChild(token);
		document.body.appendChild(form);
		form.submit();
	}

	document.addEventListener('click', function (event) {
		var link = event.target && event.target.closest ? event.target.closest('a.jatsConfirmReset') : null;
		if (!link) {
			return;
		}
		event.preventDefault();
		var url = link.getAttribute('href');
		var title = link.getAttribute('data-confirm-title') || '';
		var message = link.getAttribute('data-confirm-message') || '';

		var useModal = window.pkp && pkp.modules && pkp.modules.useModal && pkp.modules.useModal.useModal;
		if (!useModal) {
			if (window.confirm(message)) {
				submit(url);
			}
			return;
		}
		useModal().openDialog({
			name: 'jatsParserResetPart',
			title: title,
			message: message,
			modalStyle: 'negative',
			actions: [
				{
					label: title,
					isWarnable: true,
					callback: function (close) {
						close();
						submit(url);
					}
				},
				{
					label: cfg.cancel || 'Cancel',
					callback: function (close) {
						close();
					}
				}
			]
		});
	});
})();
