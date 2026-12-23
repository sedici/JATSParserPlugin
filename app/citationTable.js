(function () {
    // There is one table per language of the article, each one inside its own .citation-form
    function getForms() {
        return Array.from(document.querySelectorAll('.citation-form'));
    }

    function getLocale(form) {
        return form.querySelector('input[name="locale_key"]').value;
    }

    function getCustomInput(select) {
        return select.parentNode.querySelector('.custom-input');
    }

    // Collects the citations chosen in a table.
    // Stored per locale as a flat map {xrefId: text}; the XML is always the JATS of the publication
    function getCitationsData(form) {
        let citationsMap = {};
        form.querySelectorAll('.citation-select').forEach(function (select) {
            let val = select.value;
            if (val === 'custom') {
                let customInput = getCustomInput(select);
                val = customInput ? customInput.value.trim() : '';
            }
            citationsMap[select.dataset.xref] = val;
        });
        return JSON.stringify(citationsMap);
    }

    // Function to save citations directly to the database via OJS REST API
    function saveCitationsToServer() {
        let apiUrl = window.jatsPublicationApiUrl;
        if (!apiUrl) {
            let app = window.pkp && window.pkp.registry && window.pkp.registry._instances && window.pkp.registry._instances['app'];
            if (app && app.components && app.components['jatsUpload'] && app.components['jatsUpload'].action) {
                apiUrl = app.components['jatsUpload'].action;
            }
        }
        if (!apiUrl) {
            console.warn('jatsPublicationApiUrl is not defined, skipping REST API save.');
            return Promise.resolve();
        }

        let forms = getForms();
        if (!forms.length) return Promise.resolve();

        let payload = {
            'jatsParser::citationTableData': {}
        };
        forms.forEach(function (form) {
            payload['jatsParser::citationTableData'][getLocale(form)] = getCitationsData(form);
        });

        let csrfToken = (window.pkp && window.pkp.currentUser && window.pkp.currentUser.csrfToken)
            ? window.pkp.currentUser.csrfToken
            : (document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').getAttribute('content') : '');

        try {
            return fetch(apiUrl, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Csrf-Token': csrfToken
                },
                body: JSON.stringify(payload),
                keepalive: true
            }).then(function (response) {
                if (!response.ok) {
                    throw new Error(response.statusText || 'Request failed');
                }
                return response.json();
            }).catch(function (e) {
                console.error('Error saving citations via REST API:', e);
            });
        } catch (e) {
            console.error('Fetch error saving citations via REST API:', e);
            return Promise.reject(e);
        }
    }

    // Expose globally
    window.jatsSaveCitationsToServer = saveCitationsToServer;

    // Function to sync the citations JSON into the PKP form input and Vue model
    function syncCitationsToForm() {
        getForms().forEach(syncTableToForm);
    }

    function syncTableToForm(form) {
        try {
            let json = getCitationsData(form);
            let localeKey = getLocale(form);

            // 1. Update Vue form component hiddenFields (OJS 3.4/3.5 FormComponent)
            let formUpdated = false;
            if (window.jatsWorkflowComponent && window.jatsWorkflowComponent.formConfig) {
                let fc = window.jatsWorkflowComponent.formConfig;
                if (!fc.hiddenFields) {
                    fc.hiddenFields = {};
                }
                if (typeof fc.hiddenFields['jatsParser::citationTableData'] !== 'object' || fc.hiddenFields['jatsParser::citationTableData'] === null) {
                    fc.hiddenFields['jatsParser::citationTableData'] = {};
                }
                fc.hiddenFields['jatsParser::citationTableData'][localeKey] = json;
                formUpdated = true;
            }

            let app = window.pkp && window.pkp.registry && window.pkp.registry._instances && window.pkp.registry._instances['app'];
            if (app && app.components && app.components['jatsUpload']) {
                let jatsForm = app.components['jatsUpload'];
                if (!jatsForm.hiddenFields) {
                    jatsForm.hiddenFields = {};
                }
                if (typeof jatsForm.hiddenFields['jatsParser::citationTableData'] !== 'object' || jatsForm.hiddenFields['jatsParser::citationTableData'] === null) {
                    jatsForm.hiddenFields['jatsParser::citationTableData'] = {};
                }
                jatsForm.hiddenFields['jatsParser::citationTableData'][localeKey] = json;
                formUpdated = true;
            }

            // 2. Also update DOM inputs if any exist
            let targetInputs = document.querySelectorAll(
                'input[name="jatsParser::citationTableData[' + localeKey + ']"], ' +
                'input[name^="jatsParser::citationTableData[' + localeKey + ']"], ' +
                'input[name="jatsParser::citationTableData-' + localeKey + '"]'
            );

            targetInputs.forEach(function (inp) {
                inp.value = json;
                inp.dispatchEvent(new Event('input', { bubbles: true }));
                inp.dispatchEvent(new Event('change', { bubbles: true }));
            });
        } catch (e) {
            console.error('syncTableToForm error:', e);
        }
    }

    // The "empty citation" warning is shown only while a custom citation ("Other") is left empty
    function updateEmptyCitationWarning(modal, markEmpty) {
        let warning = modal.querySelector('.citation-error-message');
        let hasEmpty = false;
        modal.querySelectorAll('.custom-input').forEach(function (input) {
            let isEmpty = input.value.trim() === '';
            if (isEmpty && markEmpty) {
                input.classList.add('citation-select-error');
            }
            if (isEmpty && input.classList.contains('citation-select-error')) {
                hasEmpty = true;
            }
        });
        if (warning) {
            warning.style.display = hasEmpty ? 'block' : 'none';
        }
    }

    window.jatsInitCitationTable = function () {
        setTimeout(syncCitationsToForm, 200);
    };

    function openModal(modal) {
        modal.style.display = 'block';
        let defaultBtn = modal.querySelector('.citation-tab-button.is-active') || modal.querySelector('.citation-tab-button');
        if (defaultBtn) defaultBtn.click();
        syncCitationsToForm();
        updateEmptyCitationWarning(modal, false);
    }

    function closeModal(modal) {
        updateEmptyCitationWarning(modal, true);
        modal.style.display = 'none';
        syncCitationsToForm();
    }

    // Delegated click handling for modal opening, closing, tabs
    document.addEventListener('click', function (e) {
        // Open the modal that follows the button
        let openBtn = e.target.closest('.view-btn-citations');
        if (openBtn) {
            e.preventDefault();
            openModal(openBtn.parentNode.querySelector('.citation-modal'));
            return;
        }

        // Close modal
        let closeBtn = e.target.closest('.citation-modal-close, .citation-modal-close-btn');
        if (closeBtn) {
            e.preventDefault();
            closeModal(closeBtn.closest('.citation-modal'));
            return;
        }

        // Click outside modal content
        if (e.target && e.target.classList && e.target.classList.contains('citation-modal')) {
            closeModal(e.target);
            return;
        }

        // Tabs navigation inside citation modal
        let tabBtn = e.target.closest('.citation-tab-button');
        if (tabBtn) {
            let target = tabBtn.getAttribute('data-target');
            let modal = tabBtn.closest('.citation-modal');
            if (target && modal) {
                modal.querySelectorAll('.citation-tab-button').forEach(function (b) {
                    b.classList.toggle('is-active', b === tabBtn);
                });
                modal.querySelectorAll('.citation-tab-panel').forEach(function (panel) {
                    panel.classList.toggle('is-active', panel.dataset.panel === target);
                });
            }
        }
    });

    // Delegated change handling for citation selects
    document.addEventListener('change', function (event) {
        if (!event.target.classList.contains('citation-select')) return;
        let selectElem = event.target;
        let inputField = getCustomInput(selectElem);

        if (selectElem.value !== selectElem.getAttribute('data-original-value')) {
            selectElem.classList.remove('citation-original');
            selectElem.classList.add('citation-modified');
        } else {
            selectElem.classList.remove('citation-modified');
            selectElem.classList.add('citation-original');
        }

        if (selectElem.value === 'custom') {
            if (!inputField) {
                inputField = document.createElement('input');
                inputField.type = 'text';
                inputField.name = 'customCitation[' + selectElem.dataset.xref + ']';
                inputField.placeholder = 'ej: (González, 2011, p. 34)';
                inputField.className = 'custom-input';
                inputField.setAttribute('data-original-value', '');
                selectElem.parentNode.appendChild(inputField);
            }
        } else if (inputField) {
            inputField.remove();
        }

        updateEmptyCitationWarning(event.target.closest('.citation-modal'), false);
        syncCitationsToForm();
    });

    // Delegated input handling for custom input fields
    document.addEventListener('input', function (event) {
        if (!event.target.classList.contains('custom-input')) return;
        let inputElem = event.target;

        if (inputElem.value.trim() === '') {
            inputElem.classList.add('citation-select-error');
        } else {
            inputElem.classList.remove('citation-select-error');
        }
        if (inputElem.value !== inputElem.getAttribute('data-original-value')) {
            inputElem.classList.remove('citation-original');
            inputElem.classList.add('citation-modified');
        } else {
            inputElem.classList.remove('citation-modified');
            inputElem.classList.add('citation-original');
        }

        updateEmptyCitationWarning(event.target.closest('.citation-modal'), false);
        syncCitationsToForm();
    });

    // Sincronizar cambios en el formulario OJS antes de enviar
    function handleSaveTrigger() {
        try {
            document.querySelectorAll('.citation-modal').forEach(function (modal) {
                updateEmptyCitationWarning(modal, true);
            });
            syncCitationsToForm();
        } catch (err) {
            console.error('Error in handleSaveTrigger:', err);
        }
    }

    document.addEventListener('click', function (e) {
        let submitBtn = e.target.closest('button[type="submit"]') || 
            (e.target.matches && e.target.matches('button[type="submit"]') ? e.target : null) ||
            e.target.closest('.pkpButton--primary');
        if (submitBtn) {
            handleSaveTrigger();
        }
    }, true);

    document.addEventListener('submit', function () {
        handleSaveTrigger();
    }, true);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            setTimeout(syncCitationsToForm, 300);
        });
    } else {
        setTimeout(syncCitationsToForm, 300);
    }
})();