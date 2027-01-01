<template>
    <section aria-label="Интересные подборки">
        <div class="section-title"><div><p class="eyebrow">ПОДБОРКИ</p><h2>Интересные подборки</h2></div>
            <div class="slider-controls" v-if="actions.length > 1">
                <button type="button" aria-label="Предыдущая подборка" @click="scrollSlider(-1)">‹</button>
                <button type="button" aria-label="Следующая подборка" @click="scrollSlider(1)">›</button>
            </div>
        </div>
        <p v-if="loading" role="status" class="library-state">Загружаем подборки…</p>
        <p v-else-if="error" class="library-state" role="alert">Не удалось загрузить подборки. <button class="btn book_button_grean" @click="load">Повторить</button></p>
        <div v-else-if="actions.length" class="slider-track" ref="track">
            <ItemAction v-for="item in actions" :item="item" :key="item.id" />
        </div>
        <p v-else class="library-state">Пока нет подборок.</p>
    </section>
</template>
<script>
import ItemAction from "./ItemAction.vue";
import { getApi, GET_ACTION } from "../../api-routes";
export default {
    components: { ItemAction },
    data() { return { actions: [], loading: true, error: false }; },
    mounted() { this.load(); },
    methods: {
        scrollSlider(direction) {
            const track = this.$refs.track;
            track?.scrollBy({ left: Math.max(220, track.clientWidth * .8) * direction, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' });
        },
        async load() {
            this.loading = true; this.error = false;
            try { const r = await getApi(GET_ACTION); if (!Array.isArray(r.data)) throw new Error('Invalid collections'); this.actions = r.data; }
            catch (_) { this.error = true; }
            finally { this.loading = false; }
        }
    }
};
</script>
<style lang="scss">
.slider-track { display: flex; gap: 14px; overflow-x: auto; margin-block: 16px; scroll-snap-type: x mandatory; padding-bottom: 12px; }
.slider-controls { display: flex; gap: 5px; button { width: 36px; height: 36px; border-radius: 9px; border: 1px solid #dbe5d9; color: #234a37; background: #fff; font-size: 1.4rem; line-height: 1; } }
</style>
