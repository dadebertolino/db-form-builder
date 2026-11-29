<?php if (!defined('ABSPATH')) exit; ?>

<div class="dbfb-wrap" id="dbfb-form-builder">
    <div class="dbfb-header">
        <h1><?php echo $form_id ? __('Modifica Form', 'db-form-builder') : __('Nuovo Form', 'db-form-builder'); ?></h1>
        <div>
            <?php if ($form_id): ?>
                <button type="button" id="dbfb-preview-btn" class="button" title="<?php _e('Anteprima form', 'db-form-builder'); ?>">
                    <span class="dashicons dashicons-visibility" style="margin-top:3px;"></span> <?php _e('Anteprima', 'db-form-builder'); ?>
                </button>
            <?php endif; ?>
            <a href="<?php echo admin_url('admin.php?page=dbfb-forms'); ?>" class="button">
                &larr; <?php _e('Tutti i Form', 'db-form-builder'); ?>
            </a>
        </div>
    </div>
    
    <?php if (!empty($show_templates)): ?>
    <!-- Selezione Template -->
    <div class="dbfb-templates-section">
        <h2><?php _e('Scegli un template per iniziare', 'db-form-builder'); ?></h2>
        <p class="description"><?php _e('Seleziona un template predefinito o inizia da zero', 'db-form-builder'); ?></p>
        
        <div class="dbfb-templates-grid">
            <div class="dbfb-template-card" data-template="blank">
                <div class="dbfb-template-icon">
                    <span class="dashicons dashicons-plus-alt2"></span>
                </div>
                <h3><?php _e('Form Vuoto', 'db-form-builder'); ?></h3>
                <p><?php _e('Inizia da zero e costruisci il tuo form', 'db-form-builder'); ?></p>
                <button type="button" class="button dbfb-use-template" data-template="blank">
                    <?php _e('Inizia da zero', 'db-form-builder'); ?>
                </button>
            </div>
            
            <?php foreach ($templates as $template_id => $template): ?>
            <div class="dbfb-template-card" data-template="<?php echo esc_attr($template_id); ?>">
                <div class="dbfb-template-icon">
                    <span class="dashicons <?php echo esc_attr($template['icon']); ?>"></span>
                </div>
                <h3><?php echo esc_html($template['name']); ?></h3>
                <p><?php echo esc_html($template['description']); ?></p>
                <button type="button" class="button button-primary dbfb-use-template" data-template="<?php echo esc_attr($template_id); ?>">
                    <?php _e('Usa template', 'db-form-builder'); ?>
                </button>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if (!empty($show_templates)): ?>
    <div class="dbfb-builder-section" style="display: none;">
    <?php endif; ?>
    
    <input type="hidden" id="dbfb-form-id" value="<?php echo esc_attr($form_id); ?>">
    <input type="hidden" id="dbfb-fields-data" value="<?php echo esc_attr(json_encode($form_fields)); ?>">
    
    <div class="dbfb-builder">
        <!-- Sidebar con tipi campo -->
        <div class="dbfb-sidebar">
            <h3><?php _e('Campi disponibili', 'db-form-builder'); ?></h3>
            <div class="dbfb-field-types" id="dbfb-field-types">
                <div class="dbfb-field-type" data-type="text">
                    <span class="dashicons dashicons-editor-textcolor"></span>
                    <span><?php _e('Testo', 'db-form-builder'); ?></span>
                </div>
                <div class="dbfb-field-type" data-type="email">
                    <span class="dashicons dashicons-email"></span>
                    <span><?php _e('Email', 'db-form-builder'); ?></span>
                </div>
                <div class="dbfb-field-type" data-type="textarea">
                    <span class="dashicons dashicons-editor-paragraph"></span>
                    <span><?php _e('Area testo', 'db-form-builder'); ?></span>
                </div>
                <div class="dbfb-field-type" data-type="select">
                    <span class="dashicons dashicons-arrow-down-alt2"></span>
                    <span><?php _e('Menu tendina', 'db-form-builder'); ?></span>
                </div>
                <div class="dbfb-field-type" data-type="checkbox">
                    <span class="dashicons dashicons-yes"></span>
                    <span><?php _e('Checkbox', 'db-form-builder'); ?></span>
                </div>
                <div class="dbfb-field-type" data-type="radio">
                    <span class="dashicons dashicons-marker"></span>
                    <span><?php _e('Scelta singola', 'db-form-builder'); ?></span>
                </div>
                <div class="dbfb-field-type" data-type="tel">
                    <span class="dashicons dashicons-phone"></span>
                    <span><?php _e('Telefono', 'db-form-builder'); ?></span>
                </div>
                <div class="dbfb-field-type" data-type="number">
                    <span class="dashicons dashicons-editor-ol"></span>
                    <span><?php _e('Numero', 'db-form-builder'); ?></span>
                </div>
                <div class="dbfb-field-type" data-type="date">
                    <span class="dashicons dashicons-calendar-alt"></span>
                    <span><?php _e('Data', 'db-form-builder'); ?></span>
                </div>
                <div class="dbfb-field-type" data-type="url">
                    <span class="dashicons dashicons-admin-links"></span>
                    <span><?php _e('URL', 'db-form-builder'); ?></span>
                </div>
                <div class="dbfb-field-type" data-type="file">
                    <span class="dashicons dashicons-paperclip"></span>
                    <span><?php _e('Upload file', 'db-form-builder'); ?></span>
                </div>
                <div class="dbfb-field-type" data-type="hidden">
                    <span class="dashicons dashicons-hidden"></span>
                    <span><?php _e('Campo nascosto', 'db-form-builder'); ?></span>
                </div>
                
                <div class="dbfb-field-type-divider"><?php _e('Contenuti', 'db-form-builder'); ?></div>
                
                <div class="dbfb-field-type" data-type="html">
                    <span class="dashicons dashicons-text"></span>
                    <span><?php _e('Testo/HTML', 'db-form-builder'); ?></span>
                </div>
                <div class="dbfb-field-type" data-type="image">
                    <span class="dashicons dashicons-format-image"></span>
                    <span><?php _e('Immagine', 'db-form-builder'); ?></span>
                </div>
                <div class="dbfb-field-type" data-type="divider">
                    <span class="dashicons dashicons-minus"></span>
                    <span><?php _e('Separatore', 'db-form-builder'); ?></span>
                </div>
                <div class="dbfb-field-type" data-type="pagebreak">
                    <span class="dashicons dashicons-editor-break"></span>
                    <span><?php _e('Cambio pagina', 'db-form-builder'); ?></span>
                </div>
            </div>
        </div>
        
        <!-- Canvas -->
        <div class="dbfb-main">
            <div class="dbfb-canvas">
                <div class="dbfb-canvas-header">
                    <input type="text" id="dbfb-form-title" placeholder="<?php _e('Titolo del form', 'db-form-builder'); ?>" 
                           value="<?php echo esc_attr($form ? $form->post_title : ''); ?>">
                </div>
                <div class="dbfb-fields-container" id="dbfb-fields-container">
                    <!-- I campi vengono inseriti qui via JS -->
                </div>
            </div>
            
            <!-- Impostazioni Form -->
            <div class="dbfb-settings-panel">
                <h3><?php _e('Impostazioni Form', 'db-form-builder'); ?></h3>
                <div class="dbfb-settings-content">
                    <div class="dbfb-settings-row">
                        <label for="dbfb-submit-text"><?php _e('Testo pulsante invio', 'db-form-builder'); ?></label>
                        <input type="text" id="dbfb-submit-text" value="<?php echo esc_attr($form_settings['submit_text']); ?>">
                    </div>

                    <?php // 2.26.0: lingua del form ?>
                    <div class="dbfb-settings-row">
                        <label for="dbfb-language"><?php _e('Lingua del form', 'db-form-builder'); ?></label>
                        <select id="dbfb-language">
                            <option value=""><?php _e('Lingua del sito', 'db-form-builder'); ?></option>
                            <?php foreach (DBFB_I18n::available_locales() as $dbfb_locale => $dbfb_locale_name) : ?>
                                <option value="<?php echo esc_attr($dbfb_locale); ?>" <?php selected($form_settings['language'] ?? '', $dbfb_locale); ?>><?php echo esc_html($dbfb_locale_name); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php _e('Lingua dei testi di sistema del form (campi obbligatori, messaggi di errore, link all\'informativa) e delle risposte all\'utente. Utile per un form in inglese su un sito italiano. I testi che scrivi tu (etichette, messaggio di successo, email di conferma) vanno scritti direttamente in questa lingua. La notifica all\'amministratore resta nella lingua del sito.', 'db-form-builder'); ?></p>
                    </div>
                    
                    <div class="dbfb-settings-row">
                        <label for="dbfb-success-message"><?php _e('Messaggio di successo', 'db-form-builder'); ?></label>
                        <textarea id="dbfb-success-message"><?php echo esc_textarea($form_settings['success_message']); ?></textarea>
                    </div>

                    <?php // 2.15.0: messaggio oppure redirect dopo l'invio ?>
                    <div class="dbfb-settings-row">
                        <fieldset>
                            <legend><?php _e('Dopo l\'invio', 'db-form-builder'); ?></legend>
                            <label>
                                <input type="radio" name="dbfb-after-submit" value="message" <?php checked($form_settings['after_submit'] !== 'redirect'); ?>>
                                <?php _e('Mostra il messaggio di successo', 'db-form-builder'); ?>
                            </label><br>
                            <label>
                                <input type="radio" name="dbfb-after-submit" value="redirect" <?php checked($form_settings['after_submit'], 'redirect'); ?>>
                                <?php _e('Reindirizza a una pagina', 'db-form-builder'); ?>
                            </label>
                        </fieldset>
                    </div>
                    <div class="dbfb-settings-row" id="dbfb-redirect-row" <?php if ($form_settings['after_submit'] !== 'redirect') echo 'hidden'; ?>>
                        <label for="dbfb-redirect-url"><?php _e('URL di destinazione', 'db-form-builder'); ?></label>
                        <input type="text" id="dbfb-redirect-url" value="<?php echo esc_attr($form_settings['redirect_url']); ?>" placeholder="/grazie/">
                        <p class="description"><?php _e('Una pagina di questo sito, come path (/grazie/) o URL completo. Il messaggio di successo viene mostrato per un istante prima del cambio pagina e l\'evento JavaScript dbfb:submitted parte prima del redirect.', 'db-form-builder'); ?></p>
                    </div>

                    <?php // 2.17.0: provenienza della campagna ?>
                    <div class="dbfb-settings-row">
                        <label>
                            <input type="checkbox" id="dbfb-track-attribution" <?php checked(!empty($form_settings['track_attribution'])); ?>>
                            <?php _e('Registra la provenienza della campagna (UTM)', 'db-form-builder'); ?>
                        </label>
                        <p class="description"><?php _e('Salva con la risposta i parametri utm_source, utm_medium, utm_campaign, utm_term e utm_content presenti nell\'URL della pagina del form, più il percorso della pagina. Si leggono solo dall\'URL al momento dell\'invio: nulla viene salvato sul dispositivo del visitatore, quindi non serve il consenso cookie. Se il visitatore arriva su un\'altra pagina e poi raggiunge il form navigando, gli UTM non vengono registrati.', 'db-form-builder'); ?></p>
                    </div>
                    
                    <?php 
                    $global_settings = DB_Form_Builder::get_global_settings();
                    $captcha_available = !empty($global_settings['recaptcha_site_key']) && !empty($global_settings['recaptcha_secret_key']);
                    ?>
                    
                    <div class="dbfb-settings-row">
                        <label>
                            <input type="checkbox" id="dbfb-enable-captcha" <?php checked(!empty($form_settings['enable_captcha'])); ?> <?php disabled(!$captcha_available); ?>>
                            <?php _e('Abilita protezione anti-spam (reCAPTCHA)', 'db-form-builder'); ?>
                        </label>
                        <?php if (!$captcha_available): ?>
                            <p class="description" style="color: #d63638;">
                                <?php printf(__('Configura prima le chiavi reCAPTCHA nelle <a href="%s">Impostazioni</a>', 'db-form-builder'), admin_url('admin.php?page=dbfb-settings')); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Sicurezza & Privacy -->
            <div class="dbfb-settings-panel">
                <h3><?php _e('Sicurezza & Privacy', 'db-form-builder'); ?></h3>
                <div class="dbfb-settings-content">
                    <div class="dbfb-settings-row">
                        <label>
                            <input type="checkbox" id="dbfb-enable-honeypot" <?php checked(!empty($form_settings['enable_honeypot'])); ?>>
                            <?php _e('Honeypot anti-spam (invisibile, alternativa a reCAPTCHA)', 'db-form-builder'); ?>
                        </label>
                        <p class="description"><?php _e('Aggiunge un campo nascosto che solo i bot compilano. Nessun impatto visivo.', 'db-form-builder'); ?></p>
                    </div>
                    
                    <div class="dbfb-settings-row">
                        <label>
                            <input type="checkbox" id="dbfb-enable-gdpr" <?php checked(!empty($form_settings['enable_gdpr'])); ?>>
                            <?php _e('Checkbox accettazione privacy / GDPR', 'db-form-builder'); ?>
                        </label>
                    </div>
                    
                    <div class="dbfb-settings-row" id="dbfb-gdpr-options" style="<?php echo empty($form_settings['enable_gdpr']) ? 'display:none;' : ''; ?> margin-left: 25px;">
                        <div style="margin-bottom: 10px;">
                            <label for="dbfb-gdpr-text"><?php _e('Testo del consenso', 'db-form-builder'); ?></label>
                            <input type="text" id="dbfb-gdpr-text" value="<?php echo esc_attr($form_settings['gdpr_text']); ?>" style="width:100%; max-width:500px;">
                        </div>
                        <div>
                            <label for="dbfb-gdpr-link"><?php _e('Link all\'informativa privacy', 'db-form-builder'); ?></label>
                            <input type="url" id="dbfb-gdpr-link" value="<?php echo esc_attr($form_settings['gdpr_link'] ?? ''); ?>" placeholder="https://..." style="width:100%; max-width:500px;">
                            <p class="description" style="margin-top:4px">
                                <?php
                                $wp_privacy_url = function_exists('get_privacy_policy_url') ? get_privacy_policy_url() : '';
                                if (!empty($wp_privacy_url)) {
                                    printf(
                                        /* translators: %s: URL della privacy policy globale di WP */
                                        esc_html__('Lascia vuoto per usare l\'informativa globale di WordPress (%s). Compila per puntare a un\'informativa specifica del form (es. modulo candidature, modulo iscrizione newsletter).', 'db-form-builder'),
                                        '<a href="' . esc_url($wp_privacy_url) . '" target="_blank">' . esc_html($wp_privacy_url) . '</a>'
                                    );
                                } else {
                                    esc_html_e('Compila per linkare l\'informativa privacy specifica del form. Se vuoto e non hai impostato la pagina Privacy in Impostazioni → Privacy di WordPress, il link non viene mostrato.', 'db-form-builder');
                                }
                                ?>
                            </p>
                        </div>
                    </div>

                    <div class="dbfb-settings-row" id="dbfb-gdpr-intentional-row" style="<?php echo !empty($form_settings['enable_gdpr']) ? 'display:none;' : ''; ?> margin-left: 25px; padding: 10px 12px; background: #fff8e1; border-left: 3px solid #f0b849; border-radius: 3px;">
                        <label>
                            <input type="checkbox" id="dbfb-gdpr-intentional" <?php checked(!empty($form_settings['gdpr_intentionally_disabled'])); ?>>
                            <strong><?php _e('Confermo: questo form non richiede il consenso GDPR (scelta consapevole)', 'db-form-builder'); ?></strong>
                        </label>
                        <p class="description" style="margin: 6px 0 0 25px">
                            <?php _e('Spunta solo se sei certo che il form opera su una base giuridica diversa dal consenso (es. esecuzione di un contratto, legittimo interesse, autenticazione utente preesistente). Quando spuntato, il form non comparirà nell\'avviso "Form senza consenso GDPR" del pannello amministrativo.', 'db-form-builder'); ?>
                        </p>
                    </div>
                    
                    <div class="dbfb-settings-row">
                        <label>
                            <input type="checkbox" id="dbfb-rate-limit-enabled" <?php checked(!empty($form_settings['rate_limit_enabled'])); ?>>
                            <?php _e('Limita invii per IP', 'db-form-builder'); ?>
                        </label>
                    </div>
                    
                    <div class="dbfb-settings-row" id="dbfb-rate-limit-options" style="<?php echo empty($form_settings['rate_limit_enabled']) ? 'display:none;' : ''; ?> margin-left: 25px;">
                        <div style="display: flex; gap: 15px; align-items: center;">
                            <div>
                                <label for="dbfb-rate-limit-max"><?php _e('Max invii', 'db-form-builder'); ?></label>
                                <input type="number" id="dbfb-rate-limit-max" value="<?php echo esc_attr($form_settings['rate_limit_max']); ?>" min="1" max="100" style="width:80px;">
                            </div>
                            <div>
                                <label for="dbfb-rate-limit-window"><?php _e('In minuti', 'db-form-builder'); ?></label>
                                <input type="number" id="dbfb-rate-limit-window" value="<?php echo esc_attr($form_settings['rate_limit_window']); ?>" min="1" max="1440" style="width:80px;">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Consensi facoltativi (2.16.0) -->
            <div class="dbfb-settings-panel">
                <h3><?php _e('Consensi facoltativi', 'db-form-builder'); ?></h3>
                <div class="dbfb-settings-content">
                    <p class="description"><?php _e('Consensi aggiuntivi separati da quello principale (es. marketing, newsletter). Nel form compaiono come caselle mai pre-spuntate e mai obbligatorie: l\'invio non dipende da queste (art. 7.4 GDPR). Per ogni invio si registra la scelta, anche se negativa, con testo, data e versione dell\'informativa.', 'db-form-builder'); ?></p>
                    <div id="dbfb-consent-defs">
                        <?php foreach ((array) $form_settings['optional_consents'] as $consent_def): ?>
                            <div class="dbfb-consent-def" role="group" aria-label="<?php esc_attr_e('Consenso facoltativo', 'db-form-builder'); ?>">
                                <div class="dbfb-consent-def-grid">
                                    <label><?php _e('Testo mostrato', 'db-form-builder'); ?>
                                        <input type="text" class="dbfb-consent-text" value="<?php echo esc_attr($consent_def['text']); ?>" placeholder="<?php esc_attr_e('Acconsento a ricevere offerte e novità via email', 'db-form-builder'); ?>">
                                    </label>
                                    <label><?php _e('Chiave', 'db-form-builder'); ?>
                                        <input type="text" class="dbfb-consent-key" value="<?php echo esc_attr($consent_def['key']); ?>" maxlength="40" placeholder="marketing">
                                    </label>
                                    <label><?php _e('Finalità (per registro e CSV)', 'db-form-builder'); ?>
                                        <input type="text" class="dbfb-consent-purpose" value="<?php echo esc_attr($consent_def['purpose'] ?? ''); ?>" maxlength="255" placeholder="<?php esc_attr_e('Invio di comunicazioni commerciali', 'db-form-builder'); ?>">
                                    </label>
                                    <label><?php _e('Link informativa (facoltativo)', 'db-form-builder'); ?>
                                        <input type="url" class="dbfb-consent-url" value="<?php echo esc_attr($consent_def['privacy_url'] ?? ''); ?>" placeholder="https://">
                                    </label>
                                </div>
                                <button type="button" class="button-link dbfb-remove-consent-def"><?php _e('Rimuovi', 'db-form-builder'); ?></button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <template id="dbfb-consent-def-template">
                        <div class="dbfb-consent-def" role="group" aria-label="<?php esc_attr_e('Consenso facoltativo', 'db-form-builder'); ?>">
                                <div class="dbfb-consent-def-grid">
                                    <label><?php _e('Testo mostrato', 'db-form-builder'); ?>
                                        <input type="text" class="dbfb-consent-text" value="" placeholder="<?php esc_attr_e('Acconsento a ricevere offerte e novità via email', 'db-form-builder'); ?>">
                                    </label>
                                    <label><?php _e('Chiave', 'db-form-builder'); ?>
                                        <input type="text" class="dbfb-consent-key" value="" maxlength="40" placeholder="marketing">
                                    </label>
                                    <label><?php _e('Finalità (per registro e CSV)', 'db-form-builder'); ?>
                                        <input type="text" class="dbfb-consent-purpose" value="" maxlength="255" placeholder="<?php esc_attr_e('Invio di comunicazioni commerciali', 'db-form-builder'); ?>">
                                    </label>
                                    <label><?php _e('Link informativa (facoltativo)', 'db-form-builder'); ?>
                                        <input type="url" class="dbfb-consent-url" value="" placeholder="https://">
                                    </label>
                                </div>
                                <button type="button" class="button-link dbfb-remove-consent-def"><?php _e('Rimuovi', 'db-form-builder'); ?></button>
                            </div>
                    </template>
                    <button type="button" class="button" id="dbfb-add-consent-def">+ <?php _e('Aggiungi consenso', 'db-form-builder'); ?></button>
                    <p class="description"><?php _e('La chiave (minuscole, numeri e _) identifica il consenso in CSV, webhook e registro: se vuota viene ricavata dal testo. Non cambiarla dopo i primi invii. Nell\'email di conferma il segnaposto {revoca_consenso} inserisce il link per revocare; nella notifica admin {consensi} riepiloga le scelte.', 'db-form-builder'); ?></p>
                </div>
            </div>

            <!-- Aspetto (2.12.0) -->
            <div class="dbfb-settings-panel">
                <h3><?php _e('Aspetto', 'db-form-builder'); ?></h3>
                <div class="dbfb-settings-content">
                    <?php
                    $appearance_prefix  = 'dbfb-';
                    $appearance_values  = $form_settings;
                    $appearance_inherit = DB_Form_Builder::get_global_settings();
                    $appearance_empty   = __('Lascia vuoto per usare i colori impostati in Impostazioni → Aspetto del form.', 'db-form-builder');
                    include DBFB_PLUGIN_DIR . 'templates/admin/partials/appearance-fields.php';
                    ?>
                </div>
            </div>

            <!-- Email Conferma Utente -->
            <div class="dbfb-settings-panel">
                <h3><?php _e('Email Conferma Utente', 'db-form-builder'); ?></h3>
                <div class="dbfb-settings-content">
                    <div class="dbfb-settings-row">
                        <label>
                            <input type="checkbox" id="dbfb-send-confirmation" <?php checked(!empty($form_settings['send_confirmation'])); ?>>
                            <?php _e('Invia email di conferma all\'utente', 'db-form-builder'); ?>
                        </label>
                        <p class="description"><?php _e('Richiede un campo Email nel form', 'db-form-builder'); ?></p>
                    </div>
                    
                    <div class="dbfb-settings-row">
                        <label for="dbfb-confirmation-subject"><?php _e('Oggetto', 'db-form-builder'); ?></label>
                        <input type="text" id="dbfb-confirmation-subject" value="<?php echo esc_attr($form_settings['confirmation_subject']); ?>">
                    </div>
                    
                    <div class="dbfb-settings-row">
                        <label for="dbfb-confirmation-message"><?php _e('Messaggio', 'db-form-builder'); ?></label>
                        <textarea id="dbfb-confirmation-message" rows="6"><?php echo esc_textarea($form_settings['confirmation_message']); ?></textarea>
                        <p class="description"><?php _e('Clicca un segnaposto per inserirlo nell\'oggetto o nel messaggio (dove si trova il cursore).', 'db-form-builder'); ?></p>
                        <div class="dbfb-placeholder-list" data-context="confirmation" data-target="dbfb-confirmation-message" data-subject="dbfb-confirmation-subject"></div>
                    </div>

                    <!-- 2.14.0: documenti della Media Library linkati nella conferma -->
                    <div class="dbfb-settings-row">
                        <label id="dbfb-confirmation-documents-label"><?php _e('Documenti da inviare', 'db-form-builder'); ?></label>
                        <ul id="dbfb-confirmation-documents" class="dbfb-documents-list" aria-labelledby="dbfb-confirmation-documents-label">
                            <?php foreach ((array) $form_settings['confirmation_documents'] as $doc_id):
                                $doc_url = wp_get_attachment_url($doc_id);
                                if (!$doc_url) continue;
                                $doc_title = get_post_field('post_title', $doc_id);
                                if ($doc_title === '') $doc_title = wp_basename($doc_url);
                            ?>
                            <li class="dbfb-document-item" data-id="<?php echo esc_attr($doc_id); ?>">
                                <span class="dashicons dashicons-media-default" aria-hidden="true"></span>
                                <a href="<?php echo esc_url($doc_url); ?>" target="_blank" rel="noopener"><?php echo esc_html($doc_title); ?></a>
                                <button type="button" class="button-link dbfb-remove-document" aria-label="<?php echo esc_attr(sprintf(__('Rimuovi %s', 'db-form-builder'), $doc_title)); ?>">
                                    <span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
                                </button>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="button" id="dbfb-add-documents">
                            <span class="dashicons dashicons-paperclip" aria-hidden="true" style="vertical-align: text-bottom;"></span>
                            <?php _e('Aggiungi documenti', 'db-form-builder'); ?>
                        </button>
                        <p class="description"><?php _e('File della Media Library (es. regolamento, brochure, modulo da compilare) inviati come link nel segnaposto {documenti}. Se il segnaposto non è nel messaggio, l\'elenco viene aggiunto in fondo. Attenzione: i file della Media Library sono pubblici, chiunque abbia il link può scaricarli. Non usare per documenti riservati.', 'db-form-builder'); ?></p>
                    </div>

                    <?php if ($form_id): ?>
                    <div class="dbfb-settings-row dbfb-test-email-row">
                        <label><?php _e('Test Email', 'db-form-builder'); ?></label>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <input type="email" id="dbfb-test-confirmation-email" placeholder="email@esempio.com" style="max-width: 250px;">
                            <button type="button" class="button dbfb-send-test-email" data-type="confirmation">
                                <?php _e('Invia Test', 'db-form-builder'); ?>
                            </button>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Email Notifica Admin -->
            <div class="dbfb-settings-panel">
                <h3><?php _e('Email Notifica Amministratore', 'db-form-builder'); ?></h3>
                <div class="dbfb-settings-content">
                    <div class="dbfb-settings-row">
                        <label>
                            <input type="checkbox" id="dbfb-send-admin-notification" <?php checked(!empty($form_settings['send_admin_notification'])); ?>>
                            <?php _e('Invia notifica all\'amministratore', 'db-form-builder'); ?>
                        </label>
                    </div>
                    
                    <div class="dbfb-settings-row">
                        <label for="dbfb-admin-email"><?php _e('Email destinatario', 'db-form-builder'); ?></label>
                        <input type="text" id="dbfb-admin-email" value="<?php echo esc_attr($form_settings['admin_email']); ?>">
                        <p class="description"><?php _e('Puoi inserire più email separate da virgola (es: admin@sito.it, staff@sito.it)', 'db-form-builder'); ?></p>
                    </div>
                    
                    <div class="dbfb-settings-row">
                        <label for="dbfb-admin-subject"><?php _e('Oggetto', 'db-form-builder'); ?></label>
                        <input type="text" id="dbfb-admin-subject" value="<?php echo esc_attr($form_settings['admin_subject']); ?>">
                    </div>
                    
                    <div class="dbfb-settings-row">
                        <label for="dbfb-admin-message"><?php _e('Messaggio', 'db-form-builder'); ?></label>
                        <textarea id="dbfb-admin-message" rows="6"><?php echo esc_textarea($form_settings['admin_message']); ?></textarea>
                        <p class="description"><?php _e('Clicca un segnaposto per inserirlo nell\'oggetto o nel messaggio (dove si trova il cursore).', 'db-form-builder'); ?></p>
                        <div class="dbfb-placeholder-list" data-context="admin" data-target="dbfb-admin-message" data-subject="dbfb-admin-subject"></div>
                    </div>
                    
                    <?php if ($form_id): ?>
                    <div class="dbfb-settings-row dbfb-test-email-row">
                        <label><?php _e('Test Email', 'db-form-builder'); ?></label>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <input type="email" id="dbfb-test-admin-email" placeholder="email@esempio.com" style="max-width: 250px;">
                            <button type="button" class="button dbfb-send-test-email" data-type="admin">
                                <?php _e('Invia Test', 'db-form-builder'); ?>
                            </button>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Webhook -->
            <div class="dbfb-settings-panel">
                <h3><?php _e('Webhook', 'db-form-builder'); ?></h3>
                <div class="dbfb-settings-content">
                    <div class="dbfb-settings-row">
                        <label>
                            <input type="checkbox" id="dbfb-enable-webhook" <?php checked(!empty($form_settings['enable_webhook'])); ?>>
                            <?php _e('Invia dati a URL esterno dopo ogni invio', 'db-form-builder'); ?>
                        </label>
                    </div>

                    <div class="dbfb-settings-row" id="dbfb-webhook-options" style="<?php echo empty($form_settings['enable_webhook']) ? 'display:none;' : ''; ?>">
                        <label for="dbfb-webhook-url"><?php _e('URL Webhook', 'db-form-builder'); ?></label>
                        <input type="url" id="dbfb-webhook-url" value="<?php echo esc_attr($form_settings['webhook_url'] ?? ''); ?>" placeholder="https://esempio.com/webhook">
                        <p class="description">
                            <?php _e('Riceverà un POST JSON con: form_id, form_title, submitted_at, ip, privacy_url, fields (array con id, label, type, value) e raw_data; in più consents (consensi facoltativi) e attribution (provenienza della campagna) quando presenti. Compatibile con Zapier, Make, n8n, endpoint custom.', 'db-form-builder'); ?>
                        </p>

                        <?php // 2.16.0 ?>
                        <label style="margin-top:10px;display:block">
                            <input type="checkbox" id="dbfb-webhook-on-revoke" <?php checked(!empty($form_settings['webhook_on_revoke'])); ?>>
                            <?php _e('Invia anche le revoche dei consensi facoltativi', 'db-form-builder'); ?>
                        </label>
                        <p class="description"><?php _e('Un POST con event: "consent_revoked", submission_id e l\'elenco delle chiavi revocate, per aggiornare CRM e newsletter.', 'db-form-builder'); ?></p>

                        <p class="description" style="margin-top:14px;padding:8px 12px;background:#f0f6fc;border-left:3px solid #0073aa">
                            <strong><?php _e('Affidabilità (2.7.0+):', 'db-form-builder'); ?></strong>
                            <?php _e('Le deliveries vengono inviate in modo asincrono. In caso di errore transient (timeout, 5xx, 429) il sistema ritenta automaticamente fino a 5 volte con backoff esponenziale (1m, 5m, 30m, 2h, 12h). Errori 4xx permanenti vengono marcati come <em>failed</em>. Esauriti i tentativi → <em>dead</em>.', 'db-form-builder'); ?>
                            <a href="<?php echo esc_url(admin_url('admin.php?page=dbfb-webhook-deliveries')); ?>" target="_blank">
                                <?php _e('Vedi Webhook Deliveries →', 'db-form-builder'); ?>
                            </a>
                        </p>

                        <label for="dbfb-webhook-secret" style="margin-top:14px;display:block">
                            <?php _e('Secret HMAC (opzionale)', 'db-form-builder'); ?>
                        </label>
                        <div style="display:flex;gap:6px;align-items:center">
                            <input type="text" id="dbfb-webhook-secret"
                                   value="<?php echo esc_attr($form_settings['webhook_secret'] ?? ''); ?>"
                                   placeholder="<?php esc_attr_e('Lascia vuoto per disabilitare la firma', 'db-form-builder'); ?>"
                                   style="flex:1;font-family:monospace;font-size:11px">
                            <button type="button" id="dbfb-generate-webhook-secret" class="button">
                                <?php _e('🎲 Genera', 'db-form-builder'); ?>
                            </button>
                        </div>
                        <p class="description">
                            <?php _e('Se valorizzato, ogni payload viene firmato con HMAC-SHA256. Il destinatario riceve gli header:', 'db-form-builder'); ?>
                        </p>
                        <pre style="background:#f5f5f5;padding:8px;font-size:11px;border:1px solid #ddd;margin:6px 0">X-DBFB-Timestamp: 1730548200
