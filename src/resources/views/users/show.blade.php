@extends('layouts.app')
@section('title', 'ユーザー詳細 | Train Testcase')
@section('content')
<section x-data="userDetail({{ $userId }})" x-init="init()">
    <div class="page-heading"><div><a class="back-link" href="/users">‹ ユーザー一覧</a><h1>ユーザー詳細</h1></div><div class="heading-actions"><a class="button secondary" :href="`/users/${id}/edit`">編集</a><button class="button danger" type="button" @click="removeUser">削除</button></div></div>
    <div class="alert error" x-show="error" x-text="error"></div>
    <div class="profile panel" x-show="user">
        <div class="avatar large"><template x-if="user?.imagePath"><img :src="user.imagePath" alt="プロフィール画像"></template><template x-if="!user?.imagePath"><span x-text="user?.name?.slice(0, 1)"></span></template></div>
        <div class="profile-main"><div class="profile-title"><h2 x-text="user?.name"></h2><span class="badge" x-text="authorityLabel(user?.authority)"></span></div><p x-text="user?.email"></p></div>
        <dl class="detail-grid"><dt>ユーザーID</dt><dd x-text="user?.id"></dd><dt>所属</dt><dd x-text="user?.organization?.name"></dd><dt>ユーザーグループ</dt><dd x-text="groupNames(user?.userGroup)"></dd><dt>デフォルト公開グループ</dt><dd x-text="groupNames(user?.defaultPublicGroup)"></dd></dl>
    </div>
    <div class="section-heading"><h2>投稿動画</h2><span x-text="`${movies.length} 件`"></span></div>
    <div class="movie-grid"><template x-for="item in movies" :key="item.movie.id"><article class="movie-card panel">
        <div class="movie-thumbnail"><template x-if="item.movie.thumbnailPath"><img :src="item.movie.thumbnailPath" alt=""></template><template x-if="!item.movie.thumbnailPath"><span>▶</span></template><span class="recommend-mark" x-show="item.movie.recommend === '1'">おすすめ</span></div>
        <div class="movie-body"><h3 x-text="item.movie.title"></h3><p x-text="item.movie.description || '説明はありません。'"></p><div class="movie-meta"><span>再生 <b x-text="item.movieViewCount"></b></span><span>いいね <b x-text="item.movieGoodCount"></b></span><span>コメント <b x-text="item.movieCommentCount"></b></span></div>
        <div class="movie-actions"><button type="button" class="button small" @click="toggleGood(item)" x-text="item.yourGood === '1' ? 'いいね解除' : 'いいね'"></button><button type="button" class="button small" x-show="isAdmin && item.movie.commonMovieFlag !== '1'" @click="toggleRecommend(item)" x-text="item.movie.recommend === '1' ? 'おすすめ解除' : 'おすすめ'"></button><button type="button" class="button danger small" @click="removeMovie(item)">削除</button></div></div>
    </article></template></div>
    <div class="empty panel" x-show="!loading && movies.length === 0">投稿動画はありません。</div>
</section>
@endsection
