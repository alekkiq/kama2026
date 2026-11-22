<?php

if ( ! function_exists( 'kama_cache_headers' ) ) {
    /**
     * Add an Expires & a Cache-Control Header.
     *
     * @param int $seconds_to_cache default to 900 (15min).
     *
     * @return void
     */
    function kama_cache_headers( $seconds_to_cache = 900 ) {
        $ts = gmdate( 'D, d M Y H:i:s', time() + $seconds_to_cache ) . ' GTM';

        if ( ! is_user_logged_in() ) {
            header( 'Expires: ' . $ts );
            header( 'Cache-control: max-age=' . $seconds_to_cache );
        }
    }
}