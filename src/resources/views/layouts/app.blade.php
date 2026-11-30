<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Train Testcase')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="app-body" x-data="appShell" x-init="init()">
    <header class="topbar">
        <button class="menu-button" type="button" @click="drawer = !drawer" aria-label="メニュー">☰</button>
        <a class="brand" href="/users"><span class="brand-mark">T</span><span>Train Testcase</span></a>
        <div class="topbar-user"><span x-text="currentUser?.name || ''"></span><button type="button" class="link-button" @click="logout">ログアウト</button></div>
    </header>
    <div class="app-frame">
        <aside class="sidebar" :class="drawer && 'is-open'">
            <nav>
                <a href="/users" class="nav-link {{ request()->routeIs('users.*') ? 'is-active' : '' }}"><span>👥</span>ユーザー管理</a>
            </nav>
        </aside>
        <button class="drawer-backdrop" x-show="drawer" @click="drawer = false" aria-label="閉じる"></button>
        <main class="content">@yield('content')</main>
    </div>
    <div class="toast" x-show="$store.notice.message" x-transition x-text="$store.notice.message"></div>
</body>
</html>
