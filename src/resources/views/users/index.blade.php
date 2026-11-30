@extends('layouts.app')
@section('title', 'ユーザー一覧 | Train Testcase')
@section('content')
<section x-data="userList" x-init="init()">
    <div class="page-heading"><div><p class="eyebrow">USER MANAGEMENT</p><h1>ユーザー一覧</h1></div><a class="button primary" href="/users/add">＋ ユーザーを追加</a></div>
    <div class="panel search-panel">
        <button type="button" class="search-toggle" @click="searchOpen = !searchOpen"><strong>検索条件</strong><span x-text="searchOpen ? '−' : '＋'"></span></button>
        <form class="search-grid" x-show="searchOpen" @submit.prevent="search">
            <label class="field"><span>氏名</span><input x-model.trim="filters.name" @keydown.enter.prevent="search" placeholder="氏名を入力"></label>
            <label class="field"><span>E-mail</span><input x-model.trim="filters.email" @keydown.enter.prevent="search" placeholder="メールアドレスを入力"></label>
            <label class="field"><span>所属</span><select x-model="filters.organizationId"><option value="">すべて</option><template x-for="item in organizations" :key="item.id"><option :value="item.id" x-text="item.label"></option></template></select></label>
            <label class="field"><span>権限</span><select x-model="filters.authority"><option value="">すべて</option><option value="0">システム管理者</option><option value="1">組織管理者</option><option value="2">一般ユーザー</option></select></label>
            <div class="search-actions"><button type="button" class="button secondary" @click="clear">クリア</button><button type="submit" class="button primary">検索</button></div>
        </form>
    </div>
    <div class="list-toolbar"><span><strong x-text="total"></strong> 件</span><button class="button secondary" type="button" x-show="isSystemAdmin" @click="downloadCsv">CSVダウンロード</button></div>
    <div class="alert error" x-show="error" x-text="error"></div>
    <div class="table-wrap panel" :class="loading && 'is-loading'">
        <table><thead><tr><th>ID</th><th>氏名</th><th>E-mail</th><th>所属</th><th>権限</th><th></th></tr></thead>
        <tbody><template x-for="user in users" :key="user.id"><tr><td x-text="user.id"></td><td><a :href="`/users/${user.id}`" x-text="user.name"></a></td><td x-text="user.email"></td><td x-text="user.organization?.name"></td><td><span class="badge" x-text="authorityLabel(user.authority)"></span></td><td><a class="row-arrow" :href="`/users/${user.id}`">›</a></td></tr></template></tbody></table>
        <div class="empty" x-show="!loading && users.length === 0">該当するユーザーが見つかりません。</div>
    </div>
    <div class="mobile-cards"><template x-for="user in users" :key="user.id"><a class="user-card panel" :href="`/users/${user.id}`"><div><strong x-text="user.name"></strong><small x-text="user.email"></small></div><span class="badge" x-text="authorityLabel(user.authority)"></span><dl><dt>所属</dt><dd x-text="user.organization?.name"></dd><dt>ID</dt><dd x-text="user.id"></dd></dl></a></template></div>
    <nav class="pagination" x-show="pages > 1"><button :disabled="page <= 1" @click="go(page - 1)">‹</button><span><b x-text="page"></b> / <span x-text="pages"></span></span><button :disabled="page >= pages" @click="go(page + 1)">›</button></nav>
</section>
@endsection
