<?php

// Customize the dashboard login screen

add_action( 'login_enqueue_scripts', function () {
    ?>
    <style>
        #login h1 a {
            background-image: url('<?php echo esc_url( get_theme_file_uri( 'assets/img/logo/fullname/small.png' ) ); ?>');
            background-size: contain;
            background-position: center;
            background-repeat: no-repeat;
            width: 100%;
            height: 124px; /* adjust to fit your logo */
        }
    </style>
    <?php
} );

add_filter( 'login_headerurl', function () {
    return home_url();
} );

add_filter( 'login_headertext', function () {
    return get_bloginfo( 'name' );
} );