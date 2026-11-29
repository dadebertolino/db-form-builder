(function($) {
    'use strict';

    const DBFB = {
        formId: 0,
        fields: [],
        
        init: function() {
            this.formId = $('#dbfb-form-id').val() || 0;
            this.loadExistingFields();
            this.initSortable();
            this.bindEvents();
        },
        
        loadExistingFields: function() {
            const fieldsData = $('#dbfb-fields-data').val();
            if (fieldsData) {
                try {
                    this.fields = JSON.parse(fieldsData);
                    this.fields.forEach(field => this.renderField(field));
                } catch(e) {
                    console.error('Error loading fields:', e);
                }
            }
            this.updateEmptyState();
        },
        
        initSortable: function() {
            if (document.getElementById('dbfb-field-types')) {
                new Sortable(document.getElementById('dbfb-field-types'), {
                    group: {
                        name: 'fields',
                        pull: 'clone',
                        put: false
                    },
                    sort: false,
                    animation: 150
                });
            }
            
            if (document.getElementById('dbfb-fields-container')) {
                new Sortable(document.getElementById('dbfb-fields-container'), {
                    group: 'fields',
                    animation: 150,
                    handle: '.dbfb-field-header',
                    ghostClass: 'sortable-ghost',
                    chosenClass: 'sortable-chosen',
                    onAdd: (evt) => {
                        const type = $(evt.item).data('type');
                        $(evt.item).remove();
                        this.addField(type);
                    },
                    onSort: () => {
                        this.reorderFields();
                    }
                });
            }
        },
        
        bindEvents: function() {
            // Toggle settings campo
            $(document).on('click', '.dbfb-field-toggle', function(e) {
                e.preventDefault();
                $(this).closest('.dbfb-field-item').toggleClass('open');
            });
            
            // Elimina campo
            $(document).on('click', '.dbfb-field-delete', (e) => {
                e.preventDefault();
                if (confirm(dbfb.strings.confirm_delete)) {
                    const $item = $(e.currentTarget).closest('.dbfb-field-item');
                    const fieldId = $item.data('id');
                    this.fields = this.fields.filter(f => f.id !== fieldId);
                    $item.remove();
                    this.updateEmptyState();
                }
            });
            
            // Update campo
            $(document).on('change keyup', '.dbfb-field-item input, .dbfb-field-item textarea', (e) => {
                const $item = $(e.currentTarget).closest('.dbfb-field-item');
                this.updateFieldData($item);
            });
            
            // Aggiungi opzione
            $(document).on('click', '.dbfb-add-option', (e) => {
                e.preventDefault();
                const $list = $(e.currentTarget).prev('.dbfb-options-list');
                const index = $list.children().length + 1;
                $list.append(this.getOptionHTML('Opzione ' + index));
                this.updateFieldData($(e.currentTarget).closest('.dbfb-field-item'));
            });
            
            // Rimuovi opzione
            $(document).on('click', '.dbfb-remove-option', (e) => {
                e.preventDefault();
                const $item = $(e.currentTarget).closest('.dbfb-field-item');
                $(e.currentTarget).closest('.dbfb-option-item').remove();
                this.updateFieldData($item);
            });
            
            // --- LOGICA CONDIZIONALE ---
            
            // Toggle pannello condizioni
            $(document).on('change', '.field-conditions-enabled', (e) => {
                const $body = $(e.currentTarget).closest('.dbfb-conditions-section').find('.dbfb-conditions-body');
                $body.toggle(e.currentTarget.checked);
                this.updateFieldData($(e.currentTarget).closest('.dbfb-field-item'));
            });
            
            // Aggiungi regola condizione
            $(document).on('click', '.dbfb-add-condition-rule', (e) => {
                e.preventDefault();
                const $item = $(e.currentTarget).closest('.dbfb-field-item');
                const fieldId = $item.data('id');
                const otherFields = this.fields.filter(f => f.id !== fieldId && !['divider','html','image'].includes(f.type));
                const ruleHtml = this.getConditionRuleHTML({ field: '', operator: 'equals', value: '' }, otherFields);
                $(e.currentTarget).prev('.dbfb-conditions-rules').append(ruleHtml);
                this.updateFieldData($item);
            });
            
            // Rimuovi regola condizione
            $(document).on('click', '.dbfb-remove-condition-rule', (e) => {
                e.preventDefault();
                const $item = $(e.currentTarget).closest('.dbfb-field-item');
                $(e.currentTarget).closest('.dbfb-condition-rule').remove();
                this.updateFieldData($item);
            });
            
            // Mostra/nascondi campo valore quando operatore è empty/not_empty
            $(document).on('change', '.condition-operator', function() {
                const $rule = $(this).closest('.dbfb-condition-rule');
                const op = $(this).val();
                if (op === 'empty' || op === 'not_empty') {
                    $rule.find('.condition-value').hide().val('');
                } else {
                    $rule.find('.condition-value').show();
                }
            });
            
            // Update condizioni su change di select/input nelle regole
            $(document).on('change', '.condition-field, .condition-value', (e) => {
                this.updateFieldData($(e.currentTarget).closest('.dbfb-field-item'));
            });
            $(document).on('change', '.field-conditions-action, .field-conditions-logic', (e) => {
                this.updateFieldData($(e.currentTarget).closest('.dbfb-field-item'));
            });
            
            // Salva form
            $('#dbfb-save-form').on('click', (e) => {
                e.preventDefault();
                this.saveForm();
            });
            
            // Copia shortcode
            $(document).on('click', '.dbfb-shortcode', function() {
                const text = $(this).text().trim();
                navigator.clipboard.writeText(text).then(() => {
                    const original = $(this).text();
                    $(this).text('Copiato!');
                    setTimeout(() => $(this).text(original), 1500);
                });
            });
            
            // Invio test email
            $(document).on('click', '.dbfb-send-test-email', (e) => {
                e.preventDefault();
                const $btn = $(e.currentTarget);
                const emailType = $btn.data('type');
                const testEmail = emailType === 'confirmation' 
                    ? $('#dbfb-test-confirmation-email').val()
                    : $('#dbfb-test-admin-email').val();
                
                if (!testEmail) {
                    alert('Inserisci un\'email per il test');
                    return;
                }
                
                if (!this.formId) {
                    alert('Salva prima il form');
                    return;
                }
                
                $btn.prop('disabled', true).text('Invio...');
                
                $.post(dbfb.ajax_url, {
                    action: 'dbfb_send_test_email',
                    nonce: dbfb.nonce,
                    form_id: this.formId,
                    email_type: emailType,
                    test_email: testEmail
                })
                .done((response) => {
                    alert(response.success ? response.data.message : (response.data.message || 'Errore'));
                })
                .fail(() => {
                    alert('Errore durante l\'invio');
                })
                .always(() => {
                    $btn.prop('disabled', false).text('Invia Test');
                });
            });
            
            // Seleziona immagine da Media Library
            $(document).on('click', '.dbfb-select-image', (e) => {
                e.preventDefault();
                const $btn = $(e.currentTarget);
                const $item = $btn.closest('.dbfb-field-item');
                const $input = $item.find('.field-image-url');
                
                const frame = wp.media({
                    title: 'Seleziona immagine',
                    button: { text: 'Usa questa immagine' },
                    multiple: false
                });
                
                frame.on('select', () => {
                    const attachment = frame.state().get('selection').first().toJSON();
                    $input.val(attachment.url).trigger('change');
                    
                    let $preview = $item.find('.dbfb-image-preview');
                    if (!$preview.length) {
                        $preview = $('<div class="dbfb-image-preview"></div>');
                        $item.find('.dbfb-field-settings').append($preview);
                    }
                    $preview.html('<img src="' + attachment.url + '" style="max-width:200px;">');
                    
                    this.updateFieldData($item);
                });
                
                frame.open();
            });
            
            // 2.15.0: mostra il nome del parametro già normalizzato.
            $(document).on('change', '.field-prefill-param', (e) => {
                const $input = $(e.currentTarget);
                $input.val(this.normalizePrefillParam($input.val() || ''));
                this.updateFieldData($input.closest('.dbfb-field-item'));
            });

            // 2.16.0: consensi facoltativi, aggiungi / rimuovi voce.
            $(document).on('click', '#dbfb-add-consent-def', function(e) {
                e.preventDefault();
                const tpl = document.getElementById('dbfb-consent-def-template');
                if (!tpl) return;
                const $row = $(tpl.content.cloneNode(true)).find('.dbfb-consent-def').addBack('.dbfb-consent-def');
                $('#dbfb-consent-defs').append($row);
                $row.find('.dbfb-consent-text').trigger('focus');
            });
            $(document).on('click', '.dbfb-remove-consent-def', function(e) {
                e.preventDefault();
                $(this).closest('.dbfb-consent-def').remove();
                $('#dbfb-add-consent-def').trigger('focus');
            });
            $(document).on('change', '.dbfb-consent-key', function() {
                this.value = String(this.value).toLowerCase().replace(/[^a-z0-9_]/g, '').slice(0, 40);
            });

            // 2.15.0: URL di redirect visibile solo con "Reindirizza".
            $(document).on('change', 'input[name="dbfb-after-submit"]', function() {
                $('#dbfb-redirect-row').prop('hidden', this.value !== 'redirect');
            });

            // Documenti della conferma (2.14.0): selezione multipla dalla
            // Media Library, salvati come ID e inviati come link.
            $(document).on('click', '#dbfb-add-documents', (e) => {
                e.preventDefault();
                const $list = $('#dbfb-confirmation-documents');
                const frame = wp.media({
                    title: dbfb.strings.docs_title,
                    button: { text: dbfb.strings.docs_button },
                    multiple: true
                });

                frame.on('select', () => {
                    frame.state().get('selection').each((model) => {
                        const doc = model.toJSON();
                        if ($list.find('.dbfb-document-item[data-id="' + doc.id + '"]').length) return;
                        const title = doc.title || doc.filename;
                        const $item = $('<li class="dbfb-document-item"></li>').attr('data-id', doc.id);
                        $item.append('<span class="dashicons dashicons-media-default" aria-hidden="true"></span> ');
                        $item.append($('<a target="_blank" rel="noopener"></a>').attr('href', doc.url).text(title));
                        $item.append(
                            $('<button type="button" class="button-link dbfb-remove-document"></button>')
                                .attr('aria-label', dbfb.strings.docs_remove.replace('%s', title))
                                .append('<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>')
                        );
                        $list.append($item);
                    });
                });

                frame.open();
            });

            $(document).on('click', '.dbfb-remove-document', function(e) {
                e.preventDefault();
                $(this).closest('.dbfb-document-item').remove();
                $('#dbfb-add-documents').trigger('focus');
            });

            // Toggle GDPR options (2.10.0): mostra le opzioni GDPR quando attivo,
            // oppure il blocco "consenso intenzionalmente disabilitato" quando spento.
            $('#dbfb-enable-gdpr').on('change', function() {
                $('#dbfb-gdpr-options').toggle(this.checked);
                $('#dbfb-gdpr-intentional-row').toggle(!this.checked);
                if (this.checked) {
                    // Quando l'utente attiva il consenso, il flag intentional perde senso.
                    $('#dbfb-gdpr-intentional').prop('checked', false);
                }
            });
            
            // Toggle Rate Limit options
            $('#dbfb-rate-limit-enabled').on('change', function() {
                $('#dbfb-rate-limit-options').toggle(this.checked);
            });
            
            // Toggle Webhook options
            $('#dbfb-enable-webhook').on('change', function() {
                $('#dbfb-webhook-options').toggle(this.checked);
            });

            // Generate webhook secret (2.7.0): genera 32 byte random in hex
            // (64 caratteri). Usa crypto.getRandomValues per sicurezza.
            $('#dbfb-generate-webhook-secret').on('click', function() {
                const buf = new Uint8Array(32);
                window.crypto.getRandomValues(buf);
                const hex = Array.from(buf).map(b => b.toString(16).padStart(2, '0')).join('');
                $('#dbfb-webhook-secret').val(hex).select();
            });
            
            // Anteprima
            $('#dbfb-preview-btn').on('click', () => {
                this.showPreview();
            });
            
            $('#dbfb-preview-close').on('click', function() {
                $('#dbfb-preview-modal').fadeOut(200);
                setTimeout(function() { $('#dbfb-preview-btn').trigger('focus'); }, 250);
            });
            
            $('#dbfb-preview-modal').on('click', function(e) {
                if (e.target === this) {
                    $(this).fadeOut(200);
                    setTimeout(function() { $('#dbfb-preview-btn').trigger('focus'); }, 250);
                }
            });
            
            // Escape key closes preview modal
            $(document).on('keydown', function(e) {
                if (e.key === 'Escape' && $('#dbfb-preview-modal').is(':visible')) {
                    $('#dbfb-preview-modal').fadeOut(200);
                    setTimeout(function() { $('#dbfb-preview-btn').trigger('focus'); }, 250);
                }
            });
            
            // Focus trap for preview modal
            $('#dbfb-preview-modal').on('keydown', function(e) {
                if (e.key !== 'Tab') return;
                var $focusable = $(this).find('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])').filter(':visible');
                var $first = $focusable.first();
                var $last = $focusable.last();
                if (e.shiftKey && document.activeElement === $first[0]) {
                    e.preventDefault();
                    $last.trigger('focus');
                } else if (!e.shiftKey && document.activeElement === $last[0]) {
                    e.preventDefault();
                    $first.trigger('focus');
                }
            });
        },
        
        showPreview: function() {
            let html = '';
            
            this.fields.forEach(field => {
                if (field.type === 'hidden') return; // 2.15.0: non visibile
                if (field.type === 'divider') {
                    html += '<div style="margin:20px 0;"><hr></div>';
                    return;
                }
                if (field.type === 'html') {
                    html += '<div style="margin-bottom:15px; line-height:1.6;">' + (field.content || '') + '</div>';
                    return;
                }
                if (field.type === 'image') {
                    if (field.image_url) {
                        html += '<div style="margin-bottom:15px; text-align:center;"><img src="' + this.escapeHtml(field.image_url) + '" alt="' + this.escapeHtml(field.image_alt || '') + '" style="max-width:100%; border-radius:4px;"></div>';
                    }
                    return;
                }
                
                const req = field.required ? ' <span style="color:#d63638;">*</span>' : '';
                html += '<div style="margin-bottom:18px;">';
                html += '<label style="display:block; margin-bottom:6px; font-weight:500;">' + this.escapeHtml(field.label) + req + '</label>';
                
                switch (field.type) {
                    case 'textarea':
                        html += '<textarea style="width:100%; padding:10px; border:1px solid #ddd; border-radius:4px; min-height:100px;" placeholder="' + this.escapeHtml(field.placeholder || '') + '" disabled></textarea>';
                        break;
                    case 'select':
                        html += '<select style="width:100%; padding:10px; border:1px solid #ddd; border-radius:4px;" disabled><option>Seleziona...</option>';
                        (field.options || []).forEach(opt => {
                            html += '<option>' + this.escapeHtml(opt) + '</option>';
                        });
                        html += '</select>';
                        break;
                    case 'checkbox':
                        (field.options || []).forEach(opt => {
                            html += '<div style="margin-bottom:5px;"><label style="font-weight:normal;"><input type="checkbox" disabled> ' + this.escapeHtml(opt) + '</label></div>';
                        });
                        break;
                    case 'radio':
                        (field.options || []).forEach(opt => {
                            html += '<div style="margin-bottom:5px;"><label style="font-weight:normal;"><input type="radio" disabled> ' + this.escapeHtml(opt) + '</label></div>';
                        });
                        break;
                    default:
                        html += '<input type="' + field.type + '" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:4px;" placeholder="' + this.escapeHtml(field.placeholder || '') + '" disabled>';
                }
                
                html += '</div>';
            });
            
            // GDPR
            if ($('#dbfb-enable-gdpr').is(':checked')) {
                const gdprText = $('#dbfb-gdpr-text').val() || 'Acconsento al trattamento dei dati personali';
                html += '<div style="margin-bottom:18px;"><label style="font-weight:normal;"><input type="checkbox" disabled> ' + this.escapeHtml(gdprText) + ' <span style="color:#d63638;">*</span></label></div>';
            }
            
            // Submit button
            const submitText = $('#dbfb-submit-text').val() || 'Invia';
            // 2.12.0: l'anteprima usa i colori effettivi del form (Aspetto).
            const colors = DBFBAppearance.effective($('.dbfb-appearance').first());
            html += '<div style="margin-top:20px;"><button type="button" style="padding:12px 30px; background:' + colors.primary + '; color:' + colors.buttonText + '; border:none; border-radius:4px; font-size:16px; cursor:default;">' + this.escapeHtml(submitText) + '</button></div>';
            
            $('#dbfb-preview-content').html(html);
            $('#dbfb-preview-modal').fadeIn(200);
            setTimeout(function() { $('#dbfb-preview-close').trigger('focus'); }, 250);
        },
        
        addField: function(type) {
            const id = 'field_' + Date.now();
            const field = {
                id: id,
                type: type,
                label: this.getFieldLabel(type),
                placeholder: '',
                required: false,
                options: ['select', 'radio', 'checkbox'].includes(type) ? ['Opzione 1', 'Opzione 2'] : [],
                content: type === 'html' ? '<p>Inserisci qui il tuo testo</p>' : '',
                image_url: '',
                image_alt: '',
                conditions: { enabled: false, action: 'show', logic: 'all', rules: [] },
                file_extensions: type === 'file' ? 'jpg,jpeg,png,gif,pdf,doc,docx,xls,xlsx,zip' : '',
                file_max_size: type === 'file' ? 5 : 0,
                file_multiple: false,
                prefill_param: '',
                default_value: ''
            };
            
            this.fields.push(field);
            this.renderField(field);
            this.updateEmptyState();
            
            $('.dbfb-field-item[data-id="' + id + '"]').addClass('open');
        },
        
        renderField: function(field) {
            const html = `
                <div class="dbfb-field-item" data-id="${field.id}" data-type="${field.type}">
                    <div class="dbfb-field-header">
                        <div class="dbfb-field-title">
                            <span class="dashicons ${this.getFieldIcon(field.type)}"></span>
                            <span class="field-label">${field.label}</span>
                        </div>
                        <div class="dbfb-field-actions">
                            <button type="button" class="dbfb-field-toggle" title="Impostazioni">
                                <span class="dashicons dashicons-admin-generic"></span>
                            </button>
                            <button type="button" class="dbfb-field-delete delete" title="Elimina">
                                <span class="dashicons dashicons-trash"></span>
                            </button>
                        </div>
                    </div>
                    <div class="dbfb-field-settings">
                        ${this.getFieldSettings(field)}
                    </div>
                </div>
            `;
            
            $('#dbfb-fields-container').append(html);
        },
        
        getFieldSettings: function(field) {
            if (field.type === 'divider') {
                return `
                    <div class="dbfb-field-row">
                        <p class="description">Questo elemento aggiunge una linea separatrice nel form.</p>
                    </div>
                `;
            }
            
            if (field.type === 'pagebreak') {
                return `
                    <div class="dbfb-field-row">
                        <p class="description">Divide il form in più pagine. I campi prima di questo elemento saranno nello step precedente, quelli dopo nello step successivo. L'utente vedrà una barra di progresso e i bottoni Indietro/Avanti.</p>
                    </div>
                `;
            }
            
            if (field.type === 'html') {
                return `
                    <div class="dbfb-field-row">
                        <label>Contenuto HTML/Testo</label>
                        <textarea class="field-content" rows="5">${this.escapeHtml(field.content || '')}</textarea>
                        <p class="description">Puoi usare HTML per formattazione (es: &lt;strong&gt;, &lt;em&gt;, &lt;a&gt;)</p>
                    </div>
                `;
            }
            
            if (field.type === 'file') {
                let html = `
                    <div class="dbfb-field-row">
                        <label>Etichetta</label>
                        <input type="text" class="field-label-input" value="${this.escapeHtml(field.label)}">
                    </div>
                    <div class="dbfb-field-row">
                        <label>Estensioni ammesse</label>
                        <input type="text" class="field-file-extensions" value="${this.escapeHtml(field.file_extensions || 'jpg,jpeg,png,gif,pdf,doc,docx,xls,xlsx,zip')}">
                        <p class="description">Separate da virgola, senza punto (es: jpg,png,pdf)</p>
                    </div>
                    <div class="dbfb-field-row">
                        <label>Dimensione massima (MB)</label>
                        <input type="number" class="field-file-max-size" value="${field.file_max_size || 5}" min="1" max="50" style="width:80px;">
                    </div>
                    <div class="dbfb-field-row">
                        <label>
                            <input type="checkbox" class="field-file-multiple" ${field.file_multiple ? 'checked' : ''}>
                            Consenti file multipli
                        </label>
                    </div>
                    <div class="dbfb-field-row">
                        <label>
                            <input type="checkbox" class="field-required" ${field.required ? 'checked' : ''}>
                            Campo obbligatorio
                        </label>
                    </div>
                `;
                html += this.getConditionsHTML(field);
                return html;
            }
            
            if (field.type === 'hidden') {
                return `
                    <div class="dbfb-field-row">
                        <label>Etichetta</label>
                        <input type="text" class="field-label-input" value="${this.escapeHtml(field.label)}">
                        <p class="description">Non è mostrata nel form: serve a riconoscere il valore in Risposte, CSV, email e webhook.</p>
                    </div>
                    <div class="dbfb-field-row">
                        <label>Valore</label>
                        <input type="text" class="field-default-value" value="${this.escapeHtml(field.default_value || '')}" maxlength="500" placeholder="es. hero">
                        <p class="description">Valore inviato se l'URL non contiene il parametro qui sotto.</p>
                    </div>
                    ${this.getPrefillHTML(field)}
                    <div class="dbfb-field-row">
                        <p class="description">Il valore arriva dalla pagina o dall'URL, quindi chiunque può cambiarlo: usalo per statistiche (es. da quale pulsante arriva la richiesta), non per dati di cui fidarsi. Gli indirizzi email nell'URL vengono sempre ignorati.</p>
                    </div>
                `;
            }

            if (field.type === 'image') {
                return `
                    <div class="dbfb-field-row">
                        <label>URL Immagine</label>
                        <div style="display: flex; gap: 10px;">
                            <input type="text" class="field-image-url" value="${this.escapeHtml(field.image_url || '')}" style="flex:1;">
                            <button type="button" class="button dbfb-select-image">Seleziona</button>
                        </div>
                    </div>
                    <div class="dbfb-field-row">
                        <label>Testo alternativo (alt)</label>
                        <input type="text" class="field-image-alt" value="${this.escapeHtml(field.image_alt || '')}">
                    </div>
                    ${field.image_url ? `<div class="dbfb-image-preview"><img src="${this.escapeHtml(field.image_url)}" style="max-width:200px;"></div>` : ''}
                `;
            }
            
            let html = `
                <div class="dbfb-field-row">
                    <label>Etichetta</label>
                    <input type="text" class="field-label-input" value="${this.escapeHtml(field.label)}">
                </div>
            `;
            
            if (!['checkbox', 'radio'].includes(field.type)) {
                html += `
                    <div class="dbfb-field-row">
                        <label>Placeholder</label>
                        <input type="text" class="field-placeholder" value="${this.escapeHtml(field.placeholder || '')}">
                    </div>
                `;
            }
            
            if (['select', 'radio', 'checkbox'].includes(field.type)) {
                html += `
                    <div class="dbfb-field-row">
                        <label>Opzioni</label>
                        <div class="dbfb-options-list">
                            ${(field.options || []).map(opt => this.getOptionHTML(opt)).join('')}
                        </div>
                        <button type="button" class="button dbfb-add-option">+ Aggiungi opzione</button>
                    </div>
                `;
            }
            
            html += `
                <div class="dbfb-field-row">
                    <label>
                        <input type="checkbox" class="field-required" ${field.required ? 'checked' : ''}>
                        Campo obbligatorio
                    </label>
                </div>
            `;

            // 2.15.0: precompilazione da URL, solo per i tipi ammessi.
            if ((dbfb.prefill_types || []).includes(field.type)) {
                html += this.getPrefillHTML(field);
            }
            
            // Logica condizionale
            html += this.getConditionsHTML(field);
            
            return html;
        },
        
        // 2.15.0: impostazione "Parametro URL per precompilare".
        getPrefillHTML: function(field) {
            const param = this.normalizePrefillParam(field.prefill_param || '');
            const sample = field.type === 'date' ? '2026-11-01' : (field.type === 'number' ? '2' : 'valore');
            return `
                <div class="dbfb-field-row">
                    <label>Parametro URL per precompilare</label>
                    <input type="text" class="field-prefill-param" value="${this.escapeHtml(param)}" maxlength="40" placeholder="es. arrivo" data-sample="${sample}">
                    <p class="description dbfb-prefill-hint">${this.prefillHint(param, sample)}</p>
                </div>
            `;
        },

        normalizePrefillParam: function(value) {
            return String(value).toLowerCase().replace(/[^a-z0-9_\-]/g, '').slice(0, 40);
        },

        prefillHint: function(param, sample) {
            if (!param) return 'Facoltativo. Lettere minuscole, numeri, - e _. Con un parametro il campo si compila da un link, es. <code>?arrivo=' + this.escapeHtml(sample) + '</code>.';
            return 'Esempio di link: <code>…/pagina/?' + this.escapeHtml(param) + '=' + this.escapeHtml(sample) + '</code>. Valori non validi per il campo vengono ignorati.';
        },

        getConditionsHTML: function(field) {
            if (field.type === 'hidden') return ''; // non visibile: niente condizioni proprie
            const conditions = field.conditions || { enabled: false, action: 'show', logic: 'all', rules: [] };
            const otherFields = this.fields.filter(f => f.id !== field.id && !['divider','html','image'].includes(f.type));
            
            if (otherFields.length === 0) {
                return ''; // No fields to create conditions against
            }
            
            let html = `
                <div class="dbfb-field-row dbfb-conditions-section">
                    <div class="dbfb-conditions-header">
                        <label>
                            <input type="checkbox" class="field-conditions-enabled" ${conditions.enabled ? 'checked' : ''}>
                            <strong>Logica condizionale</strong>
                        </label>
                    </div>
                    <div class="dbfb-conditions-body" style="${conditions.enabled ? '' : 'display:none;'}">
                        <div class="dbfb-conditions-config" style="margin: 10px 0; display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                            <select class="field-conditions-action" style="width:auto;">
                                <option value="show" ${conditions.action === 'show' ? 'selected' : ''}>Mostra</option>
                                <option value="hide" ${conditions.action === 'hide' ? 'selected' : ''}>Nascondi</option>
                            </select>
                            <span>questo campo se</span>
                            <select class="field-conditions-logic" style="width:auto;">
                                <option value="all" ${conditions.logic === 'all' ? 'selected' : ''}>tutte</option>
                                <option value="any" ${conditions.logic === 'any' ? 'selected' : ''}>almeno una</option>
                            </select>
                            <span>delle seguenti condizioni sono vere:</span>
                        </div>
                        <div class="dbfb-conditions-rules">
            `;
            
            if (conditions.rules && conditions.rules.length) {
                conditions.rules.forEach(rule => {
                    html += this.getConditionRuleHTML(rule, otherFields);
                });
            }
            
            html += `
                        </div>
                        <button type="button" class="button dbfb-add-condition-rule" style="margin-top: 8px;">+ Aggiungi condizione</button>
                    </div>
                </div>
            `;
            
            return html;
        },
        
        getConditionRuleHTML: function(rule, otherFields) {
            rule = rule || { field: '', operator: 'equals', value: '' };
            
            let fieldOptions = otherFields.map(f => 
                `<option value="${f.id}" ${rule.field === f.id ? 'selected' : ''}>${this.escapeHtml(f.label)}</option>`
            ).join('');
            
            const operators = [
                ['equals', 'è uguale a'],
                ['not_equals', 'è diverso da'],
                ['contains', 'contiene'],
                ['not_contains', 'non contiene'],
                ['empty', 'è vuoto'],
                ['not_empty', 'non è vuoto'],
                ['greater_than', 'è maggiore di'],
                ['less_than', 'è minore di']
            ];
            
            let operatorOptions = operators.map(([val, label]) => 
                `<option value="${val}" ${rule.operator === val ? 'selected' : ''}>${label}</option>`
            ).join('');
            
            const hideValue = ['empty', 'not_empty'].includes(rule.operator);
            
            return `
                <div class="dbfb-condition-rule" style="display: flex; gap: 6px; align-items: center; margin-bottom: 6px; flex-wrap: wrap;">
                    <select class="condition-field" style="flex: 1; min-width: 120px;">
                        <option value="">— Seleziona campo —</option>
                        ${fieldOptions}
                    </select>
                    <select class="condition-operator" style="width: auto; min-width: 120px;">
                        ${operatorOptions}
                    </select>
                    <input type="text" class="condition-value" value="${this.escapeHtml(rule.value || '')}" 
                           placeholder="Valore" style="flex: 1; min-width: 100px; ${hideValue ? 'display:none;' : ''}">
                    <button type="button" class="dbfb-remove-condition-rule" title="Rimuovi" style="background:none; border:none; cursor:pointer; color:#d63638; padding:5px;">
                        <span class="dashicons dashicons-no-alt"></span>
                    </button>
                </div>
            `;
        },
        
        getOptionHTML: function(value) {
            return `
                <div class="dbfb-option-item">
                    <input type="text" class="field-option" value="${this.escapeHtml(value)}">
                    <button type="button" class="dbfb-remove-option" title="Rimuovi">
                        <span class="dashicons dashicons-no-alt"></span>
                    </button>
                </div>
            `;
        },
        
        updateFieldData: function($item) {
            const id = $item.data('id');
            const field = this.fields.find(f => f.id === id);
            
            if (field) {
                const labelInput = $item.find('.field-label-input').val();
                if (labelInput !== undefined) field.label = labelInput;
                
                field.placeholder = $item.find('.field-placeholder').val() || '';
                field.required = $item.find('.field-required').is(':checked');
                
                const options = [];
                $item.find('.field-option').each(function() {
                    const val = $(this).val().trim();
                    if (val) options.push(val);
                });
                if (options.length) field.options = options;
                
                field.content = $item.find('.field-content').val() || '';
                field.image_url = $item.find('.field-image-url').val() || '';
                field.image_alt = $item.find('.field-image-alt').val() || '';
                field.file_extensions = $item.find('.field-file-extensions').val() || '';
                field.file_max_size = parseInt($item.find('.field-file-max-size').val()) || 5;
                field.file_multiple = $item.find('.field-file-multiple').is(':checked');
                // 2.15.0
                const $prefill = $item.find('.field-prefill-param');
                field.prefill_param = $prefill.length ? this.normalizePrefillParam($prefill.val() || '') : '';
                if ($prefill.length) {
                    $item.find('.dbfb-prefill-hint').html(this.prefillHint(field.prefill_param, $prefill.data('sample') || 'valore'));
                }
                field.default_value = $item.find('.field-default-value').val() || '';
                
                // Logica condizionale
                const condEnabled = $item.find('.field-conditions-enabled').is(':checked');
                const rules = [];
                $item.find('.dbfb-condition-rule').each(function() {
                    const $rule = $(this);
                    const ruleField = $rule.find('.condition-field').val();
                    if (ruleField) {
                        rules.push({
                            field: ruleField,
                            operator: $rule.find('.condition-operator').val() || 'equals',
                            value: $rule.find('.condition-value').val() || ''
                        });
                    }
                });
                field.conditions = {
                    enabled: condEnabled,
                    action: $item.find('.field-conditions-action').val() || 'show',
                    logic: $item.find('.field-conditions-logic').val() || 'all',
                    rules: rules
                };
                
                if (labelInput !== undefined) {
                    $item.find('.dbfb-field-title .field-label').text(field.label);
                }
            }
        },
        
        reorderFields: function() {
            const newOrder = [];
            $('#dbfb-fields-container .dbfb-field-item').each((i, el) => {
                const id = $(el).data('id');
                const field = this.fields.find(f => f.id === id);
                if (field) newOrder.push(field);
            });
            this.fields = newOrder;
        },
        
        updateEmptyState: function() {
            const $container = $('#dbfb-fields-container');
            if (this.fields.length === 0) {
                if (!$container.find('.empty-message').length) {
                    $container.addClass('empty').html('<p class="empty-message">Trascina i campi qui per costruire il form</p>');
                }
            } else {
                $container.removeClass('empty').find('.empty-message').remove();
            }
        },
        
        getFieldLabel: function(type) {
            const labels = {
                'text': 'Campo testo',
                'email': 'Email',
                'textarea': 'Area testo',
                'select': 'Menu a tendina',
                'checkbox': 'Checkbox',
                'radio': 'Scelta singola',
                'tel': 'Telefono',
                'number': 'Numero',
                'date': 'Data',
                'url': 'URL',
                'html': 'Testo statico',
                'image': 'Immagine',
                'divider': 'Separatore',
                'file': 'Upload file',
                'hidden': 'Campo nascosto',
                'pagebreak': 'Cambio pagina'
            };
            return labels[type] || 'Campo';
        },
        
        getFieldIcon: function(type) {
            const icons = {
                'text': 'dashicons-editor-textcolor',
                'email': 'dashicons-email',
                'textarea': 'dashicons-editor-paragraph',
                'select': 'dashicons-arrow-down-alt2',
                'checkbox': 'dashicons-yes',
                'radio': 'dashicons-marker',
                'tel': 'dashicons-phone',
                'number': 'dashicons-editor-ol',
                'date': 'dashicons-calendar-alt',
                'url': 'dashicons-admin-links',
                'html': 'dashicons-text',
                'image': 'dashicons-format-image',
                'divider': 'dashicons-minus',
                'file': 'dashicons-paperclip',
                'hidden': 'dashicons-hidden',
                'pagebreak': 'dashicons-editor-break'
            };
            return icons[type] || 'dashicons-admin-generic';
        },
        
        escapeHtml: function(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        },
        
        saveForm: function() {
            const title = $('#dbfb-form-title').val();
            
            if (!title) {
                alert('Inserisci un titolo per il form');
                return;
            }
            
            const settings = {
                submit_text: $('#dbfb-submit-text').val(),
                language: $('#dbfb-language').val() || '',
                success_message: $('#dbfb-success-message').val(),
                after_submit: $('input[name="dbfb-after-submit"]:checked').val() || 'message',
                redirect_url: $('#dbfb-redirect-url').val(),
                track_attribution: $('#dbfb-track-attribution').is(':checked'),
                enable_captcha: $('#dbfb-enable-captcha').is(':checked'),
                enable_honeypot: $('#dbfb-enable-honeypot').is(':checked'),
                enable_gdpr: $('#dbfb-enable-gdpr').is(':checked'),
                gdpr_text: $('#dbfb-gdpr-text').val(),
                gdpr_link: $('#dbfb-gdpr-link').val(),
                gdpr_intentionally_disabled: $('#dbfb-gdpr-intentional').is(':checked'),
                rate_limit_enabled: $('#dbfb-rate-limit-enabled').is(':checked'),
                rate_limit_max: $('#dbfb-rate-limit-max').val(),
                rate_limit_window: $('#dbfb-rate-limit-window').val(),
                send_confirmation: $('#dbfb-send-confirmation').is(':checked'),
                confirmation_subject: $('#dbfb-confirmation-subject').val(),
                confirmation_message: $('#dbfb-confirmation-message').val(),
                confirmation_documents: $('#dbfb-confirmation-documents .dbfb-document-item').map(function() {
                    return parseInt($(this).data('id'), 10);
                }).get(),
                send_admin_notification: $('#dbfb-send-admin-notification').is(':checked'),
                admin_email: $('#dbfb-admin-email').val(),
                admin_subject: $('#dbfb-admin-subject').val(),
                admin_message: $('#dbfb-admin-message').val(),
                enable_webhook: $('#dbfb-enable-webhook').is(':checked'),
                webhook_url: $('#dbfb-webhook-url').val(),
                webhook_secret: $('#dbfb-webhook-secret').val(),
                webhook_on_revoke: $('#dbfb-webhook-on-revoke').is(':checked'),
                // 2.16.0: consensi facoltativi
                optional_consents: $('#dbfb-consent-defs .dbfb-consent-def').map(function() {
                    const $d = $(this);
                    return {
                        key: $d.find('.dbfb-consent-key').val(),
                        text: $d.find('.dbfb-consent-text').val(),
                        purpose: $d.find('.dbfb-consent-purpose').val(),
                        privacy_url: $d.find('.dbfb-consent-url').val()
                    };
                }).get(),
                color_bg: $('#dbfb-color-bg').val(),
                color_primary: $('#dbfb-color-primary').val(),
                color_text: $('#dbfb-color-text').val()
            };
            
            const $btn = $('#dbfb-save-form');
            $btn.prop('disabled', true).text('Salvataggio...');
            
            $.post(dbfb.ajax_url, {
                action: 'dbfb_save_form',
                nonce: dbfb.nonce,
                form_id: this.formId,
                title: title,
                fields: JSON.stringify(this.fields),
                settings: JSON.stringify(settings)
            })
            .done((response) => {
                if (response.success) {
                    this.formId = response.data.form_id;
                    $('#dbfb-form-id').val(this.formId);
                    $('.dbfb-shortcode').text('[dbfb_form id="' + this.formId + '"]').css('opacity', 1);
                    
                    const $notice = $('<div class="dbfb-notice">' + response.data.message + '</div>');
                    $('.dbfb-wrap').prepend($notice);
                    setTimeout(() => $notice.fadeOut(300, function() { $(this).remove(); }), 3000);
                } else {
                    alert(response.data.message || dbfb.strings.error);
                }
            })
            .fail(() => {
                alert(dbfb.strings.error);
            })
            .always(() => {
                $btn.prop('disabled', false).text('Salva Form');
            });
        }
    };

    // =========================================================
    // ASPETTO (2.12.0): color picker, anteprima, contrasto WCAG.
    // La logica dei colori derivati replica DBFB_Appearance (PHP).
    // =========================================================
    const DBFBAppearance = {
        init: function() {
            if (!$.fn.wpColorPicker) return;
            $('.dbfb-appearance').each((i, el) => {
                const $box = $(el);
                const update = () => this.update($box);
                $box.find('.dbfb-color-input').wpColorPicker({
                    change: () => setTimeout(update, 0),
                    clear: () => setTimeout(update, 0)
                });
                $box.on('input change', '.dbfb-color-input', update);
                update();
            });
        },

        normalize: function(c) {
            c = String(c || '').trim().toLowerCase();
            if (/^#[0-9a-f]{3}$/.test(c)) c = '#' + c[1] + c[1] + c[2] + c[2] + c[3] + c[3];
            return /^#[0-9a-f]{6}$/.test(c) ? c : '';
        },

        value: function($box, key) {
            return this.normalize($box.find('[data-color-key="' + key + '"]').val())
                || this.normalize($box.attr('data-inherit-' + key));
        },

        luminance: function(hex) {
            const rgb = [1, 3, 5].map(i => parseInt(hex.substr(i, 2), 16) / 255)
                .map(c => c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4));
            return 0.2126 * rgb[0] + 0.7152 * rgb[1] + 0.0722 * rgb[2];
        },

        contrast: function(a, b) {
            const la = this.luminance(a), lb = this.luminance(b);
            return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05);
        },

        effective: function($box) {
            const bg = this.value($box, 'bg');
            const pageBg = bg || '#ffffff';
            const primary = this.value($box, 'primary') || '#0056b3';
            const text = this.value($box, 'text') || '#1a1a1a';
            const buttonText = this.contrast(primary, '#ffffff') >= this.contrast(primary, '#000000') ? '#ffffff' : '#000000';
            const link = this.contrast(primary, pageBg) >= 4.5 ? primary : text;
            return { bg: bg, pageBg: pageBg, primary: primary, text: text, buttonText: buttonText, link: link };
        },

        update: function($box) {
            const c = this.effective($box);
            const $preview = $box.find('.dbfb-appearance-preview');
            $preview.css({ background: c.pageBg, color: c.text });
            $preview.find('.dbfb-appearance-preview-link').css('color', c.link);
            $preview.find('.dbfb-appearance-preview-button').css({ background: c.primary, color: c.buttonText });

            const ratio = this.contrast(c.text, c.pageBg);
            let msg = '';
            if (ratio < 4.5) {
                const tpl = c.bg ? dbfb.strings.contrast_low : dbfb.strings.contrast_low_white;
                msg = tpl.replace('%s', ratio.toFixed(1).replace('.', ','));
            }
            $box.find('.dbfb-appearance-warning').text(msg).toggle(msg !== '');
        }
    };

    // =========================================================
    // SEGNAPOSTO EMAIL (2.12.0): elenco cliccabile dei segnaposto
    // reali del form, inseriti nel punto del cursore.
    // =========================================================
    const DBFBPlaceholders = {
        signature: null,
        layoutTypes: ['divider', 'html', 'image', 'pagebreak'],

        render: function(force) {
            const fields = (DBFB.fields || []).filter(f => !this.layoutTypes.includes(f.type));
            const signature = JSON.stringify(fields.map(f => [f.id, f.label]));
            // Ridisegna solo se i campi sono cambiati: ricreare i pulsanti
            // durante un click farebbe perdere il click stesso.
            if (!force && signature === this.signature) return;
            this.signature = signature;

            $('.dbfb-placeholder-list').each(function() {
                const $list = $(this);
                const fixed = [
                    ['{riepilogo_dati}', dbfb.strings.ph_summary],
                    ['{form_titolo}', dbfb.strings.ph_form_title],
                    ['{sito}', dbfb.strings.ph_site],
                    ['{data}', dbfb.strings.ph_date],
                    ['{privacy_url}', dbfb.strings.ph_privacy_url]
                ];
                if ($list.data('context') === 'confirmation') fixed.push(['{documenti}', dbfb.strings.ph_documents]);
                // 2.16.0: consensi facoltativi
                if ($list.data('context') === 'confirmation') fixed.push(['{revoca_consenso}', dbfb.strings.ph_revoke]);
                if ($list.data('context') === 'admin') fixed.push(['{consensi}', dbfb.strings.ph_consents]);
                if ($list.data('context') === 'admin') fixed.push(['{ip}', dbfb.strings.ph_ip]);

                const $fields = $('<div class="dbfb-placeholder-group"></div>');
                if (fields.length) {
                    $fields.append($('<span class="dbfb-placeholder-group-title"></span>').text(dbfb.strings.ph_fields));
                    fields.forEach(f => $fields.append(DBFBPlaceholders.chip('{campo:' + f.id + '}', f.label || f.id)));
                }
                const $general = $('<div class="dbfb-placeholder-group"></div>')
                    .append($('<span class="dbfb-placeholder-group-title"></span>').text(dbfb.strings.ph_general));
                fixed.forEach(p => $general.append(DBFBPlaceholders.chip(p[0], p[1])));

                // 2.17.0: segnaposto della provenienza, solo con l'opzione attiva.
                const $utm = $('<div class="dbfb-placeholder-group"></div>');
                if ($('#dbfb-track-attribution').is(':checked')) {
                    $utm.append($('<span class="dbfb-placeholder-group-title"></span>').text(dbfb.strings.ph_attribution));
                    ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'].forEach(k => $utm.append(DBFBPlaceholders.chip('{' + k + '}', k)));
                    $utm.append(DBFBPlaceholders.chip('{pagina_form}', dbfb.strings.ph_landing));
                }

                $list.empty().append($fields, $general, $utm);
            });
        },

        chip: function(token, label) {
            return $('<button type="button" class="button button-small dbfb-placeholder-chip"></button>')
                .attr('data-token', token)
                .attr('title', token)
                .text(label);
        },

        insert: function(el, token) {
            const start = typeof el.selectionStart === 'number' ? el.selectionStart : el.value.length;
            const end = typeof el.selectionEnd === 'number' ? el.selectionEnd : start;
            el.value = el.value.slice(0, start) + token + el.value.slice(end);
            el.focus();
            el.setSelectionRange(start + token.length, start + token.length);
            $(el).trigger('change');
        },

        init: function() {
            if (!$('.dbfb-placeholder-list').length) return;
            this.render(true);

            $(document).on('mouseenter focusin', '.dbfb-placeholder-list', () => this.render(false));
            // 2.17.0: i segnaposto UTM compaiono/spariscono con l'opzione.
            $(document).on('change', '#dbfb-track-attribution', () => this.render(true));

            // Ricorda se l'ultimo campo usato era l'oggetto o il messaggio.
            $(document).on('focus', '.dbfb-settings-content input[type="text"], .dbfb-settings-content textarea', function() {
                $(this).closest('.dbfb-settings-content').data('dbfbLastField', this);
            });

            $(document).on('click', '.dbfb-placeholder-chip', function(e) {
                e.preventDefault();
                const $list = $(this).closest('.dbfb-placeholder-list');
                const last = $list.closest('.dbfb-settings-content').data('dbfbLastField');
                const allowed = [$list.data('target'), $list.data('subject')];
                const el = last && allowed.includes(last.id) ? last : document.getElementById($list.data('target'));
                if (el) DBFBPlaceholders.insert(el, $(this).data('token'));
            });
        }
    };

    $(document).ready(function() {
        if ($('#dbfb-form-builder').length) {
            DBFB.init();
        }
        DBFBAppearance.init();
        DBFBPlaceholders.init();
        
        // Gestione selezione template
        $(document).on('click', '.dbfb-use-template', function(e) {
            e.preventDefault();
            var template = $(this).data('template');
            var $btn = $(this);
            
            if (template === 'blank') {
                $('.dbfb-templates-section').slideUp(300);
                $('.dbfb-builder-section').slideDown(300);
                return;
            }
            
            $btn.prop('disabled', true).text('Creazione...');
            
            $.post(dbfb.ajax_url, {
                action: 'dbfb_create_from_template',
                nonce: dbfb.nonce,
                template: template
            })
            .done(function(response) {
                if (response.success && response.data.redirect) {
                    window.location.href = response.data.redirect;
                } else {
                    alert(response.data.message || 'Errore');
                    $btn.prop('disabled', false).text('Usa template');
                }
            })
            .fail(function() {
                alert('Errore durante la creazione del form');
                $btn.prop('disabled', false).text('Usa template');
            });
        });
    });

})(jQuery);
