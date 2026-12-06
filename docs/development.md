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
| wordpress.org へ readme だけを送る | GitHub Actions（`10up/action-wordpress-plugin-asset-update`） | `.github/workflows/readme-update.yml`, `.github/scripts/readme-update-check.sh` |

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
- `the_rubi_content()` は接頭辞 `rbui` に合っていないが、公開済みの関数なので名前は変えず、phpcs の対象から外している。`the_rbui_content()` も、これと対にする名前なので、同じく対象から外している。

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
   - `readme.txt` の `Requires PHP` / `Requires at least` とプラグインヘッダーの値（`Tested up to` はプラグインヘッダーに書かない。`readme.txt` だけに書く）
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

## readme だけを直すとき

バージョンを上げずに、`readme.txt` だけを wordpress.org に送る手順。ふつうの公開（上）は、バージョンを変えないと新しいタグを打てないので、この場面では使えない。

### 使える場面・使えない場面

- 使える：WordPress のコアが新しくなって、コードは変えずに動作だけ確かめたとき、`readme.txt` の `Tested up to` を上げる、など。
- 使えない：`main` に次の版の変更が入ったあと。次の版の `Changelog` や `Stable tag` が先に入っていると、未公開の内容が公開中のページに出る。その場合は、ふつうの公開で出す。
- 送れるのは `readme.txt` だけ。ほかのファイルに違いがあると、止まる。

### 手順

1. `readme.txt` を直して `main` に入れる。
2. GitHub の Actions → 「Update readme on WordPress.org」→ Run workflow を、`main` で、**`dry-run` を付けたまま**（既定）動かす。
3. ログの「Check and preview」で、検査が全部通っていることと、下見の差分（wordpress.org の `trunk/readme.txt`・`tags/<Stable tag>/readme.txt` と、リポジトリの `readme.txt` の `diff`）を読む。差分が意図したものだけなら、次へ。違うものが混じっていたら、送らない。
4. もう一度、`dry-run` を**外して**動かす。「Send readme.txt」のジョブが、`trunk` と `Stable tag` が指すタグの `readme.txt` を書き換える。
5. 1 つずつ、終わってから次を動かす（`deploy.yml` と同じ `concurrency` のグループ。片方が動いている間に 2 回続けて起動すると、先に待っていたほうが取り消されることがある）。

検査（`.github/scripts/readme-update-check.sh`）が止めるもの：`main` 以外で動かした／`Stable tag` とプラグインヘッダーの `Version` が違う／`Stable tag` の git のタグが無い／そのタグが wordpress.org に無い／タグと `HEAD` で `readme.txt` 以外の配布物に違いがある。

### 書くときの注意

- `readme.txt` の行の頭を、バッククォートで始めない（コードの例だけの行を除く）。wordpress.org の変換は、行の頭がバッククォートで始まると、次のバッククォートまでを、コードの箱に変える。段落が 1 つの箱にまとまって、折り返されなくなる。文は言葉で始める。
- `Tested up to` は、プラグインヘッダーに書かない。wordpress.org は、プラグインヘッダーの値を `readme.txt` の値より優先するので、ヘッダーにあると `readme.txt` を上げても表示が変わらない。
- `readme.txt` の `Tested up to` には、WordPress の安定版の 1 つ先（たとえば安定版が 7.1 なら 7.2）までを書く。それより先を書くと、wordpress.org は値を空にする。
