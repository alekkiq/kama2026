import { useBlockProps } from '@wordpress/block-editor';
import { Spinner } from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';

export default function Edit({ attributes }) {
    return (
        <div {...useBlockProps()}>
            <ServerSideRender
                block="kama/sponsor-scroller"
                attributes={attributes}
                LoadingResponsePlaceholder={() => (
                    <div className="p-6">
                        <Spinner />
                        Ladataan...
                    </div>
                )}
            />
        </div>
    );
}