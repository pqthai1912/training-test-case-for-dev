@extends('layouts.app')
@php($editing = isset($userId))
@section('title', ($editing ? 'ユーザー編集' : 'ユーザー追加').' | Train Testcase')
@section('content')
<section x-data="userForm({{ $editing ? $userId : 'null' }})" x-init="init()">
    <div class="page-heading"><div><a class="back-link" :href="id ? `/users/${id}` : '/users'">‹ 戻る</a><h1>{{ $editing ? 'ユーザー編集' : 'ユーザー追加' }}</h1></div></div>
    <form class="panel edit-form" @submit.prevent="submit" @input="dirty = true" @change="dirty = true" novalidate>
        <div class="alert error" x-show="errors.general" x-text="errors.general"></div>
        <div class="form-section"><h2>基本情報</h2>
            <div class="avatar-editor"><div class="avatar large"><template x-if="preview"><img :src="preview" alt="プレビュー"></template><template x-if="!preview"><span>＋</span></template></div><div><label class="button secondary file-button">画像を選択<input type="file" accept="image/jpeg,image/png" @change="chooseImage"></label><button type="button" class="link-button danger-text" x-show="preview" @click="removeImage">画像を削除</button><small>JPG / PNG、2MB以下</small></div></div>
            <div class="form-grid">
                <label class="field"><span>氏名 <i>必須</i></span><input x-ref="name" x-model.trim="form.name" @blur="validate('name')" maxlength="20"><em x-show="errors.name" x-text="errors.name"></em></label>
                <label class="field"><span>E-mail <i>必須</i></span><input x-ref="email" x-model.trim="form.email" @blur="validate('email')" type="email" maxlength="50"><em x-show="errors.email" x-text="errors.email"></em></label>
                <label class="field"><span>パスワード <i x-show="!id">必須</i></span><input x-ref="password" x-model="form.password" @blur="validate('password')" type="password" autocomplete="new-password"><em x-show="errors.password" x-text="errors.password"></em><small x-show="id">変更しない場合は空欄</small></label>
                <label class="field"><span>権限 <i>必須</i></span><select x-ref="authority" x-model="form.authority" @blur="validate('authority')"><option value="">選択してください</option><option value="0" x-show="isSystemAdmin">システム管理者</option><option value="1">組織管理者</option><option value="2">一般ユーザー</option></select><em x-show="errors.authority" x-text="errors.authority"></em></label>
                <label class="field"><span>所属 <i>必須</i></span><select x-ref="organizationId" x-model="form.organizationId" @blur="validate('organizationId')"><option value="">選択してください</option><template x-for="item in organizations" :key="item.id"><option :value="item.id" x-text="item.label"></option></template></select><em x-show="errors.organizationId" x-text="errors.organizationId"></em></label>
                <label class="field" x-show="isSystemAdmin"><span>管理者フラグ</span><select x-model="form.adminFlag"><option value="0">なし</option><option value="1">あり</option></select></label>
                <label class="field" x-show="isSystemAdmin"><span>メール配信許可</span><select x-model="form.mailDeliveryPermit"><option value="1">許可</option><option value="0">許可しない</option></select></label>
            </div>
        </div>
        <div class="form-section"><h2>グループ設定</h2><div class="group-columns"><fieldset><legend>ユーザーグループ</legend><template x-for="group in groups" :key="group.id"><label class="check-row"><input type="checkbox" :value="group.id" x-model="form.userGroupIdList"><span x-text="group.name"></span></label></template></fieldset><fieldset><legend>デフォルト公開グループ</legend><template x-for="group in groups" :key="group.id"><label class="check-row"><input type="checkbox" :value="group.id" x-model="form.defaultPublicGroupIdList"><span x-text="group.name"></span></label></template></fieldset></div></div>
        <div class="form-actions"><button type="button" class="button secondary" @click="cancel">キャンセル</button><button type="submit" class="button primary" :disabled="saving" x-text="saving ? '保存中…' : '保存'"></button></div>
    </form>
</section>
@endsection
