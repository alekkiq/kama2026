import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import {
    PanelBody,
    CheckboxControl,
    RangeControl,
    Spinner
} from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';

export default function Edit({ attributes, setAttributes }) {
    const { postTypes, postsToShow } = attributes;

    const togglePostType = (postType, checked) => {
        const updatedPostTypes = checked
            ? [...postTypes, postType]
            : postTypes.filter((type) => type !== postType);

        setAttributes({ postTypes: updatedPostTypes });
    };

    return (
        <>
            <InspectorControls>
                <PanelBody title="Sisältöasetukset" initialOpen={true}>

                    <p><strong>Sisältötyypit:</strong></p>

                    <CheckboxControl
                        label="Posts"
                        checked={postTypes.includes('post')}
                        onChange={(checked) => togglePostType('post', checked)}
                    />

                    <CheckboxControl
                        label="Events"
                        checked={postTypes.includes('event')}
                        onChange={(checked) => togglePostType('event', checked)}
                    />

                    <RangeControl
                        label="Julkaisujen määrä"
                        min={3}
                        max={15}
                        step={3}
                        value={postsToShow}
                        onChange={(value) => setAttributes({ postsToShow: value })}
                        help="Kolme julkaisua näytetään kerrallaan. Jos määrä on enemmän kuin 3, julkaisut näytetään karusellimuodossa."
                    />

                </PanelBody>
            </InspectorControls>

            <div {...useBlockProps()}>
                <ServerSideRender
                    block="kama/latest-posts"
                    attributes={attributes}
                    LoadingResponsePlaceholder={() => (
                        <div className="p-6">
                            <Spinner />
                            Ladataan...
                        </div>
                    )}
                />
            </div>
        </>
    );
}