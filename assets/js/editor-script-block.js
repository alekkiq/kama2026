/**
 * Modify block styles and variations.
 *
 * @since 1.0.0
 */

wp.domReady( function() {
    /**
     * Handle styles.
     */
    wp.blocks.unregisterBlockStyle( 'core/pullquote', 'solid-color' );
    wp.blocks.unregisterBlockStyle( 'core/quote', 'large' );
    wp.blocks.unregisterBlockStyle( 'core/separator', 'wide' );
    wp.blocks.unregisterBlockStyle( 'core/separator', 'dots' );
    wp.blocks.unregisterBlockStyle( 'core/button', 'outline' );
    wp.blocks.unregisterBlockStyle( 'core/button', 'fill');
    wp.blocks.unregisterBlockStyle( 'core/quote', 'plain' );

    // Custom block styles
    // CSS for these is located in each block's respective CSS file under scss/_blocks/
    // wp.blocks.registerBlockStyle( 'core/heading', {
    //     name: 'wavy-underline',
    //     label: 'Wavy Underline',
    //     isActive: (attrs) => {
    //         return attrs['style'] === '--bg-col';
    //     }
    // });

    // Set local css variable to all blocks with bg-color
    wp.hooks.addFilter(
        'blocks.getSaveElement',
        'ap-editor-plugin/add-css-vars',
        (element, blockType, attributes) => {
            if (attributes.backgroundColor || attributes.overlayColor) {
                let bg;

                if (attributes.overlayColor) bg = attributes.overlayColor;
                else if (attributes.backgroundColor) bg = attributes.backgroundColor;

                return wp.element.cloneElement(element, {
                    ...element.props,
                    style: {
                        ...element.props.style,
                        '--bg-col': `var(--wp--preset--color--${bg});`,
                    },
                });
            }
            return element;
        }
    );

    /**
     * Handle embed block variations.
     */
    const allowedEmbedBlocks = [
        'youtube',
        // 'wordpress',
        'soundcloud',
        // 'spotify',
        // 'flickr',
        'vimeo',
        // 'animoto',
        // 'cloudup',
        // 'crowdsignal',
        // 'dailymotion',
        // 'imgur',
        'twitter',
        'issuu',
        'pinterest', // New in core 5.9.
        // 'wolfram-cloud', // New in core 5.9.
        // 'kickstarter',
        // 'meetup-com',
        // 'mixcloud',
        // 'reddit',
        // 'reverbnation',
        // 'screencast',
        // 'scribd',
        // 'slideshare',
        // 'smugmug',
        // 'speaker-deck',
        // 'tiktok',
        // 'ted',
        // 'tumblr',
        // 'videopress',
        // 'wordpress-tv',
        // 'amazon-kindle',
    ];

    wp.blocks.getBlockType( 'core/embed' ).variations.forEach( function( blockVariation ) {
        if ( allowedEmbedBlocks.indexOf( blockVariation.name ) === -1 ) {
            wp.blocks.unregisterBlockVariation( 'core/embed', blockVariation.name );
        }
    } );

    // You may use this to output all blocks that are found (found core and plugin blocks).
    // console.log( wp.data.select( 'core/blocks' ).getBlockTypes() );
} );