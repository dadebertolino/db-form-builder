<?php
/**
 * Plugin Name: DB Form Builder
 * Plugin URI: https://www.davidebertolino.it
 * Description: Form builder con drag & drop, logica condizionale, reCAPTCHA gated dal consenso, email personalizzabili, export CSV con header esplicativi. Privacy by design: IP hashato, retention con pulizia allegati, snapshot fields, integrazione DSAR WordPress + DB Privacy Hub, informativa privacy per singolo form, monitoraggio conformità consenso GDPR. Webhook async con retry + HMAC signing.
 * Version: 2.26.0
 * Author: Davide Bertolino
 * Author URI: https://www.davidebertolino.it
 * Text Domain: db-form-builder
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * License: GPL v2 or later
 */

if (!defined('ABSPATH')) exit;

define('DBFB_VERSION', '2.26.0');
define('DBFB_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('DBFB_PLUGIN_URL', plugin_dir_url(__FILE__));
define('DBFB_PLUGIN_FILE', __FILE__);

/*
 * Privacy capabilities (per references/PRIVACY-INTEGRATION.md):
 *  - Personal data:        YES — submission in wp_dbfb_submissions, allegati in
 *                          uploads/dbfb/ (accesso diretto negato, download solo
 *                          da admin), payload webhook in wp_dbfb_webhook_deliveries
 *  - Third-party scripts:  YES — Google reCAPTCHA (opzionale), caricato lato
 *                          client solo dopo il consenso (categoria filtrabile
 *                          via dbfb_recaptcha_category, default 'marketing')
 *  - User consent:         YES — checkbox GDPR per form, prova del consenso
 *                          (art. 7.1) salvata nelle colonne gdpr_consent_*;
 *                          consensi facoltativi per voce (2.16.0) in
 *                          wp_dbfb_consents con revoca (art. 7.3) via link firmato
 *  - DSAR-aware:           YES — DBFB_Privacy_DSAR (exporter + eraser)
 *  - Hub-aware:            YES — dbph_processing_register (incl. dbfb_marketing),
 *                          dbph_user_data_exporters/erasers, dbph_consents_register
 *                          (sorgenti dbfb_form_consents e dbfb_marketing_consents)
 */

/**
 * Marker letto dal DB Privacy Hub (DBPH_Policy_Generator::has_dbfb_dsar()) per
 * decidere se inserire la menzione "procedura DSAR semplificata" nella sezione
 * "Diritti dell'interessato" della Privacy Policy generata. Esposto da DBFB
 * 2.5.0+ ma reso esplicito come costante a partire dalla 2.9.0.
 */
define('DBFB_DSAR_AVAILABLE', true);

// Componente condiviso (2.13.0): aggiornamenti automatici da GitHub Releases.
require_once DBFB_PLUGIN_DIR . 'inc/class-updater.php';
if (class_exists('DB_GitHub_Updater')) {
    new DB_GitHub_Updater(__FILE__, 'dadebertolino', 'db-form-builder');
}

// Includes
require_once DBFB_PLUGIN_DIR . 'inc/class-i18n.php';
require_once DBFB_PLUGIN_DIR . 'inc/class-core.php';
require_once DBFB_PLUGIN_DIR . 'inc/class-builder.php';
require_once DBFB_PLUGIN_DIR . 'inc/class-submit.php';
require_once DBFB_PLUGIN_DIR . 'inc/class-submissions.php';
// Accesso unico alla tabella delle risposte (2.19.0).
require_once DBFB_PLUGIN_DIR . 'inc/class-submissions-repository.php';
// Collegamenti risposta → oggetti esterni, es. ordini WooCommerce (2.24.0).
require_once DBFB_PLUGIN_DIR . 'inc/class-links.php';
// API REST dbfb/v1 e capability per consultare le risposte (2.20.0).
require_once DBFB_PLUGIN_DIR . 'inc/class-roles.php';
require_once DBFB_PLUGIN_DIR . 'inc/class-rest.php';
// Web app (PWA) delle risposte su /dbfb-app/ (2.21.0).
require_once DBFB_PLUGIN_DIR . 'inc/class-app.php';
// Identità del sito nella web app: nome, colore, icona (2.25.0).
require_once DBFB_PLUGIN_DIR . 'inc/class-app-branding.php';
// Notifiche delle nuove risposte: Web Push (senza librerie), ntfy, Telegram (2.22.0).
require_once DBFB_PLUGIN_DIR . 'inc/class-web-push.php';
require_once DBFB_PLUGIN_DIR . 'inc/class-notifications.php';
require_once DBFB_PLUGIN_DIR . 'inc/class-email.php';
require_once DBFB_PLUGIN_DIR . 'inc/class-prefill.php';
require_once DBFB_PLUGIN_DIR . 'inc/class-consents.php';
require_once DBFB_PLUGIN_DIR . 'inc/class-attribution.php';
require_once DBFB_PLUGIN_DIR . 'inc/class-import-export.php';
// Aspetto (2.12.0): colori del frontend come variabili CSS.
require_once DBFB_PLUGIN_DIR . 'inc/class-appearance.php';
require_once DBFB_PLUGIN_DIR . 'inc/class-settings.php';
require_once DBFB_PLUGIN_DIR . 'inc/class-gutenberg.php';
require_once DBFB_PLUGIN_DIR . 'inc/class-widget.php';
// Privacy declarations: si aggancia al filter unificato dbph_processing_register
// del DB Privacy Hub e, per retrocompatibilità, anche al filter legacy
// dbseo_processing_register del SEO Manager 1.2.x. Inerte se nessuno dei due
// plugin è installato.
require_once DBFB_PLUGIN_DIR . 'inc/class-privacy-declarations.php';
// Privacy DSAR: integra le DSAR di WordPress (Tools → Export/Erase
// Personal Data) per le submission che contengono l'email richiesta.
// Si aggancia al filter Hub (dbph_user_data_exporters/erasers) se presente,
// con fallback ai filter core di WordPress per funzionamento standalone.
require_once DBFB_PLUGIN_DIR . 'inc/class-privacy-dsar.php';
// Admin notice (2.10.0): segnala i form pubblicati che non richiedono il
// consenso al trattamento dati e che non sono stati esplicitamente marcati
// come "consenso intenzionalmente disabilitato".
require_once DBFB_PLUGIN_DIR . 'inc/class-gdpr-compliance-notice.php';
// Webhook delivery system (2.7.0): retry async, HMAC signing, dead-letter.
require_once DBFB_PLUGIN_DIR . 'inc/class-webhook.php';

// WooCommerce (2.23.0): compatibilità con l'archiviazione ordini ad alte
// prestazioni (HPOS) e modulo caricato solo con WooCommerce attivo.
add_action('before_woocommerce_init', function () {
    if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', DBFB_PLUGIN_FILE, true);
    }
});
add_action('plugins_loaded', function () {
    if (!class_exists('WooCommerce')) return;
    require_once DBFB_PLUGIN_DIR . 'inc/woo/class-woo.php';
    require_once DBFB_PLUGIN_DIR . 'inc/woo/class-woo-order-builder.php';
    DBFB_Woo::init();
    DBFB_Woo_Order_Builder::init();
});

// Init
DB_Form_Builder::get_instance();
