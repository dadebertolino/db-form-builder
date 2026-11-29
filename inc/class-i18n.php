<?php
if (!defined('ABSPATH')) exit;

/**
 * Lingua del form (2.26.0).
 *
 * Ogni form può avere una lingua diversa da quella del sito (impostazione
 * "language"), ad esempio un modulo inglese su un sito italiano. Durante il
 * render del form e l'elaborazione dell'invio il plugin passa a quella lingua
 * con switch_to_locale(): etichette di sistema, messaggi di validazione e di
 * risposta ed email di conferma all'utente escono nella lingua del form.
 * Le parti destinate all'amministratore (riepilogo e notifica) restano nella
 * lingua del sito.
 *
 * Le traduzioni sono nella cartella languages/ del plugin
 * (db-form-builder-{locale}.mo). Le lingue selezionabili sono quelle con un
 * file di traduzione, più l'italiano (lingua delle stringhe sorgente).
 */
class DBFB_I18n {

    /** Locale del sito al momento del cambio (per tornare alla lingua del sito). */
    private static $site_locale = null;

    /** Quante volte abbiamo cambiato lingua (per restore annidati). */
    private static $switched = 0;

    public static function init() {
        add_action('init', [__CLASS__, 'load_textdomain'], 1);
    }

    public static function load_textdomain() {
        load_plugin_textdomain('db-form-builder', false, dirname(plugin_basename(DBFB_PLUGIN_FILE)) . '/languages');
    }

    /**
     * Lingue selezionabili per un form: codice locale => nome.
     *
     * @return array<string,string>
     */
    public static function available_locales() {
        $out = ['it_IT' => 'Italiano'];
        foreach ((array) glob(DBFB_PLUGIN_DIR . 'languages/db-form-builder-*.mo') as $file) {
            if (preg_match('/db-form-builder-([a-z]{2,3}(?:_[A-Z]{2})?)\.mo$/', (string) $file, $m)) {
                $out[$m[1]] = self::locale_name($m[1]);
            }
        }
        return $out;
    }

    private static function locale_name($locale) {
        $names = [
            'en_US' => 'English',
            'en_GB' => 'English (UK)',
            'de_DE' => 'Deutsch',
            'fr_FR' => 'Français',
            'es_ES' => 'Español',
        ];
        return $names[$locale] ?? $locale;
    }

    /**
     * Valida il valore dell'impostazione "language": '' = lingua del sito.
     *
     * @param mixed $value
     * @return string
     */
    public static function sanitize_locale($value) {
        $value = is_string($value) ? trim($value) : '';
        return isset(self::available_locales()[$value]) ? $value : '';
    }

    /**
     * Locale del form, '' se coincide con quella del sito o non è impostata.
     *
     * @param array $form_settings
     * @return string
     */
    public static function form_locale($form_settings) {
        $locale = self::sanitize_locale($form_settings['language'] ?? '');
        if ($locale === '' || $locale === determine_locale()) {
            return '';
        }
        return $locale;
    }

    /**
     * Passa alla lingua del form, se diversa da quella corrente.
     * Va chiuso con restore() quando la lingua è cambiata (ritorno true).
     *
     * @param array $form_settings
     * @return bool True se la lingua è stata cambiata.
     */
    public static function switch_to_form_locale($form_settings) {
        $locale = self::form_locale($form_settings);
        if ($locale === '') {
            return false;
        }
        if (self::$switched === 0) {
            self::$site_locale = determine_locale();
        }
        if (!switch_to_locale($locale)) {
            return false;
        }
        self::$switched++;
        return true;
    }

    /**
     * Torna alla lingua precedente (da chiamare solo dopo uno switch riuscito).
     */
    public static function restore() {
        if (self::$switched > 0) {
            restore_previous_locale();
            self::$switched--;
        }
    }

    /**
     * Esegue $callback nella lingua del sito anche se il form ha cambiato lingua
     * (riepilogo e notifica per l'amministratore).
     *
     * @param callable $callback
     * @return mixed
     */
    public static function in_site_locale(callable $callback) {
        if (self::$switched === 0 || !self::$site_locale) {
            return $callback();
        }
        $back = switch_to_locale(self::$site_locale);
        try {
            return $callback();
        } finally {
            if ($back) {
                restore_previous_locale();
            }
        }
    }

    /**
     * Stringhe dell'interfaccia usate da frontend.js, nella lingua corrente.
     *
     * @return array<string,string>
     */
    public static function js_strings() {
        return [
            'file_type' => __('Formato non ammesso', 'db-form-builder'),
            /* translators: %s: dimensione massima in MB */
            'file_too_large' => __('File troppo grande (max %s MB)', 'db-form-builder'),
            /* translators: %s: nome del file */
            'remove_file' => __('Rimuovi %s', 'db-form-builder'),
            'file_errors' => __('Correggi gli errori nei file allegati prima di inviare.', 'db-form-builder'),
            'generic_error' => __('Si è verificato un errore. Riprova.', 'db-form-builder'),
            'recaptcha_error' => __('Errore reCAPTCHA. Ricarica la pagina e riprova.', 'db-form-builder'),
            'recaptcha_required' => __('Completa la verifica "Non sono un robot"', 'db-form-builder'),
            'recaptcha_consent' => __('Per inviare il modulo accetta i cookie necessari alla verifica anti-spam.', 'db-form-builder'),
            'recaptcha_loading' => __('Verifica anti-spam in caricamento, riprova tra qualche istante.', 'db-form-builder'),
            'bad_origin' => __('Richiesta non valida: ricarica la pagina e riprova.', 'db-form-builder'),
            'rate_limited' => __('Troppi invii in poco tempo. Riprova tra qualche minuto.', 'db-form-builder'),
            'session_expired' => __('Sessione scaduta: ricarica la pagina e riprova.', 'db-form-builder'),
            'required' => __('Questo campo è obbligatorio', 'db-form-builder'),
            /* translators: 1: passo corrente, 2: numero totale di passi */
            'step_progress' => __('Passo %1$s di %2$s', 'db-form-builder'),
        ];
    }

    /**
     * Attributi del <form> in una lingua diversa da quella della pagina:
     * lang (per le tecnologie assistive) e data-dbfb-strings, che frontend.js
     * preferisce alle stringhe globali. Da chiamare DOPO switch_to_form_locale().
     *
     * @param bool $switched Esito di switch_to_form_locale().
     * @return string Attributi già escapati, o stringa vuota.
     */
    public static function form_attributes($switched) {
        if (!$switched) {
            return '';
        }
        return ' lang="' . esc_attr(str_replace('_', '-', determine_locale())) . '"'
            . ' data-dbfb-strings="' . esc_attr(wp_json_encode(self::js_strings())) . '"';
    }
}
