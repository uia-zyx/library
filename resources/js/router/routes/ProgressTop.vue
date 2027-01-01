<template>
    <section class="profile-surface">
        <p class="profile-eyebrow">Сообщество</p><h2 class="profile-section-title">Рейтинг читателей · топ 100</h2><p class="profile-muted">Места в рейтинге определяются по баллам достижений.</p>
        <p v-if="loading" class="profile-muted" role="status">Загрузка рейтинга…</p>
        <p v-if="error" class="profile-notice is-error" role="alert">{{ error }} <button type="button" class="profile-button is-secondary" @click="load">Повторить</button></p>
        <div v-if="awardstop.length" class="reader-leaderboard">
            <router-link v-for="(item, i) in awardstop" :key="item.awardUsers.id" :to="'/user/' + item.awardUsers.id" class="reader-rank" :class="'rank-' + (i + 1)">
                <span class="rank-number">{{ i + 1 }}</span><strong>{{ item.awardUsers.last_name }} {{ item.awardUsers.first_name }}</strong><span class="rank-points">{{ item.sunPoints }} баллов</span>
            </router-link>
        </div><p v-else-if="!loading && !error" class="profile-muted profile-empty">Рейтинг пока пуст.</p>
    </section>
</template>
<script>
export default {
    computed: { awardstop() { return this.$store.getters.getawards; }, loading() { return this.$store.getters.getAwardsLoading; }, error() { return this.$store.getters.getAwardsError; } },
    mounted() { if (!this.awardstop.length) this.load(); }, methods: { load() { this.$store.dispatch('GET_API_AWARDS'); } }
};
</script>
<style scoped>
.reader-leaderboard { display: grid; gap: 8px; margin-top: 20px; }
.reader-rank { display: grid; grid-template-columns: 38px minmax(0,1fr) max-content; align-items: center; gap: 14px; color: #233b30; border: 1px solid #dee6db; border-radius: 10px; text-decoration: none; padding: 12px; background: #f9fbf7; }
.reader-rank:hover { color: #173c32; background: #edf4ed; }
.rank-number { border-radius: 50%; display: grid; place-items: center; width: 34px; height: 34px; background: #e6f0e7; font: .87rem mb,sans-serif; }
.rank-1 .rank-number { background: #f5df9a; }.rank-2 .rank-number { background: #dce1e0; }.rank-3 .rank-number { background: #e5c4a3; }
.reader-rank strong { font: .9rem mm,sans-serif; overflow-wrap: anywhere; }.rank-points { color: #52665a; font: .8rem mm,sans-serif; }
@media(max-width:500px){.reader-rank { gap: 7px; grid-template-columns: 34px minmax(0,1fr) max-content; padding: 9px; }.rank-points{font-size:.72rem;}}
</style>
