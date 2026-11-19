import { useBlockProps } from '@wordpress/block-editor';
import { Spinner } from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';

export default function Edit({ attributes }) {
    return (
        <div {...useBlockProps()}>
            <ServerSideRender
                block="kama/board-members"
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