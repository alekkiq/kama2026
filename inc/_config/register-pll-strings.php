<?php

/**
 * Registers polylang strings for translation
 *
 * These strings can be edited from the Polylang settings page in the WordPress admin.
 *
 * @package KaMA_Theme
 * @since 1.0.0
 */

function kama_strings(): array {
    return [
        // key                        => [ source text, group ]

        // Header
        'header_home_label'           => [ 'Etusivulle', 'Header' ],
        'header_menu_toggle_label'    => [ 'Avaa päävalikko', 'Header' ],
        'header_navigation_label'     => [ 'Päävalikko', 'Header' ],
        'header_language_label'       => [ 'Kieli / Language', 'Header' ],

        // Page side menu
        'side_menu_label'             => [ 'Alasivuvalikko', 'Sidemenu' ],
        'side_navigation_label'       => [ 'Alasivunavigaatio', 'Sidemenu' ],

        // Socials menu
        'socials_heading'             => [ 'Seuraa meitä', 'Common' ],
        'socials_nav_label'           => [ 'Sosiaalinen media', 'Common' ],

        // Footer
        'footer_contact_heading'      => [ 'Yhteystiedot', 'Footer' ],
        'footer_hours_heading'        => [ 'Toimiston aukioloajat', 'Footer' ],
        'footer_hours_tba'            => [ 'Tulevat toimiston aukioloajat ilmoitetaan myöhemmin', 'Footer' ],
        'footer_billing_heading'      => [ 'Laskutustiedot', 'Footer' ],
        'footer_billing_vat'          => [ 'Y-tunnus', 'Footer' ],
        'footer_billing_address'      => [ 'Verkkolaskuosoite', 'Footer' ],
        'footer_billing_broker_name'  => [ 'Välittäjä', 'Footer' ],
        'footer_billing_broker_number'=> [ 'Välittäjätunnus', 'Footer' ],
        'footer_copyright'            => [ 'Copyright', 'Footer' ],
        'footer_credits'              => [ 'Tiedot', 'Footer' ],

        'scroll_top_label'            => [ 'Palaa alkuun', 'Common' ],
        'read_more'                   => [ 'Lue lisää', 'Common' ],
        'previous'                    => [ 'Edellinen', 'Common' ],
        'next'                        => [ 'Seuraava', 'Common' ],

        // Posts/Events
        'attachments'                 => [ 'Liitteet', 'Post' ],
        'attachments_intro'           => [ 'Julkaisun liitetiedostot', 'Post' ],
        'download'                    => [ 'Lataa', 'Post' ],
        'keywords'                    => [ 'Avainsanat', 'Post' ],
        'reading_minutes'             => [ 'minuutti', 'Post' ],

        // Events
        'event_date'                  => [ 'Päivämäärä', 'Event' ],
        'event_time'                  => [ 'Kellonaika', 'Event' ],
        'event_location'              => [ 'Paikka', 'Event' ],

        // Contact / billing info
        'email_common'                => [ 'Koko hallituksen tavoittava sähköpostiosoite', 'Contact' ],
        'email_advocacy'              => [ 'Edunvalvonnan sähköpostiosoite', 'Contact' ],
        'email_board_member'          => [ 'Hallituslaisten sähköpostiosoitteet ovat muotoa', 'Contact' ],
        'location'                    => [ 'Sijainti', 'Contact' ],
        'address'                     => [ 'Osoite', 'Contact' ],
        'directions'                  => [ 'Reittiohjeet kampukselle', 'Contact' ],
        'follow_us'                   => [ 'KaMA:n somet', 'Contact' ],

        'association_name'            => [ 'Yhdistyksen nimi', 'Billing' ],
        'vat_number'                  => [ 'Y-tunnus', 'Billing' ],
        'invoicing_address'           => [ 'Verkkolaskuosoite', 'Billing'],
        'broker_name'                 => [ 'Välittäjä', 'Billing' ],
        'broker_number'               => [ 'Välittäjänumero', 'Billing' ],

        // 404
        'page_not_found'              => [ 'Sivua ei löytynyt', '404' ],
        'back_to_home'                => [ 'Palaa etusivulle', '404' ],
    ];
}

add_action('init', function () {
    if (!function_exists('pll_register_string')) return;

    foreach (kama_strings() as $key => [$value, $group]) {
        pll_register_string($key, $value, $group );
    }
});

function kama_lang(): string {
    $lang = function_exists("pll_current_language") ? pll_current_language() : false;
    return $lang ?: (function_exists("pll_default_language") ? pll_default_language() : "fi");
}

function kama_languages(): array {
    if (!function_exists('pll_the_languages')) return [];
    return array_values(pll_the_languages(['raw' => 1]) ?: []);
}
function kama_pll(string $key): string {
    $source = kama_strings()[ $key ][0] ?? $key;   // unknown key: show the key itself
    return function_exists( 'pll__' ) ? pll__( $source ) : $source;
}