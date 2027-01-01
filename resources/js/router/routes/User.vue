<template>
    <div :class="['reader-page', { 'page-width': $route.name !== 'MyCard' }]">
        <section v-if="loading" class="profile-surface profile-empty" role="status">Загрузка карточки читателя…</section>
        <section v-else-if="error" class="profile-surface profile-empty">
            <h2 class="profile-section-title">{{ error }}</h2>
            <p class="profile-muted" v-if="unauthorized">Войдите в Library, чтобы посмотреть карточку читателя.</p>
            <router-link v-if="unauthorized" to="/login" class="profile-button">Войти</router-link>
            <button v-else type="button" class="profile-button" @click="load">Повторить</button>
            <router-link to="/" class="profile-button is-secondary ms-2">Главная</router-link>
        </section>
        <article v-else-if="user" class="reader-card profile-surface">
            <img class="reader-cover" :src="coverImage" alt="" @error="coverFailed = true" />
            <div class="reader-card-content">
                <div class="reader-heading">
                    <img class="reader-avatar" :src="avatarImage" alt="Аватар читателя" @error="avatarFailed = true" />
                    <div class="reader-name"><p class="profile-eyebrow">Профиль читателя</p><h1>{{ user.first_name }} {{ user.last_name }}</h1></div>
                    <router-link v-if="$route.name === 'MyCard'" to="/profile" class="profile-button is-secondary reader-edit">Редактировать профиль</router-link>
                </div>
                <section class="reader-about"><h2 class="profile-section-title">О себе</h2><p>{{ user.about_information || 'Читатель пока не рассказал о себе.' }}</p></section>
                <section><h2 class="profile-section-title">Активность</h2>
                    <div class="reader-stats">
                        <div v-if="user.sum_comments != null"><img src="../../../static/img/comments.png" alt="" /><strong>{{ user.sum_comments }}</strong><span>Отзывов</span></div>
                        <div v-if="user.sum_likes != null"><img src="../../../static/img/heart.png" alt="" /><strong>{{ user.sum_likes }}</strong><span>Лайков</span></div>
                        <div v-if="user.sum_watchbooks && user.sum_watchbooks.allWatch != null"><img src="../../../static/img/view.png" alt="" /><strong>{{ user.sum_watchbooks.allWatch }}</strong><span>Просмотров книг</span></div>
                        <div v-if="user.sum_watchbooks && user.sum_watchbooks.uniqueWatch != null"><img src="../../../static/img/book.png" alt="" /><strong>{{ user.sum_watchbooks.uniqueWatch }}</strong><span>Уникальных книг</span></div>
                    </div>
                </section>
                <section class="reader-awards">
                    <h2 class="profile-section-title">Достижения</h2>
                    <p v-if="awardsLoading" class="profile-muted" role="status">Загрузка достижений…</p>
                    <p v-else-if="awardsError" class="profile-notice is-error" role="alert">Не удалось загрузить достижения. <button type="button" class="profile-button is-secondary" @click="loadAwards(requestVersion, id)">Повторить</button></p>
                    <div v-else-if="!awards.length" class="reader-no-awards profile-muted">Пока нет достижений.</div>
                    <div v-else class="reader-awards-grid"><Award v-for="item in awards" :key="item.id" :item="item" /></div>
                </section>
            </div>
        </article>
    </div>
