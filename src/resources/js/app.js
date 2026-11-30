import Alpine from 'alpinejs';

window.Alpine = Alpine;

const AUTHORITY = {'0': 'システム管理者', '1': '組織管理者', '2': '一般ユーザー'};
const authorityLabel = value => AUTHORITY[String(value)] ?? '不明';

function tokenPayload() {
    const token = sessionStorage.getItem('accessToken');
    if (!token) return null;
    try {
        const payload = token.split('.')[1].replace(/-/g, '+').replace(/_/g, '/');
        return JSON.parse(decodeURIComponent(escape(atob(payload))));
    } catch {
        return null;
    }
}

function clearAuth() {
    sessionStorage.removeItem('accessToken');
    sessionStorage.removeItem('refreshToken');
    sessionStorage.removeItem('currentUser');
}

function redirectToLogin() {
    const returnTo = `${location.pathname}${location.search}`;
    clearAuth();
    location.assign(`/login?returnTo=${encodeURIComponent(returnTo)}`);
}

async function refreshAccessToken() {
    const refreshToken = sessionStorage.getItem('refreshToken');
    if (!refreshToken) return false;
    const response = await fetch('/v1/auth/refreshToken', {
        method: 'POST',
        headers: {'Content-Type': 'application/json', Accept: 'application/json'},
        body: JSON.stringify({refreshToken}),
    });
    if (!response.ok) return false;
    const data = await response.json();
    sessionStorage.setItem('accessToken', data.accessToken);
    return true;
}

async function apiFetch(path, options = {}, retry = true) {
    const headers = new Headers(options.headers || {});
    headers.set('Accept', 'application/json');
    const token = sessionStorage.getItem('accessToken');
    if (token) headers.set('Authorization', `Bearer ${token}`);
    if (options.body && !(options.body instanceof FormData) && !headers.has('Content-Type')) headers.set('Content-Type', 'application/json');
    const response = await fetch(path, {...options, headers});
    if (response.status === 401 && retry) {
        if (await refreshAccessToken()) return apiFetch(path, options, false);
        redirectToLogin();
        throw new Error('セッションの有効期限が切れました。');
    }
    if (!response.ok) {
        let message = `HTTP ${response.status}`;
        try {
            const data = await response.json();
            message = Array.isArray(data.errors) ? data.errors.join('\n') : message;
        } catch {}
        throw new Error(message);
    }
    if (response.status === 204) return {data: null, response};
    return {data: await response.json(), response};
}

function flattenOrganizations(nodes, depth = 0) {
    const flattened = [];
    for (const node of nodes || []) {
        flattened.push({id: node.id, label: `${'　'.repeat(depth)}${node.name}`});
        flattened.push(...flattenOrganizations(node.lowOrganization, depth + 1));
    }
    return flattened;
}

function requireAdmin() {
    const payload = tokenPayload();
    if (!payload) {
        redirectToLogin();
        return null;
    }
    if (String(payload.authority) === '2') {
        location.replace('/login?error=403');
        return null;
    }
    return payload;
}

Alpine.store('notice', {message: '', show(message) { this.message = message; setTimeout(() => { this.message = ''; }, 2600); }});

Alpine.data('appShell', () => ({
    drawer: false,
    currentUser: null,
    init() {
        this.currentUser = requireAdmin();
    },
    async logout() {
        const refreshToken = sessionStorage.getItem('refreshToken');
        try { if (refreshToken) await apiFetch('/v1/auth/logout', {method: 'POST', body: JSON.stringify({refreshToken})}); } catch {}
        clearAuth();
        location.assign('/login');
    },
}));

Alpine.data('loginForm', () => ({
    email: 'system-admin@example.test', password: 'DemoPass123!', loading: false, error: '',
    init() {
        if (new URLSearchParams(location.search).get('error') === '403') this.error = '権限がないURLです';
    },
    async submit() {
        this.error = '';
        if (!this.email || !this.password) { this.error = 'Eメールとパスワードは入力必須です。'; return; }
        this.loading = true;
        try {
            const response = await fetch('/v1/auth/login', {method: 'POST', headers: {'Content-Type': 'application/json', Accept: 'application/json'}, body: JSON.stringify({email: this.email, password: this.password})});
            const data = await response.json();
            if (!response.ok) throw new Error((data.errors || ['ec-00005']).join('\n'));
            sessionStorage.setItem('accessToken', data.token.accessToken);
            sessionStorage.setItem('refreshToken', data.token.refreshToken);
            sessionStorage.setItem('currentUser', JSON.stringify(data));
            const target = new URLSearchParams(location.search).get('returnTo') || '/users';
            location.replace(target.startsWith('/') ? target : '/users');
        } catch (error) { this.error = `ec-00005: ${error.message}`; }
        finally { this.loading = false; }
    },
}));

