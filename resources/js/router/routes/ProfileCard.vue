<template>
    <section v-if="loading && !ready" class="profile-surface profile-empty" role="status">Загрузка профиля…</section>
    <section v-else-if="loadError && !ready" class="profile-surface profile-empty">
        <h2 class="profile-section-title">Не удалось загрузить профиль</h2>
        <p class="profile-muted">{{ loadError }}</p>
        <button type="button" class="profile-button" @click="reload">Повторить</button>
    </section>
    <form v-else-if="ready" class="profile-edit-grid" @submit.prevent="save">
        <aside class="profile-identity profile-surface">
            <div class="profile-identity-cover" :style="{ backgroundImage: 'url(' + coverImage + ')' }"></div>
            <img class="profile-avatar" :src="avatarImage" alt="Аватар читателя" @error="avatarFailed = true" />
            <h2>{{ fields.first_name }} {{ fields.last_name }}</h2>
            <p class="profile-role">Читатель Library</p>
            <p class="profile-email-preview">{{ email }}</p>
            <p class="profile-muted">Так будет выглядеть ваш профиль для других читателей.</p>
            <router-link class="profile-button is-secondary" to="/profile/mycard">Посмотреть мою карточку</router-link>
            <div class="profile-about-field">
                <label for="about-information">Обо мне</label>
                <textarea id="about-information" v-model="fields.about_information" rows="5" maxlength="50000" placeholder="Расскажите о любимых книгах…"></textarea>
            </div>
        </aside>
        <section class="profile-surface profile-settings">
            <div class="profile-settings-heading">
                <p class="profile-eyebrow">Настройки</p><h2 class="profile-section-title">Личные данные</h2>
                <p class="profile-muted">Обновите имя и внешний вид вашей карточки.</p>
            </div>
            <div class="profile-fields">
                <div><label for="last-name">Фамилия</label><input id="last-name" v-model="fields.last_name" autocomplete="family-name" maxlength="100" required /></div>
                <div><label for="first-name">Имя</label><input id="first-name" v-model="fields.first_name" autocomplete="given-name" maxlength="100" required /></div>
                <div><label for="patronymic">Отчество</label><input id="patronymic" v-model="fields.patronymic" autocomplete="additional-name" maxlength="100" required /></div>
                <div><label for="profile-email">Электронная почта</label><input id="profile-email" :value="email" autocomplete="email" type="email" readonly aria-describedby="email-note" /><small id="email-note">Используется для входа. Изменение здесь недоступно.</small></div>
            </div>
            <div class="profile-files">
                <h3 class="profile-section-title">Оформление карточки</h3>
                <div class="profile-fields">
                    <div><label for="avatar">Аватар</label><div class="profile-file-picker"><input id="avatar" ref="avatarInput" type="file" accept="image/jpeg,image/png,image/gif,image/webp" @change="selectFile($event, 'avatar')" /><span aria-hidden="true">Выбрать файл</span><span class="profile-file-name" aria-hidden="true">{{ fileNames.avatar || 'Файл не выбран' }}</span></div><small>JPG, PNG, GIF или WebP · до 4 МБ</small></div>
                    <div><label for="aboutimg">Фон карточки</label><div class="profile-file-picker"><input id="aboutimg" ref="coverInput" type="file" accept="image/jpeg,image/png,image/gif,image/webp" @change="selectFile($event, 'cover')" /><span aria-hidden="true">Выбрать файл</span><span class="profile-file-name" aria-hidden="true">{{ fileNames.cover || 'Файл не выбран' }}</span></div><small>JPG, PNG, GIF или WebP · до 4 МБ</small></div>
                </div>
            </div>
            <p v-if="message" class="profile-notice" :class="{ 'is-error': failed }" :role="failed ? 'alert' : 'status'">{{ message }}</p>
            <div class="profile-actions">
                <button class="profile-button" type="submit" :disabled="saving">{{ saving ? 'Сохраняем…' : 'Сохранить изменения' }}</button>
                <router-link v-if="admin" class="profile-button is-secondary" to="/admin">Кабинет администратора</router-link>
            </div>
        </section>
    </form>
