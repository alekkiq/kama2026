<?php

/**
 * Create sidebar areas and wigdet relative functionality
 *
 * @link https://developer.wordpress.org/themes/functionality/sidebars/#registering-a-sidebar
 *
 * @package KaMA_Theme
 */

/**
 * Register: Sidebars
 */
add_action(
    'widgets_init',
    function() {
        register_sidebar(
            array(
                'name'          => esc_html_x( 'Footer', 'admin UI: widget area', 'ka' ),
                'id'            => 'footer',
                'description'   => esc_html_x( 'Add widgets here.', 'admin UI: widget area', 'ka' ),
                'before_widget' => '<div id="%1$s" class="widget nested-list-reset ph3 ph4-m ph5-l w-third-ns %2$s">',
                'after_widget'  => '</div>',
                'before_title'  => '<p class="widget__title mt0 mb0 ttu tracked f6 fw7 lh-copy">',
                'after_title'   => '</p>',
            )
        );
    }
);

/**
 * Add widgets to Timber context
 */
add_action( 'after_setup_theme', function () {
    add_filter('timber/context', function ($context) {
        $sidebars_widgets = wp_get_sidebars_widgets();
        $context['widgets'] = [];

        foreach ($sidebars_widgets as $sidebar_id => $widget_ids) {
            if ($sidebar_id === 'wp_inactive_widgets' || empty($widget_ids)) continue;

            $context['widgets'][$sidebar_id] = [];

            foreach ($widget_ids as $widget_id) {
                $widget_object = $GLOBALS['wp_registered_widgets'][$widget_id] ?? null;
                if (!$widget_object) continue;

                preg_match('/^(.+)-(\d+)$/', $widget_id, $matches);
                $id_base = $matches[1] ?? null;
                $number = $matches[2] ?? null;

                $instance_data = get_option("widget_{$id_base}");
                $instance = $instance_data[$number] ?? [];

                ob_start();
                the_widget($widget_object['callback'][0]::class, $instance, [
                    'widget_id'     => $widget_id,
                    'before_widget' => '',
                    'after_widget'  => '',
                    'before_title'  => '',
                    'after_title'   => '',
                ]);
                $rendered = ob_get_clean();

                // Sanitize name (remove number suffix if needed)
                $name = sanitize_title($widget_id);

                $context['widgets'][$sidebar_id][$name] = $rendered;
            }
        }


        return $context;
    });

} );