</template>
<script>
import { GET_USER, GET_AWARD } from '../../api-routes';
import defaultCover from '../../../static/img/backgroundUser.jpg';
import defaultAvatar from '../../../static/img/avatar.png';
import Award from '../../components/items/Award.vue';
export default {
    components: { Award },
    data() { return { user: null, error: '', unauthorized: false, loading: true, awards: [], awardsLoading: false, awardsError: false, requestVersion: 0, avatarFailed: false, coverFailed: false }; },
    computed: {
        id() { return this.$route.params.id || this.$store.getters.getprofile.id; },
        profileError() { return this.$store.getters.getProfileError; },
        avatarImage() { return this.user && this.user.avatar && !this.avatarFailed ? '/storage/' + this.user.avatar : defaultAvatar; },
        coverImage() { return this.user && this.user.about_img && !this.coverFailed ? '/storage/' + this.user.about_img : defaultCover; }
    },
    watch: {
        id: { immediate: true, handler() { this.load(); } },
        profileError(value) { if (!this.id && value) { this.error = value; this.loading = false; } }
    },
    beforeUnmount() { this.requestVersion++; },
    methods: {
        async load() {
            // MyCard obtains its ID from the parent profile request; never fetch /undefined.
            const id = this.id; const version = ++this.requestVersion;
            this.loading = true; this.error = ''; this.unauthorized = false; this.user = null; this.awards = []; this.avatarFailed = false; this.coverFailed = false;
            if (!id) { if (this.profileError) { await this.$store.dispatch('GET_API_PROFILE'); if (!this.id && version === this.requestVersion) { this.error = this.profileError || 'Не удалось загрузить профиль'; this.loading = false; } } return; }
            try {
                const response = await fetch(GET_USER + encodeURIComponent(id), { headers: { Accept: 'application/json', Authorization: 'Bearer ' + localStorage.getItem('token') } });
                if (version !== this.requestVersion) return;
                if (response.status === 401 || response.status === 403) { this.unauthorized = true; throw new Error('Доступ ограничен'); }
                if (!response.ok) throw new Error(response.status === 404 ? 'Читатель не найден' : 'Не удалось загрузить карточку');
                const data = (await response.json()).data;
                if (version !== this.requestVersion) return;
                if (!data) throw new Error('Читатель не найден');
                this.user = data; this.loadAwards(version, id);
            } catch (error) { if (version === this.requestVersion) this.error = error.message || 'Не удалось загрузить карточку'; }
            finally { if (version === this.requestVersion) this.loading = false; }
        },
        async loadAwards(version, id) {
            this.awardsLoading = true; this.awardsError = false;
            try {
                const response = await fetch(GET_AWARD + encodeURIComponent(id), { headers: { Accept: 'application/json', Authorization: 'Bearer ' + localStorage.getItem('token') } });
                if (!response.ok) throw new Error('award');
                const data = (await response.json()).data;
                if (version === this.requestVersion) this.awards = Array.isArray(data) ? data.filter(item => item.taskitem) : [];
            } catch (_) { if (version === this.requestVersion) this.awardsError = true; }
            finally { if (version === this.requestVersion) this.awardsLoading = false; }
        }
    }
};
</script>
<style scoped lang="scss">
.reader-page.page-width { padding-block: 34px 52px; }
.reader-card { padding: 0; overflow: hidden; }
.reader-cover { width: 100%; height: clamp(150px, 23vw, 260px); object-fit: cover; background: #294d3b; }
.reader-card-content { padding: 0 30px 30px; }
.reader-heading { display: flex; align-items: flex-end; gap: 20px; margin-top: -45px; position: relative; flex-wrap: wrap; margin-bottom: 30px; }
.reader-avatar { background: #e6efe6; width: 120px; height: 120px; border: 5px solid white; border-radius: 50%; object-fit: cover; box-shadow: 0 3px 10px #173c3225; flex-shrink: 0; }
.reader-name { min-width: 0; flex: 1 1 220px; padding-bottom: 7px; padding-top: 45px; }
.reader-name .profile-eyebrow { margin-bottom: 5px; }
.reader-name h1 { font: clamp(1.35rem,3vw,2rem)/1.3 mb, sans-serif; color: #173c32; margin: 0; overflow-wrap: anywhere; }
.reader-edit { margin-bottom: 7px; }
.reader-about p { white-space: pre-wrap; overflow-wrap: anywhere; color: #52665a; font: .9rem/1.7 mr, sans-serif; margin-bottom: 28px; }
.reader-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-top: 15px; }
.reader-stats div { padding: 16px; border-radius: 12px; background: #f3f6f0; border: 1px solid #e1e9df; min-width: 0; }
.reader-stats img { display: block; width: 26px; height: 26px; object-fit: contain; margin-bottom: 11px; }
.reader-stats strong { display: block; color: #1e5945; font: 1.65rem mb, sans-serif; overflow-wrap: anywhere; }
.reader-stats span { display: block; font: .78rem/1.4 mr, sans-serif; color: #52665a; }
.reader-awards { margin-top: 30px; }
.reader-no-awards { margin-top: 12px; background: #f5f6f1; border-radius: 10px; padding: 18px; }
.reader-awards-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(150px, 100%), 1fr)); gap: 14px; margin-top: 16px; }
.reader-awards-grid :deep(.Award) { max-width: none; box-shadow: none; border: 1px solid #e1e9df; cursor: default; animation: none; }
@media (max-width: 700px) { .reader-card-content { padding: 0 17px 20px; } .reader-heading { gap: 10px 14px; margin-top: -34px; } .reader-avatar { width: 92px; height: 92px; } .reader-name { flex-basis: 145px; padding-top: 34px; } .reader-edit { width: 100%; margin-top: 5px; } .reader-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; } .reader-stats div { padding: 13px; } }
</style>
