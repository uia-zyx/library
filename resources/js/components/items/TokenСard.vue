<template>
    <article class="session-card">
        <div class="session-header">
            <img v-if="device.icon" :src="device.icon" alt="" />
            <span v-else class="session-device-fallback" aria-hidden="true">▣</span>
            <div class="session-title"><h3>{{ device.name }}</h3><span v-if="current" class="session-current">Текущий сеанс</span><span v-else class="profile-muted">Активный сеанс</span></div>
            <span v-if="item.flagimg" class="session-country">{{ String(item.flagimg).toUpperCase() }}</span>
        </div>
        <dl class="session-details">
            <div v-if="item.ip"><dt>IP</dt><dd>{{ item.ip }}</dd></div>
            <div v-if="item.type"><dt>Протокол</dt><dd>{{ item.type }}</dd></div>
            <div v-if="item.country"><dt>Страна</dt><dd>{{ item.country }}</dd></div>
            <div v-if="item.city"><dt>Город</dt><dd>{{ item.city }}</dd></div>
            <div v-if="item.postal"><dt>Почтовый индекс</dt><dd>{{ item.postal }}</dd></div>
        </dl>
        <p v-if="error" class="profile-notice is-error" role="alert">{{ error }}</p>
        <button v-if="!current" type="button" class="profile-button is-danger" :disabled="pending" @click="logout">{{ pending ? 'Завершаем…' : 'Завершить сеанс' }}</button>
    </article>
</template>
<script>
import android from '../../../static/img/device/android.png';
import ios from '../../../static/img/device/ios.png';
import mac from '../../../static/img/device/mac.png';
import windows from '../../../static/img/device/windows.png';
import { LOGOUT } from '../../api-routes';
export default {
    props: { item: { type: Object, required: true } },
    data() { return { token: localStorage.getItem('token'), pending: false, error: '' }; },
    computed: {
        current() { return !!this.token && this.item.api_token === this.token; },
        device() {
            const ua = String(this.item.browser || '').toLowerCase();
            if (/iphone|ipad/.test(ua)) return { name: /ipad/.test(ua) ? 'iPad' : 'iPhone', icon: ios };
            if (ua.includes('android')) return { name: 'Android', icon: android };
            if (ua.includes('windows')) return { name: 'Windows', icon: windows };
            if (ua.includes('mac os')) return { name: 'Mac', icon: mac };
            return { name: 'Устройство', icon: null };
        }
    },
    methods: {
        async logout() {
            if (this.pending || this.current) return;
            this.pending = true; this.error = '';
            const form = new FormData(); form.append('api_token', this.item.api_token);
            try {
                const response = await fetch(LOGOUT, { method: 'POST', body: form, headers: { Accept: 'application/json', Authorization: 'Bearer ' + this.token } });
                if (response.status !== 204) throw new Error('logout');
                await this.$store.dispatch('GET_TOKENS');
            } catch (_) { this.error = 'Не удалось завершить сеанс. Попробуйте снова.'; }
            finally { this.pending = false; }
        }
    }
};
</script>
<style scoped lang="scss">
.session-card { min-width: 0; border: 1px solid #dfe7dc; border-radius: 12px; background: #f9fbf7; padding: 18px; }
.session-header { display: flex; align-items: center; gap: 12px; }
.session-header img,.session-device-fallback { width: 42px; height: 42px; object-fit: contain; flex-shrink: 0; }
.session-device-fallback { background: #e6f0e7; color: #1e5945; border-radius: 9px; font-size: 1.4rem; display: grid; place-items: center; }
.session-title { flex: 1; min-width: 0; }
.session-title h3 { color: #173c32; font: 1rem mb,sans-serif; margin-bottom: 5px; }
.session-current { color: #245c3e; background: #e1efe4; border-radius: 5px; padding: 4px 7px; font: .72rem mm,sans-serif; }
.session-country { color: #627268; font: .74rem mm,sans-serif; }
.session-details { display: grid; gap: 8px; margin: 18px 0; }
.session-details > div { display: grid; grid-template-columns: minmax(0, .8fr) minmax(0,1.2fr); gap: 8px; }
.session-details dt,.session-details dd { margin: 0; font: .82rem mr,sans-serif; overflow-wrap: anywhere; }
.session-details dt { color: #64746a; }
.session-details dd { color: #233b30; }
</style>
