<template>
    <main class="profile-page page-width">
        <section class="profile-page-heading">
            <div>
                <p class="profile-eyebrow">Моё пространство</p>
                <h1>Личный кабинет</h1>
                <p>Профиль, коллекции и достижения в одном месте.</p>
            </div>
            <button type="button" class="profile-exit" :disabled="leaving" @click="logout">
                {{ leaving ? 'Выходим…' : 'Выйти из аккаунта' }}
            </button>
        </section>
        <p v-if="error" class="profile-notice is-error" role="alert">{{ error }}</p>
        <nav class="profile-nav" aria-label="Разделы личного кабинета">
            <router-link to="/profile" exact-active-class="profile-nav-active"><img src="../../../static/img/profile.png" alt="" />Профиль</router-link>
            <router-link to="/profile/token" active-class="profile-nav-active"><img src="../../../static/img/responsive.png" alt="" />Сеансы</router-link>
            <router-link to="/profile/mycard" active-class="profile-nav-active"><img src="../../../static/img/id-card.png" alt="" />Моя карточка</router-link>
            <router-link to="/profile/collections" active-class="profile-nav-active"><img src="../../../static/img/bookshelf.png" alt="" />Коллекции</router-link>
            <router-link to="/profile/top" active-class="profile-nav-active"><img src="../../../static/img/podium.png" alt="" />Рейтинг</router-link>
        </nav>
        <router-view></router-view>
    </main>
</template>
<script>
import { LOGOUT } from '../../api-routes';
export default {
    data() { return { leaving: false, error: '' }; },
    mounted() { this.$store.dispatch('GET_API_PROFILE'); },
    methods: {
        async logout() {
            if (this.leaving) return;
            this.leaving = true; this.error = '';
            const token = localStorage.getItem('token');
            const form = new FormData(); form.append('api_token', token || '');
            try {
                const response = await fetch(LOGOUT, { method: 'POST', body: form, headers: { Accept: 'application/json', Authorization: 'Bearer ' + token } });
                // A previously expired/revoked session is already logged out.
                if (response.status !== 204 && response.status !== 401) throw new Error('logout');
                localStorage.removeItem('token');
                this.$store.commit('setProfiled', {}); this.$store.commit('setTokens', []); this.$store.commit('setAuth', false);
                await this.$router.replace('/');
            } catch (_) { this.error = 'Не удалось выйти. Попробуйте ещё раз.'; }
            finally { this.leaving = false; }
        }
    }
};
</script>
<style lang="scss">
.profile-page { padding-block: 34px 52px; }
.profile-page-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 20px; margin-bottom: 24px; }
.profile-page-heading h1 { font: clamp(1.65rem, 3.2vw, 2.45rem)/1.2 mb, sans-serif; color: #173c32; margin: 4px 0 7px; }
.profile-page-heading p { color: #67766d; margin: 0; font: .9rem/1.6 mr, sans-serif; }
.profile-eyebrow { color: #5b7c69 !important; font: .72rem/1.5 mm, sans-serif !important; text-transform: uppercase; letter-spacing: .14em; }
.profile-exit { color: #8d3936; background: #fff; border: 1px solid #e8d2cf; padding: 11px 15px; border-radius: 9px; white-space: nowrap; }
.profile-exit:hover { background: #fff4f3; color: #6f201d; }
.profile-exit:disabled { opacity: .6; cursor: wait; }
.profile-nav { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 7px; background: #fff; border: 1px solid #dde5da; box-shadow: 0 3px 14px #173c320a; border-radius: 14px; padding: 8px; margin-bottom: 24px; }
.profile-nav a { display: flex; align-items: center; justify-content: center; gap: 10px; padding: 12px 8px; min-height: 56px; border-radius: 9px; color: #52665a; text-decoration: none; font: .9rem mm, sans-serif; min-width: 0; }
.profile-nav a:hover,.profile-nav .profile-nav-active { color: #173c32; background: #e6f0e7; }
.profile-nav img { width: 27px; height: 27px; object-fit: contain; flex-shrink: 0; }
.profile-surface { min-width: 0; padding: 26px; border: 1px solid #dde5da; border-radius: 16px; background: white; box-shadow: 0 3px 18px #173c320b; }
.profile-section-title { margin: 0 0 5px; font: 1.24rem/1.35 mb, sans-serif; color: #173c32; }
.profile-muted { color: #5f6e64; font: .88rem/1.6 mr, sans-serif; }
.profile-notice { padding: 12px 15px; margin: 10px 0; border-radius: 9px; color: #245c3e; background: #e8f4eb; font: .85rem/1.5 mr, sans-serif; overflow-wrap: anywhere; }
.profile-notice.is-error { color: #822d28; background: #fff0ef; border: 1px solid #ebd0ce; }
.profile-button { background: #1e5945; border: 1px solid #1e5945; color: white; border-radius: 9px; padding: 11px 18px; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 8px; font: .86rem mm, sans-serif; }
.profile-button:hover { color: white; background: #174736; }
.profile-button:disabled { opacity: .6; cursor: wait; }
.profile-button.is-secondary { background: white; color: #1e5945; border-color: #b7cbbb; }
.profile-button.is-secondary:hover { background: #edf4ed; }
.profile-button.is-danger { background: white; color: #8d3936; border-color: #e8d2cf; }
.profile-button.is-danger:hover { background: #fff4f3; }
.profile-empty { text-align: center; padding: 36px 15px; }
.profile-empty p { margin: 8px auto 16px; max-width: 460px; }
@media (max-width: 800px) { .profile-page { padding-block: 24px 35px; } .profile-nav { gap: 3px; padding: 6px; } .profile-nav a { flex-direction: column; font-size: .73rem; gap: 5px; padding: 9px 3px; text-align: center; } .profile-nav img { width: 24px; height: 24px; } .profile-surface { padding: 18px; } }
@media (max-width: 410px) { .profile-page-heading { flex-wrap: wrap; gap: 12px; margin-bottom: 15px; } .profile-exit { padding: 8px 12px; font-size: .78rem; } .profile-nav a { font-size: .62rem; } .profile-nav { margin-bottom: 16px; } }
</style>