Alpine.data('userList', () => ({
    users: [], organizations: [], total: 0, page: 1, limit: 20, pages: 1, loading: false, error: '', searchOpen: true,
    filters: {name: '', email: '', organizationId: '', authority: ''},
    get isSystemAdmin() { return String(tokenPayload()?.authority) === '0'; }, authorityLabel,
    async init() {
        if (!requireAdmin()) return;
        const params = new URLSearchParams(location.search);
        for (const key of Object.keys(this.filters)) this.filters[key] = params.get(key) || '';
        this.page = Math.max(1, Number(params.get('offset') || 1));
        try {
            const [org] = await Promise.all([apiFetch('/v1/organization'), this.load()]);
            this.organizations = flattenOrganizations(org.data);
        } catch (error) { this.error = error.message; }
    },
    query(page = this.page, limit = this.limit) {
        const params = new URLSearchParams({limit: String(limit), offset: String(page), needsAllAuth: this.isSystemAdmin ? '1' : '0'});
        for (const [key, value] of Object.entries(this.filters)) if (value) params.set(key, value);
        return params;
    },
    async load() {
        this.loading = true; this.error = '';
        try {
            const {data, response} = await apiFetch(`/v1/user?${this.query()}`);
            this.users = data; this.total = Number(response.headers.get('X-Total-Count') || 0); this.pages = Math.max(1, Math.ceil(this.total / this.limit));
        } catch (error) { this.error = error.message; }
        finally { this.loading = false; }
    },
    search() { this.page = 1; this.updateUrl(); this.load(); },
    clear() { this.filters = {name: '', email: '', organizationId: '', authority: ''}; this.search(); },
    go(page) { this.page = page; this.updateUrl(); this.load(); scrollTo({top: 0, behavior: 'smooth'}); },
    updateUrl() { const params = this.query(); params.delete('limit'); params.delete('needsAllAuth'); history.replaceState({}, '', `${location.pathname}?${params}`); },
    async downloadCsv() {
        this.error = '';
        try {
            const first = await apiFetch(`/v1/user?${this.query(1, 100)}`);
            const total = Number(first.response.headers.get('X-Total-Count') || 0);
            let rows = [...first.data];
            for (let page = 2; page <= Math.ceil(total / 100); page += 1) rows.push(...(await apiFetch(`/v1/user?${this.query(page, 100)}`)).data);
            const quote = value => `"${String(value ?? '').replaceAll('"', '""')}"`;
            const lines = [['ID', '氏名', 'E-mail', '所属', '権限', 'ステータス'], ...rows.map(user => [user.id, user.name, user.email, user.organization?.name, authorityLabel(user.authority), user.status === '0' ? '有効' : '無効'])];
            const blob = new Blob(['\uFEFF' + lines.map(row => row.map(quote).join(',')).join('\r\n')], {type: 'text/csv;charset=utf-8'});
            const link = Object.assign(document.createElement('a'), {href: URL.createObjectURL(blob), download: 'users.csv'}); link.click(); URL.revokeObjectURL(link.href);
        } catch (error) { this.error = error.message; }
    },
}));

Alpine.data('userDetail', id => ({
    id, user: null, movies: [], loading: true, error: '', authorityLabel,
    get isAdmin() { return ['0', '1'].includes(String(tokenPayload()?.authority)); },
    groupNames(items) { return (items || []).map(item => item.group.name).join('、') || '未設定'; },
    async init() { if (!requireAdmin()) return; await this.load(); },
    async load() { this.loading = true; try { const {data} = await apiFetch(`/v1/user/${id}`); this.user = data.user; this.movies = data.userMovie || []; } catch (error) { this.error = error.message; } finally { this.loading = false; } },
    async toggleGood(item) { try { const liked = item.yourGood === '1'; await apiFetch(`/v1/movie/good/${item.movie.id}`, {method: liked ? 'DELETE' : 'POST'}); item.yourGood = liked ? '0' : '1'; item.movieGoodCount = String(Math.max(0, Number(item.movieGoodCount) + (liked ? -1 : 1))); } catch (error) { this.error = error.message; } },
    async toggleRecommend(item) { try { const next = item.movie.recommend === '1' ? '0' : '1'; await apiFetch(`/v1/movie/recommend/${item.movie.id}`, {method: 'PATCH', body: JSON.stringify({recommend: next})}); item.movie.recommend = next; } catch (error) { this.error = error.message; } },
    async removeMovie(item) { if (!confirm('この動画を削除しますか？')) return; try { await apiFetch(`/v1/movie/${item.movie.id}`, {method: 'DELETE'}); this.movies = this.movies.filter(candidate => candidate !== item); } catch (error) { this.error = error.message; } },
    async removeUser() { if (!confirm('このユーザーを削除しますか？')) return; try { await apiFetch(`/v1/user/${id}`, {method: 'DELETE'}); Alpine.store('notice').show('ユーザーを削除しました。'); location.assign('/users'); } catch (error) { this.error = error.message; } },
}));

