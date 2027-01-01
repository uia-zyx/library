<template>
    <section class="profile-surface token-section">
        <p class="profile-eyebrow">Безопасность</p>
        <h2 class="profile-section-title">Активные сеансы</h2>
        <p class="profile-muted">Просматривайте устройства и завершайте сеансы, которыми больше не пользуетесь.</p>
        <p v-if="loading" class="profile-muted" role="status">Загрузка сеансов…</p>
        <p v-if="error" class="profile-notice is-error" role="alert">{{ error }} <button type="button" class="profile-button is-secondary" @click="load">Повторить</button></p>
        <div v-if="tokens.length" class="token-grid"><TokenCard v-for="item in tokens" :item="item" :key="item.id" /></div>
        <p v-else-if="!loading && !error" class="profile-muted profile-empty">Нет данных об активных сеансах.</p>
    </section>
</template>
<script>
import TokenCard from '../../components/items/TokenСard.vue';
export default {
    components: { TokenCard },
    computed: { tokens() { return this.$store.getters.gettokens; }, loading() { return this.$store.getters.getTokensLoading; }, error() { return this.$store.getters.getTokensError; } },
    mounted() { this.load(); },
    methods: { load() { this.$store.dispatch('GET_TOKENS'); } }
};
</script>
<style scoped>
.token-grid { display: grid; grid-template-columns: repeat(auto-fit,minmax(min(100%,290px),1fr)); gap: 14px; margin-top: 20px; }
</style>
