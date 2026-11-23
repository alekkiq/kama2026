<?php

/**
 * Registration of options pages
 *
 * @package KaMA_Theme
 * @since 3.5.0
 */

defined("ABSPATH") || exit;

/* Top-level "Association info", which is now the Contact page */
kama_register_options_page([
    'page_title'    => 'Yhteystiedot',
    'menu_title'    => 'Yhteystiedot',
    'submenu_title' => 'Yhteystiedot',
    'menu_slug'     => 'association-contact',
    'capability'    => 'edit_posts',
    'icon_url'      => 'dashicons-admin-settings',
    'position'      => 59,
    'sections'      => [
        [
            'title'  => 'Yhteystiedot',
            'fields' => [
                [ 'name' => 'email',    'label' => 'Hallituksen sähköpostiosoite', 'type' => 'email' ],
                [ 'name' => 'advocacy_email', 'label' => 'Edunvalvonnan sähköpostiosoite', 'type' => 'email', 'placeholder' => 'edunvalvonta@kamary.fi' ],
                [ 'name' => 'board_member_email', 'label' => 'Hallituslaisten sähköpostit', 'type' => 'email', 'placeholder' => 'etunimi.sukunimi@kamary.fi' ],
                [ 'name' => 'campus',   'label' => 'Kampus & sijainti kampuksella', 'placeholder' => 'esim. Metropolia Karamalmin kampus, 5. kerros, KMD567' ],
                [ 'name' => 'street',   'label' => 'Katuosoite' ],
                [ 'name' => 'postcode', 'label' => 'Postinumero' ],
                [ 'name' => 'city',     'label' => 'Kaupunki' ],
                [ 'name' => 'directions', 'label' => 'Reittiohje', 'placeholder' => 'Google Maps linkki kokonaisena' ]
            ],
        ],
    ],
]);

/* Subpage: billing info */
kama_register_options_page([
    'page_title'  => 'Laskutustiedot',
    'menu_slug'   => 'association-info',
    'parent_slug' => 'association-contact',
    'sections'    => [
        [
            'title'  => 'Laskutustiedot',
            'fields' => [
                [ 'name' => 'association_name',  'label' => 'Yhdistyksen nimi' ],
                [ 'name' => 'vat_number',        'label' => 'Y-tunnus' ],
                [ 'name' => 'invoicing_address', 'label' => 'Verkkolaskuosoite' ],
                [ 'name' => 'broker_name',       'label' => 'Välittäjä (nimi)' ],
                [ 'name' => 'broker_number',     'label' => 'Välittäjätunnus' ],
            ],
        ],
    ],
]);

/* Subpage: office hours */
kama_register_options_page([
    'page_title'  => 'Toimiston aukioloajat',
    'menu_slug'   => 'association-office-hours',
    'parent_slug' => 'association-contact',
    'sections'    => [
        [
            'title'  => 'Toimiston aukioloajat',
            'fields' => [
                [ 'name' => 'office_season_en', 'label' => 'Lukukausi (EN)', 'placeholder' => 'Autumn 2026' ],
                [ 'name' => 'office_season_fi', 'label' => 'Lukukausi (FI)', 'placeholder' => 'Syksy 2026' ],
                [ 'name' => 'office_hours_shown', 'label' => 'Montako näytetään korkeintaan (Footer)?', 'type' => 'number' ],
                [ 'name' => 'office_start', 'label' => 'Alkaa',    'type' => 'time' ],
                [ 'name' => 'office_end',   'label' => 'Päättyy',  'type' => 'time' ],
                [
                    'name'         => 'office_dates',
                    'label'        => 'Päivämäärät',
                    'type'         => 'textarea',
                    'rows'         => 10,
                    'instructions' => 'Lisää toimiston aukiolopäiviä tähän 1 per rivi muodossa <code>YYYY-MM-DD</code>. Väärässä muodossa olevia aikoja ei näytetä, ja menneet ajat otetaan automaattisesti pois näkyvistä.',
                    'placeholder'  => "2026-09-09\n2026-09-24",
                    'sanitize_callback' => function ($value) {
                        $dates = [];
                        foreach (preg_split('/\R/', (string) $value) as $line) {
                            $line = trim($line);
                            $d    = DateTime::createFromFormat('!Y-m-d', $line);
                            if ($d && $d->format('Y-m-d') === $line) {
                                $dates[] = $line;
                            }
                        }
                        $dates = array_unique($dates);
                        sort($dates);
                        return implode("\n", $dates);
                    },
                ],
            ],
        ],
    ],
]);

kama_register_options_page([
    'page_title' => 'Ilmoitusbanneri',
    'menu_title' => 'Ilmoitusbanneri',
    'menu_slug'  => 'site-banner',
    'capability' => 'edit_posts',
    'icon_url'   => 'dashicons-megaphone',
    'position'   => 60, // directly below Association info (59)
    'sections'   => [
        [
            'title'  => 'Viesti',
            'fields' => [
                [
                    'name'           => 'banner_enabled',
                    'label'          => 'Näytä banneri',
                    'type'           => 'checkbox',
                    'checkbox_label' => 'Banneri näkyy sivuston ylälaidassa päävalikon yläpuolella',
                ],
                [ 'name' => 'banner_text_fi', 'label' => 'Teksti (FI)' ],
                [ 'name' => 'banner_text_en', 'label' => 'Text (EN)' ],
            ],
        ],
        [
            'title'  => 'Linkki',
            'fields' => [
                [
                    'name'         => 'banner_url',
                    'label'        => 'Linkin osoite',
                    'type'         => 'url',
                    'instructions' => 'Valinnainen. Jos tyhjä, banneri ei ole linkki. <br>Voisi olla esim. linkki Appresso-sivulle, hallitushakulomakkeelle jne.',
                ],
                [
                    'name'         => 'banner_link_external',
                    'label'        => 'Ulkoinen linkki',
                    'type'         => 'checkbox',
                    'instructions' => 'Ruksi tämä, jos linkki johtaa muualle kun tämän sivuston sivulle',
                ],
                [ 'name' => 'banner_link_text_fi', 'label' => 'Linkin teksti (FI)' ],
                [ 'name' => 'banner_link_text_en', 'label' => 'Linkin teksti (EN)' ],
            ],
        ],
        [
            'title'  => 'Ajastus',
            'fields' => [
                [ 'name' => 'banner_start', 'label' => 'Näytä alkaen', 'type' => 'date', 'instructions' => 'Valinnainen. Banneri tulee näkyviin tästä päivästä. Jos tyhjä, banneri näkyy heti.' ],
                [ 'name' => 'banner_end',   'label' => 'Näytä asti',   'type' => 'date', 'instructions' => 'Valinnainen. Banneri piilotetaan tämän päivän jälkeen.' ],
            ],
        ],
    ],
]);