X-DBFB-Signature: sha256=&lt;hex&gt;
X-DBFB-Delivery-Id: 42
X-DBFB-Attempt: 1</pre>
                        <p class="description">
                            <?php _e('Per verificare la firma sul destinatario:', 'db-form-builder'); ?>
                            <code>signed = timestamp + "." + body</code>;
                            <code>expected = hmac_sha256(secret, signed)</code>;
                            <?php _e('confrontare con la parte dopo <code>sha256=</code> dell\'header X-DBFB-Signature usando un confronto in tempo costante.', 'db-form-builder'); ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Actions -->
            <div class="dbfb-actions">
                <button type="button" id="dbfb-save-form" class="button button-primary button-large">
                    <?php _e('Salva Form', 'db-form-builder'); ?>
                </button>
                
                <?php if ($form_id): ?>
                    <span class="dbfb-shortcode" title="<?php _e('Clicca per copiare', 'db-form-builder'); ?>">
                        [dbfb_form id="<?php echo $form_id; ?>"]
                    </span>
                <?php else: ?>
                    <span class="dbfb-shortcode" style="opacity: 0.5;">
                        <?php _e('Lo shortcode sarà disponibile dopo il salvataggio', 'db-form-builder'); ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php if (!empty($show_templates)): ?>
    </div><!-- .dbfb-builder-section -->
    <?php endif; ?>
