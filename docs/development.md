# 開発環境

このプラグインをメンテナンスするための開発環境の構成と、その使い方をまとめる。

## 構成

| 目的 | 道具 | 設定ファイル |
| --- | --- | --- |
| ローカルの WordPress | [@wordpress/env](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-env/)（Docker） | `.wp-env.json` |
| コーディング規約のチェック | PHP_CodeSniffer + WordPress Coding Standards + PHPCompatibilityWP | `phpcs.xml.dist`, `composer.json` |
| 翻訳ファイルの更新 | wp-env 内の WP-CLI（`wp i18n`） | `package.json` の scripts |
| 配布物からの除外 | `.distignore` | `.distignore` |
| PR と `main` のチェック | GitHub Actions（phpcs、PHP 8.2〜8.6 での構文チェック。チェックだけで、自動修正はしない） | `.github/workflows/coding-standards.yml`, `.github/workflows/php-compatibility.yml` |
| wordpress.org への公開 | GitHub Actions（`10up/action-wordpress-plugin-deploy`） | `.github/workflows/deploy.yml` |

必要なもの: Docker Desktop、Node.js、PHP 8.2 以上、Composer。

## 最初にやること

```sh
composer install
npm install
```

`composer install` が「The zip extension and unzip/7z commands are both missing」で止まるときは、PHP の zip 拡張が無効になっている。`php.ini` に `extension=zip` を足すか、`composer install --prefer-source` で入れる。

## 日々の使い方

| コマンド | 内容 |
| --- | --- |
| `npm run env:start` | WordPress を起動する。http://localhost:8888 （管理画面は `/wp-admin`、`admin` / `password`） |
| `npm run env:stop` | 停止する |
| `npm run env:destroy` | コンテナとデータを消す |
| `npm run wp -- <コマンド>` | コンテナ内で WP-CLI を実行する。例: `npm run wp -- plugin list` |
| `composer lint` | phpcs でチェックする |
| `composer format` | phpcbf で自動修正する |
| `npm run i18n:pot` | `languages/*.pot` を作り直す |
| `npm run i18n:po` | `.pot` の内容を `.po` に反映する |
| `npm run i18n:mo` | `.po` から `.mo` を作る |

別の WordPress / PHP バージョンで確認したいときは、`.wp-env.override.json`（git 管理外）を置く。

```json
{
	"core": "WordPress/WordPress#6.5",
	"phpVersion": "8.3"
}
```

## 設定の意図

- `phpcs.xml.dist` の `testVersion` は `8.2-`。プラグインヘッダーの `Requires PHP: 8.2` に合わせている。
- 改行コードのチェック（`Generic.Files.LineEndings`）は外している。Windows では git の `core.autocrlf` で作業ツリーが CRLF になるため。リポジトリ内の PHP・翻訳ファイルは LF（`readme.txt` と `readme.md` だけは、リポジトリ内でも CRLF）。
- `the_rubi_content()` は接頭辞 `rbui` に合っていないが、公開済みの関数なので名前は変えず、phpcs の対象から外している。

## リリース（wordpress.org）

バージョン番号のタグを push すると、GitHub Actions（`.github/workflows/deploy.yml`）が wordpress.org の SVN へ公開する。このPCに `svn` は要らない。

### 一度だけ必要な準備

GitHub リポジトリの Settings → Secrets and variables → Actions に、次の2つを登録する。ドライランにも必要（未登録だと、ドライランでも失敗する）。

| 名前 | 値 |
| --- | --- |
| `SVN_USERNAME` | wordpress.org のユーザー名（`rocketmartue`。大文字小文字も一致させる） |
| `SVN_PASSWORD` | wordpress.org の **SVN パスワード**。ログイン用のパスワードではなく、プロフィールの「Account & Security」で発行するもの |

### リリースの手順

1. 次を揃えて `main` に入れる。
   - `reusable-blocks-user-interface.php` の `Version`
   - `readme.txt` の `Stable tag` と `Changelog`
   - `readme.txt` の `Tested up to` / `Requires PHP` とプラグインヘッダーの値
   - `languages/` の `.pot` / `.po` / `.mo`
   - `composer lint` が通ること
2. GitHub の Actions → 「Deploy to WordPress.org」→ Run workflow で試す。手動実行は必ずドライランになり、SVN へは何もコミットしない。ログで、送られるファイルと、SVN から消されるファイル（`D` の行）を確かめる。
3. タグを push する。`v` は付けない。

   ```sh
   git tag 1.0.9
   git push origin 1.0.9
   ```

### 知っておくこと

- 次のどれかに当たると、公開の前で止まる。
  - タグ・プラグインヘッダーの `Version`・`readme.txt` の `Stable tag` の3つが一致しない
  - `Requires PHP` か `Requires at least` が、プラグインヘッダーと `readme.txt` で違う
  - タグを付けたコミットが `main` に入っていない
- すでに公開済みのバージョンでは何もしない（ドライランも同じ）。ドライランで中身を確かめられるのは、`Version` を上げたあと。
- 公開されるのは `.distignore` に書かれていないファイルだけ。`readme.md` は除外しているので、次のリリースから配布物に入らなくなる（1.0.8 までは入っている）。
- 公開は取り消せない。タグを消しても wordpress.org 側は戻らない。
