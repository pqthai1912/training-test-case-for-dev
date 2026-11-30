<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ログイン | Train Testcase</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-page">
    <main class="login-card" x-data="loginForm">
        <div class="login-logo"><span class="brand-mark">T</span><strong>Train Testcase</strong></div>
        <h1>ログイン</h1>
        <p class="login-lead">アカウント情報を入力してください</p>
        <form @submit.prevent="submit" novalidate>
            <label class="field"><span>E-mail</span><input x-model.trim="email" type="email" autocomplete="username" autofocus></label>
            <label class="field"><span>パスワード</span><input x-model="password" type="password" autocomplete="current-password"></label>
            <div class="alert error" x-show="error" x-text="error"></div>
            <button class="button primary wide" type="submit" :disabled="loading"><span x-text="loading ? 'ログイン中…' : 'ログイン'"></span></button>
        </form>
        <p class="demo-hint">Demo: system-admin@example.test / DemoPass123!</p>
    </main>
</body>
</html>