</div>

<!-- Modale Anteprima -->
<?php if ($form_id): ?>
<div id="dbfb-preview-modal" role="dialog" aria-modal="true" aria-labelledby="dbfb-preview-title" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.6); z-index:100000;">
    <div style="position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); background:#fff; border-radius:8px; padding:30px; max-width:700px; width:90%; max-height:85vh; overflow-y:auto; box-shadow:0 4px 20px rgba(0,0,0,0.3);">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; border-bottom:1px solid #eee; padding-bottom:10px;">
            <h3 style="margin:0;" id="dbfb-preview-title">
                <span class="dashicons dashicons-visibility" style="margin-right:5px;"></span>
                <?php _e('Anteprima Form', 'db-form-builder'); ?>
            </h3>
            <button type="button" id="dbfb-preview-close" aria-label="<?php _e('Chiudi anteprima', 'db-form-builder'); ?>" style="background:none; border:none; font-size:24px; cursor:pointer; color:#666; min-width:44px; min-height:44px;">&times;</button>
        </div>
        <div id="dbfb-preview-content" style="border:1px solid #eee; border-radius:4px; padding:20px;"></div>
        <p style="margin:15px 0 0; color:#5a5a5a; font-size:12px; text-align:center;">
            <?php _e('Questa è un\'anteprima. Il form non è funzionante in questa modalità.', 'db-form-builder'); ?>
        </p>
    </div>
</div>
<?php endif; ?>
