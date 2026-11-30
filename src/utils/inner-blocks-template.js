/**
 * 子ブロックの初期配置（template）の渡し先を、エディタのバージョンで出し分ける。
 * Switch where the initial inner blocks (template) are passed, depending on the editor version.
 *
 * - WordPress 7.2 以降（または Gutenberg 23.8.0 以降）: registerBlockType() の設定に template を入れ、
 *   useInnerBlocksProps には渡さない。呼び出し側の template は 7.2 で非推奨になり、渡すとコンソールに警告が出るため。
 *   7.2 or later (or Gutenberg 23.8.0 or later): put the template in the registerBlockType() settings
 *   and do not pass it to useInnerBlocksProps, because the template prop is deprecated since 7.2.
 * - 7.1 以前: useInnerBlocksProps に template を渡し、設定には入れない。
 *   7.1 以前のエディタは設定の template を読まないため、設定だけでは子ブロックが並ばない。
 *   7.1 or earlier: pass the template to useInnerBlocksProps only,
 *   because the editor does not read the template in the block type settings.
 *
 * ブロック側では、同じ template を次の 2 か所に渡す。
 * Each block passes the same template to the following two places.
 * - index.js の設定 / settings in index.js: `...getBlockTypeTemplateSettings(TEMPLATE)`
 * - edit.js の useInnerBlocksProps / useInnerBlocksProps in edit.js: `template: getInnerBlocksTemplate(TEMPLATE)`
 */

/**
 * 設定の template をエディタが読むバージョンかを判定する。
 * Check whether the editor reads the template in the block type settings.
 *
 * PHP の vk_simple_copy_block_is_block_type_template_supported() の結果を、
 * 編集用スクリプトの前に出力した window.vkSimpleCopyBlock.blockTypeTemplateSupported から読む。
 * 値が無いときは false にする。false 側は 7.2 でも子ブロックが並ぶ（警告が出るだけ）ため、判定できないときの安全側になる。
 * Reads window.vkSimpleCopyBlock.blockTypeTemplateSupported, which PHP prints before the editor scripts.
 * Falls back to false when the value is missing, because inner blocks are still inserted with false (only a warning is shown).
 *
 * @return {boolean} 設定の template を読むなら true / True if the editor reads the template in the settings.
 */
export function isBlockTypeTemplateSupported() {
	const value = window.vkSimpleCopyBlock?.blockTypeTemplateSupported;
	return value === true || value === '1';
}

/**
 * registerBlockType() の設定へ展開して加える template を返す。
 * Return the template to spread into the registerBlockType() settings.
 *
 * @param {Array} template 最初に並べる子ブロックの一覧 / Initial inner blocks.
 * @return {Object} 7.2 以降なら { template }、7.1 以前なら空のオブジェクト / { template } on 7.2 or later, otherwise an empty object.
 */
export function getBlockTypeTemplateSettings(template) {
	return isBlockTypeTemplateSupported() ? { template } : {};
}

/**
 * useInnerBlocksProps の template に渡す値を返す。7.2 以降は undefined を返して渡さない。
 * Return the value for the template option of useInnerBlocksProps. Returns undefined on 7.2 or later.
 *
 * null や [] を返すと呼び出し側の指定ありとして扱われ、警告が残ったうえ設定の template も使われないため、undefined にする。
 * Do not return null or [], because they are treated as a template given by the caller.
 *
 * @param {Array} template 最初に並べる子ブロックの一覧 / Initial inner blocks.
 * @return {Array|undefined} 7.1 以前なら template、7.2 以降なら undefined / The template on 7.1 or earlier, otherwise undefined.
 */
export function getInnerBlocksTemplate(template) {
	return isBlockTypeTemplateSupported() ? undefined : template;
}