Alpine.data('userForm', id => ({
    id, organizations: [], groups: [], preview: '', imageFile: null, removeCurrentImage: false, dirty: false, saving: false, errors: {},
    form: {name: '', email: '', password: '', authority: '', organizationId: '', adminFlag: '0', mailDeliveryPermit: '1', userGroupIdList: [], defaultPublicGroupIdList: []},
    get isSystemAdmin() { return String(tokenPayload()?.authority) === '0'; },
    async init() {
        if (!requireAdmin()) return;
        try {
            const requests = [apiFetch('/v1/organization'), apiFetch('/v1/group?limit=100&needsAll=1')];
            if (id) requests.push(apiFetch(`/v1/user/${id}`));
            const [org, group, detail] = await Promise.all(requests);
            this.organizations = flattenOrganizations(org.data); this.groups = group.data;
            if (detail) { const user = detail.data.user; Object.assign(this.form, {name: user.name, email: user.email, authority: user.authority, organizationId: user.organization.id, adminFlag: user.adminFlag, mailDeliveryPermit: user.mailDeliveryPermit, userGroupIdList: user.userGroup.map(item => item.group.id), defaultPublicGroupIdList: user.defaultPublicGroup.map(item => item.group.id)}); this.preview = user.imagePath || ''; }
            this.$nextTick(() => this.$watch('form', () => { this.dirty = true; }, {deep: true}));
            addEventListener('beforeunload', event => { if (this.dirty && !this.saving) { event.preventDefault(); event.returnValue = ''; } });
        } catch (error) { this.errors.general = error.message; }
    },
    validate(field) {
        const value = this.form[field]; let message = '';
        if (['name', 'email', 'authority', 'organizationId'].includes(field) && !value) message = '入力必須です。';
        else if (field === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) message = 'E-mailの形式が正しくありません。';
        else if (field === 'password' && !id && !value) message = '入力必須です。';
        else if (field === 'password' && value && (value.length < 8 || !/^[\x20-\x7E]+$/.test(value))) message = '半角8文字以上で入力してください。';
        this.errors[field] = message; return !message;
    },
    chooseImage(event) { const file = event.target.files[0]; if (!file) return; if (!['image/jpeg', 'image/png'].includes(file.type) || file.size > 2 * 1024 * 1024) { this.errors.general = '画像はJPG/PNG、2MB以下を選択してください。'; return; } this.imageFile = file; this.preview = URL.createObjectURL(file); this.removeCurrentImage = false; this.dirty = true; },
    removeImage() { if (this.preview.startsWith('blob:')) URL.revokeObjectURL(this.preview); this.preview = ''; this.imageFile = null; this.removeCurrentImage = true; this.dirty = true; },
    async submit() {
        const valid = ['name', 'email', 'password', 'authority', 'organizationId'].map(field => this.validate(field)).every(Boolean);
        if (!valid) { const first = ['name', 'email', 'password', 'authority', 'organizationId'].find(field => this.errors[field]); this.$refs[first]?.focus(); return; }
        const body = new FormData(); for (const key of ['name', 'email', 'authority', 'organizationId', 'adminFlag', 'mailDeliveryPermit']) body.append(key, this.form[key]);
        if (this.form.password) body.append('password', this.form.password); if (this.imageFile) body.append('imageFile', this.imageFile); if (this.removeCurrentImage) body.append('needsImageDelete', '1');
        this.form.userGroupIdList.forEach(value => body.append('userGroupIdList[]', value)); this.form.defaultPublicGroupIdList.forEach(value => body.append('defaultPublicGroupIdList[]', value));
        if (id) body.append('_method', 'PUT');
        this.saving = true; this.errors.general = '';
        try { const {data} = await apiFetch(id ? `/v1/user/${id}` : '/v1/user', {method: 'POST', body}); this.dirty = false; Alpine.store('notice').show(id ? 'ユーザーを更新しました。' : 'ユーザーを追加しました。'); location.assign(`/users/${id || data.id}`); }
        catch (error) { this.errors.general = error.message; }
        finally { this.saving = false; }
    },
    cancel() { if (!this.dirty || confirm('保存されていない変更があります。移動しますか？')) { this.dirty = false; location.assign(id ? `/users/${id}` : '/users'); } },
}));

Alpine.start();
