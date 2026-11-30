/* eslint-env jest */

/**
 * Internal dependencies
 */
import {
	getBlockTypeTemplateSettings,
	getInnerBlocksTemplate,
	isBlockTypeTemplateSupported,
} from '../inner-blocks-template';

const TEMPLATE = [['vk-simple-copy-block/copy-button']];

// PHP が出力する値（真偽値）と、文字列で届いた場合・値が無い場合を並べる
// Values printed by PHP (booleans), values delivered as strings, and missing values
const cases = [
	{
		name: '7.2 以降（真偽値の true）',
		vkSimpleCopyBlock: { blockTypeTemplateSupported: true },
		expected: true,
	},
	{
		name: '7.2 以降（文字列の "1"）',
		vkSimpleCopyBlock: { blockTypeTemplateSupported: '1' },
		expected: true,
	},
	{
		name: '7.1 以前（真偽値の false）',
		vkSimpleCopyBlock: { blockTypeTemplateSupported: false },
		expected: false,
	},
	{
		name: '7.1 以前（文字列の ""）',
		vkSimpleCopyBlock: { blockTypeTemplateSupported: '' },
		expected: false,
	},
	{
		name: 'キーが無い場合は 7.1 以前の扱い',
		vkSimpleCopyBlock: {},
		expected: false,
	},
	{
		name: 'window.vkSimpleCopyBlock 自体が無い場合は 7.1 以前の扱い',
		vkSimpleCopyBlock: undefined,
		expected: false,
	},
];

// テストごとに window.vkSimpleCopyBlock を差し替える
// Replace window.vkSimpleCopyBlock for each test
const setVkSimpleCopyBlock = (value) => {
	if (value === undefined) {
		delete window.vkSimpleCopyBlock;
		return;
	}
	window.vkSimpleCopyBlock = value;
};

// 終わったら消して、後続のテストへ持ち越さない
// Remove it after each test so that it does not affect the following tests
afterEach(() => {
	delete window.vkSimpleCopyBlock;
});

describe('isBlockTypeTemplateSupported', () => {
	test.each(cases)(
		'$name => $expected',
		({ vkSimpleCopyBlock, expected }) => {
			setVkSimpleCopyBlock(vkSimpleCopyBlock);
			expect(isBlockTypeTemplateSupported()).toBe(expected);
		}
	);
});

describe('getBlockTypeTemplateSettings', () => {
	test.each(cases)('$name', ({ vkSimpleCopyBlock, expected }) => {
		setVkSimpleCopyBlock(vkSimpleCopyBlock);
		// 7.2 以降だけ設定へ template を加え、7.1 以前は何も加えない
		// Add the template to the settings only on 7.2 or later
		expect(getBlockTypeTemplateSettings(TEMPLATE)).toEqual(
			expected ? { template: TEMPLATE } : {}
		);
	});
});

describe('getInnerBlocksTemplate', () => {
	test.each(cases)('$name', ({ vkSimpleCopyBlock, expected }) => {
		setVkSimpleCopyBlock(vkSimpleCopyBlock);
		// 7.2 以降は渡さず（undefined）、7.1 以前は template をそのまま渡す
		// Pass nothing (undefined) on 7.2 or later, and the template itself on 7.1 or earlier
		expect(getInnerBlocksTemplate(TEMPLATE)).toBe(
			expected ? undefined : TEMPLATE
		);
	});
});

describe('設定と useInnerBlocksProps への渡し先が排他になる', () => {
	test.each(cases)('$name', ({ vkSimpleCopyBlock }) => {
		setVkSimpleCopyBlock(vkSimpleCopyBlock);
		const settings = getBlockTypeTemplateSettings(TEMPLATE);
		const innerBlocksTemplate = getInnerBlocksTemplate(TEMPLATE);
		// どちらか一方にだけ渡り、両方とも空にも両方に渡ることにもならない
		// The template goes to exactly one of them
		expect(
			[settings.template, innerBlocksTemplate].filter(
				(value) => value !== undefined
			)
		).toEqual([TEMPLATE]);
	});
});
