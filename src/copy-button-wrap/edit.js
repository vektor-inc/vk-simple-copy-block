/**
 * WordPress dependencies
 */
import {
	useInnerBlocksProps,
	useBlockProps,
	BlockControls,
	JustifyContentControl,
} from '@wordpress/block-editor';

/**
 * Internal dependencies
 */
import { getInnerBlocksTemplate } from '../utils/inner-blocks-template';

// 新しく置いたときに最初に並べる子ブロック（index.js の registerBlockType() の設定と同じ値を使う）
// Initial inner blocks (shared with the registerBlockType() settings in index.js)
export const TEMPLATE = [['vk-simple-copy-block/copy-button']];

export default function Edit(props) {
	const { attributes, setAttributes } = props;
	const { buttonAlign } = attributes;

	const ALLOWED_BLOCKS = ['vk-simple-copy-block/copy-button'];

	const blockProps = useBlockProps({
		style: {
			display: buttonAlign ? 'flex' : undefined,
			justifyContent: buttonAlign,
		},
	});

	const innerBlocksProps = useInnerBlocksProps(blockProps, {
		allowedBlocks: ALLOWED_BLOCKS,
		templateLock: 'all',
		template: getInnerBlocksTemplate(TEMPLATE),
	});

	return (
		<>
			<BlockControls group="block">
				<JustifyContentControl
					value={buttonAlign}
					onChange={(value) => setAttributes({ buttonAlign: value })}
					allowedControls={['left', 'center', 'right']}
				/>
			</BlockControls>
			<div {...innerBlocksProps} />
		</>
	);
}
