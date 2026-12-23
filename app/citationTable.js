(function () {
    // Function to collect all citation selections from the modal table and build JSON
    function getCitationsDataFromModal() {
        let form = document.getElementById('citationFormAll');
        if (!form) return null;

        let citationsMap = {};
        form.querySelectorAll('.citation-select').forEach(function (select) {
            let xrefId = select.id.replace('citationStyle_', '');
            let val = select.value;
            if (val === 'custom') {
                let customInput = document.getElementById('customInput_' + xrefId);
                val = customInput ? customInput.value.trim() : '';
            }
            citationsMap[xrefId] = val;
        });

        // Stored per locale as a flat map {xrefId: text}; the XML is always the JATS of the publication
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

        let json = getCitationsDataFromModal();
        if (!json) return Promise.resolve();

        let form = document.getElementById('citationFormAll');
        let localeKey = form ? (form.querySelector('input[name="locale_key"]')?.value || 'es') : 'es';

        let payload = {
            'jatsParser::citationTableData': {}
        };
        payload['jatsParser::citationTableData'][localeKey] = json;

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
        try {
            let json = getCitationsDataFromModal();
            if (!json) return;

            let form = document.getElementById('citationFormAll');
            let localeKey = form ? (form.querySelector('input[name="locale_key"]')?.value || 'es') : 'es';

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
                'input[name="jatsParser::citationTableData-' + localeKey + '"], ' +
                'input[name="jatsParser::citationTableData"], ' +
                'input[name^="jatsParser::citationTableData"]'
            );

            targetInputs.forEach(function (inp) {
                inp.value = json;
                inp.dispatchEvent(new Event('input', { bubbles: true }));
                inp.dispatchEvent(new Event('change', { bubbles: true }));
            });
        } catch (e) {
            console.error('syncCitationsToForm error:', e);
        }
    }

    // The "empty citation" warning is shown only while a custom citation ("Other") is left empty
    function updateEmptyCitationWarning(markEmpty) {
        let warning = document.getElementById('citationErrorMessage');
        let hasEmpty = false;
        document.querySelectorAll('#citationFormAll .custom-input').forEach(function (input) {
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
        return hasEmpty;
    }

    window.jatsInitCitationTable = function () {
        setTimeout(syncCitationsToForm, 200);
    };

    function openModal() {
        let modal = document.getElementById('citationModal');
        if (modal) {
            modal.style.display = 'block';
            let defaultBtn = document.querySelector('.citation-tab-button.is-active') || document.querySelector('.citation-tab-button');
            if (defaultBtn) defaultBtn.click();
            syncCitationsToForm();
            updateEmptyCitationWarning(false);
        }
    }

    function closeModal() {
        updateEmptyCitationWarning(true);
        let modal = document.getElementById('citationModal');
        if (modal) {
            modal.style.display = 'none';
        }
        syncCitationsToForm();
    }

    window.jatsOpenModal = openModal;
    window.jatsCloseModal = closeModal;

    // Delegated click handling for modal opening, closing, tabs
    document.addEventListener('click', function (e) {
        // Open modal
        let openBtn = e.target.closest('#openCitationModalBtn, .citation-open-btn');
        if (openBtn) {
            e.preventDefault();
            openModal();
            return;
        }

        // Close modal
        let closeBtn = e.target.closest('.citation-modal-close, .citation-modal-close-btn');
        if (closeBtn) {
            e.preventDefault();
            closeModal();
            return;
        }

        // Click outside modal content
        if (e.target && e.target.id === 'citationModal') {
            closeModal();
            return;
        }

        // Tabs navigation inside citation modal
        let tabBtn = e.target.closest('.citation-tab-button');
        if (tabBtn) {
            let target = tabBtn.getAttribute('data-target');
            if (target) {
                document.querySelectorAll('.citation-tab-button').forEach(function (b) {
                    b.classList.toggle('is-active', b === tabBtn);
                });
                document.querySelectorAll('.citation-tab-panel').forEach(function (panel) {
                    panel.classList.toggle('is-active', '#' + panel.id === target);
                });
            }
        }
    });

    // Delegated change handling for citation selects
    document.addEventListener('change', function (event) {
        if (!event.target.classList.contains('citation-select')) return;
        let selectElem = event.target;
        let xrefId = selectElem.id.replace('citationStyle_', '');
        let inputField = document.getElementById('customInput_' + xrefId);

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
                inputField.name = 'customCitation[' + xrefId + ']';
                inputField.id = 'customInput_' + xrefId;
                inputField.placeholder = 'ej: (González, 2011, p. 34)';
                inputField.className = 'custom-input';
                inputField.setAttribute('data-original-value', '');
                selectElem.parentNode.appendChild(inputField);
            }
        } else if (inputField) {
            inputField.remove();
        }

        updateEmptyCitationWarning(false);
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

        updateEmptyCitationWarning(false);
        syncCitationsToForm();
    });

    // Sincronizar cambios en el formulario OJS antes de enviar
    function handleSaveTrigger() {
        try {
            if (document.getElementById('citationFormAll')) {
                updateEmptyCitationWarning(true);
            }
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