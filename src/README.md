# Train Testcase — Laravel web demo

Laravel 13 / PHP 8.5 / MySQL 8.3 向けのユーザー管理デモです。Blade、Alpine.js、Vite、独自CSSで、ログイン・一覧・詳細・追加・編集の5画面と15 APIを実装しています。

## Demo credentials

| 権限 | E-mail | Password |
|---|---|---|
| システム管理者 | `system-admin@example.test` | `DemoPass123!` |
| 組織管理者 | `org-admin@example.test` | `DemoPass123!` |
| 一般ユーザー | `user@example.test` | `DemoPass123!` |

## Setup (WAMP / MySQL 8.3)

```powershell
cd D:\wamp64_new\www\train_test_case\src
Copy-Item .env.example .env
composer install
npm install
php artisan key:generate
php artisan storage:link
```

MySQLに `train_test_case` と、テスト専用の `train_test_case_testing` を作成し、`.env` の `DB_*` と32文字以上の `JWT_SECRET` を設定します。

```powershell
php artisan migrate:fresh --seed
npm run build
```

Apache VirtualHost例（DocumentRootは必ず `public`）:

```apache
<VirtualHost *:80>
    ServerName train-test-case.local
    DocumentRoot "D:/wamp64_new/www/train_test_case/src/public"
    <Directory "D:/wamp64_new/www/train_test_case/src/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Windows hostsに `127.0.0.1 train-test-case.local` を追加してApacheを再起動します。グローバルWAMP設定はこのリポジトリから自動変更しません。

## Development

```powershell
composer run dev
```

または別ターミナルで次を実行します。

```powershell
php artisan serve
npm run dev
```

## Quality gates

```powershell
php artisan migrate:fresh --seed
php artisan test
vendor\bin\phpstan analyse --memory-limit=1G
vendor\bin\pint --test
npm run build
```

MySQL test DBで実行する場合は、`DB_CONNECTION=mysql`、`DB_DATABASE=train_test_case_testing` などをテスト環境変数として指定します。本番データベースに対して `migrate:fresh` を実行しないでください。

## API

OpenAPI 3.1仕様は [`docs/openapi.yaml`](docs/openapi.yaml) にあります。検索APIの `offset` は1始まりのページ番号、`limit` は最大100です。検索結果はルート配列で、総件数を `X-Total-Count` に返します。数値ID、enum、countは文字列としてシリアライズします。

Login例:

```powershell
curl.exe -X POST http://train-test-case.local/v1/auth/login `
  -H "Content-Type: application/json" `
  -d '{"email":"system-admin@example.test","password":"DemoPass123!"}'
```

Bearer tokenを使う例:

```powershell
curl.exe http://train-test-case.local/v1/user?limit=20^&offset=1 `
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN"
```

画像は `jpg/jpeg/png`、2MB以下を受け付け、`storage/app/public/user/{id}` に保存します。S3/CloudFrontは使用しません。

## Implementation notes

- access token: HS256 JWT、120分。
- refresh token: UUID、最終利用から14日。
- password: Laravel `Hash::make` / `Hash::check`。`salt` は既存schema互換用の10文字であり、hash処理には利用しません。
- user/movieの複数テーブル更新はtransaction内で実行します。
- user delete / movie deleteはlogical deleteです。
- `layerDelete`、`layerSort`、`movieSearchHome` は入力資料に動作仕様がないため実装対象外です。
