# VK Simple Copy Block

A block to copy the code of the block inside the copy target.
コピー対象のブロックのコードをコピーするブロックです。

Package installation
パッケージのインストール
```
$ npm install
$ composer install
```
Start monitoring js and sass.
js,sassの監視を開始します。
```
$ npm run watch
``` 

## WordPress versions tested in CI / CI でテストする WordPress のバージョン

The PHPUnit workflow (`.github/workflows/php_unit_test.yml`) tests the latest patch release of each of the three most recent stable WordPress branches, pinned to exact versions. The current targets are `7.1.5`, `7.0.9`, and `6.9.12`, and each is tested with PHP 7.4, 8.2, and 8.3 (9 combinations).
PHPUnit のワークフロー（`.github/workflows/php_unit_test.yml`）は、直近の安定 3 系列それぞれの最新パッチを、バージョンを固定してテストします。現在の対象は `7.1.5`・`7.0.9`・`6.9.12` で、それぞれを PHP 7.4・8.2・8.3 で実行します（9 通り）。

The targets do not follow new releases automatically, so that test results are reproducible. Right before PHPUnit runs, the workflow fails if the WordPress or PHP version of the test environment does not exactly match the pinned value.
テスト結果を再現できるよう、新しいリリースには自動で追従しません。PHPUnit を実行する直前に、テスト環境の WordPress または PHP のバージョンが固定値と完全に一致しなければ、ワークフローを失敗させます。

### Updating the targets / 対象の更新

- When a new stable branch (for example, 7.2) is released, replace the targets with the latest patch releases of the three most recent branches.
  新しい安定系列（例: 7.2）が公開されたら、対象を直近 3 系列の最新パッチに入れ替えます。
- When a new patch release (for example, 7.1.6) is published for a target branch, update the pinned value for that branch.
  対象の系列に新しいパッチ（例: 7.1.6）が公開されたら、その系列の固定値を更新します。
- Do not include beta or RC releases.
  ベータ版・RC 版は対象にしません。
- Before updating, confirm that each version exists both in the [official release list](https://wordpress.org/download/releases/) and as a tag of [WordPress/WordPress](https://github.com/WordPress/WordPress/tags).
  更新する前に、各バージョンが[公式のリリース一覧](https://wordpress.org/download/releases/)と [WordPress/WordPress のタグ](https://github.com/WordPress/WordPress/tags)の両方にあることを確認します。
- Update both `wp-versions` in `.github/workflows/php_unit_test.yml` and this section.
  `.github/workflows/php_unit_test.yml` の `wp-versions` と、この節の両方を更新します。

### When CI runs / CI が実行されるとき

The PHPUnit workflow does not start on its own. It runs on pull requests that have the `run-ci` label, which a person adds manually.
PHPUnit のワークフローは自動では始まりません。人が手動で `run-ci` ラベルを付けたプルリクエストで実行されます。

`.github/workflows/release.yml` runs its own tests when a version tag is pushed, before deploying to WordPress.org. It uses its own PHP and WordPress versions defined in that file, and it is outside the scope of this section.
`.github/workflows/release.yml` は、バージョンのタグを push したときに、WordPress.org へ配布する前に独自のテストを行います。PHP と WordPress のバージョンはそのファイルで別に決めており、この節の対象外です。

The versions tested in CI are separate from the minimum WordPress version supported for users (`Requires at least` in `readme.txt`). Changing the CI targets does not change `Requires at least`.
CI でテストするバージョンは、利用者向けの最低バージョン（`readme.txt` の `Requires at least`）とは別のものです。CI の対象を変えても、`Requires at least` は変えません。