</template>
<script>
import { UPDATE_PROFILE, authAdminCheck } from '../../api-routes';
import defaultAvatar from '../../../static/img/avatar.png';
import defaultCover from '../../../static/img/backgroundUser.jpg';
export default {
    data() { return { fields: { first_name: '', last_name: '', patronymic: '', about_information: '' }, email: '', avatar: '', cover: '', fileNames: { avatar: '', cover: '' }, avatarPreview: '', coverPreview: '', avatarFailed: false, saving: false, message: '', failed: false, admin: false, ready: false }; },
    computed: {
        profile() { return this.$store.getters.getprofile; },
        loading() { return this.$store.getters.getloading; },
        loadError() { return this.$store.getters.getProfileError; },
        avatarImage() { return this.avatarFailed ? defaultAvatar : (this.avatarPreview || (this.avatar ? '/storage/' + this.avatar : defaultAvatar)); },
        coverImage() { return this.coverPreview || (this.cover ? '/storage/' + this.cover : defaultCover); }
    },
    watch: {
        profile: { immediate: true, handler(value) {
            if (!value || !value.id) { this.ready = false; return; }
            for (const key of Object.keys(this.fields)) this.fields[key] = value[key] || '';
            this.email = value.email || ''; this.avatar = value.avatar || ''; this.cover = value.about_img || ''; this.avatarFailed = false; this.ready = true;
        } }
    },
    mounted() { authAdminCheck().then(response => { this.admin = response.status === 200; }).catch(() => { this.admin = false; }); },
    beforeUnmount() { this.releasePreview('avatar'); this.releasePreview('cover'); },
    methods: {
        reload() { this.$store.dispatch('GET_API_PROFILE'); },
        releasePreview(type) { const key = type + 'Preview'; if (this[key]) URL.revokeObjectURL(this[key]); this[key] = ''; },
        selectFile(event, type) {
            const file = event.target.files[0]; this.releasePreview(type); this.fileNames[type] = '';
            if (!file) return;
            if (file.size > 4 * 1024 * 1024 || !/^image\/(jpeg|png|gif|webp)$/.test(file.type)) {
                event.target.value = ''; this.failed = true; this.message = 'Выберите изображение JPG, PNG, GIF или WebP размером до 4 МБ.'; return;
            }
            this.fileNames[type] = file.name; this[type + 'Preview'] = URL.createObjectURL(file); this.avatarFailed = false; this.message = '';
        },
        async save() {
            if (this.saving) return;
            this.saving = true; this.message = ''; this.failed = false;
            const form = new FormData();
            for (const key of Object.keys(this.fields)) form.append(key, this.fields[key]);
            if (this.$refs.avatarInput.files.length) form.append('avatar', this.$refs.avatarInput.files[0]);
            if (this.$refs.coverInput.files.length) form.append('about_img', this.$refs.coverInput.files[0]);
            try {
                const response = await fetch(UPDATE_PROFILE, { method: 'POST', body: form, headers: { Accept: 'application/json', Authorization: 'Bearer ' + localStorage.getItem('token') } });
                if (!response.ok) {
                    const body = await response.json().catch(() => ({}));
                    const detail = Object.values(body.errors || (body.error && typeof body.error === 'object' ? body.error : {})).flat().filter(x => typeof x === 'string').join(' ');
                    throw new Error(detail || (response.status === 401 ? 'Сеанс истёк. Войдите снова.' : 'Не удалось сохранить данные.'));
                }
                const refreshed = await this.$store.dispatch('GET_API_PROFILE');
                if (refreshed) {
                    this.releasePreview('avatar'); this.releasePreview('cover');
                    if (this.$refs.avatarInput) this.$refs.avatarInput.value = '';
                    if (this.$refs.coverInput) this.$refs.coverInput.value = '';
                    this.fileNames = { avatar: '', cover: '' };
                }
                this.message = refreshed ? 'Изменения сохранены.' : 'Изменения сохранены. Обновите страницу для просмотра.';
            } catch (error) { this.failed = true; this.message = error.message || 'Не удалось сохранить данные. Попробуйте снова.'; }
            finally { this.saving = false; }
        }
    }
};
</script>
<style scoped lang="scss">
.profile-edit-grid { display: grid; grid-template-columns: minmax(240px, .34fr) minmax(0, .66fr); align-items: start; gap: 20px; }
.profile-identity { text-align: center; overflow: hidden; }
.profile-identity-cover { height: 108px; margin: -26px -26px 0; background-color: #294d3b; background-position: center; background-size: cover; }
.profile-avatar { width: 102px; height: 102px; margin-top: -52px; border: 4px solid white; border-radius: 50%; object-fit: cover; background: #e6efe6; box-shadow: 0 3px 10px #173c3225; }
.profile-identity h2 { font: 1.25rem/1.4 mb, sans-serif; color: #173c32; margin: 14px 0 5px; overflow-wrap: anywhere; }
.profile-role { font: .75rem mm, sans-serif; color: #50745d; text-transform: uppercase; letter-spacing: .05em; margin: 0 0 10px; }
.profile-email-preview { font: .82rem mr, sans-serif; color: #5f6e64; overflow-wrap: anywhere; margin-bottom: 14px; }
.profile-about-field { text-align: left; border-top: 1px solid #e6ebe3; padding-top: 20px; margin-top: 23px; }
.profile-settings-heading { margin-bottom: 25px; }
.profile-settings-heading .profile-eyebrow { margin-bottom: 4px; }
.profile-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px 16px; }
label { display: block; font: .85rem/1.4 mm, sans-serif; color: #334b3d; margin-bottom: 7px; }
input,textarea { width: 100%; min-width: 0; font: .9rem/1.45 mr, sans-serif; color: #233b30; background: #fafbf8; border: 1px solid #cfdbd0; border-radius: 8px; padding: 11px 12px; }
input[readonly] { background: #f0f3ee; color: #53675a; }
textarea { resize: vertical; }
small { display: block; margin-top: 6px; color: #627268; font: .75rem/1.4 mr, sans-serif; }
.profile-file-picker { display: flex; gap: 8px; align-items: center; position: relative; border: 1px solid #cfdbd0; border-radius: 8px; background: #fafbf8; padding: 6px; min-height: 43px; }
.profile-file-picker:focus-within { outline: 3px solid #d4974b; outline-offset: 3px; }
.profile-file-picker input[type=file] { position: absolute; inset: 0; opacity: 0; width: 100%; height: 100%; cursor: pointer; }
.profile-file-picker span:first-of-type { flex-shrink: 0; padding: 7px 9px; background: #e6f0e7; border-radius: 6px; color: #1e5945; font: .75rem mm,sans-serif; }
.profile-file-name { min-width: 0; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; color: #52665a; font: .75rem mr,sans-serif; }
.profile-files { border-top: 1px solid #e5ebe3; margin-top: 28px; padding-top: 23px; }
.profile-files h3 { font-size: 1.03rem; margin-bottom: 16px; }
.profile-actions { margin-top: 28px; display: flex; flex-wrap: wrap; gap: 12px; align-items: center; }
@media (max-width: 800px) { .profile-edit-grid { grid-template-columns: 1fr; gap: 15px; } .profile-identity-cover { margin: -18px -18px 0; } }
@media (max-width: 500px) { .profile-fields { grid-template-columns: 1fr; gap: 16px; } .profile-actions .profile-button { width: 100%; } }
</style>
