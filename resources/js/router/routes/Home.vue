<template>
    <main class="library-home">
        <section class="library-hero">
            <div class="page-width hero-grid">
                <div class="hero-copy">
                    <p class="hero-kicker">ЭЛЕКТРОННАЯ БИБЛИОТЕКА</p>
                    <h1>Истории, которые<br />хочется читать.</h1>
                    <p>Откройте для себя новые книги, сохраните любимые и поделитесь впечатлениями с читателями.</p>
                    <form class="hero-search" @submit.prevent="findBook">
                        <input type="search" v-model="search" aria-label="Поиск книг" placeholder="Название, автор или жанр" />
                        <button type="submit">Найти →</button>
                    </form>
                    <router-link to="/books" class="hero-link">Смотреть весь каталог <span aria-hidden="true">↗</span></router-link>
                </div>
                <div class="hero-note">
                    <span class="hero-note-icon" aria-hidden="true">✦</span>
                    <div><strong>Ваше пространство для чтения</strong><small>Коллекции · отзывы · достижения</small></div>
                </div>
            </div>
        </section>
        <section class="page-width home-section">
            <div class="section-title"><div><p class="eyebrow">КАТАЛОГ</p><h2>Интересные книги</h2></div><router-link to="/books">Все книги →</router-link></div>
            <p v-if="loadingBool" class="library-state" role="status">Загружаем книги…</p>
            <div v-else-if="error" class="library-state" role="alert">Не удалось загрузить книги. <button class="btn book_button_grean" @click="getbook">Повторить</button></div>
            <div v-else-if="books.length" class="books"><Book :item="item" v-for="item in books" :key="item.id" /></div>
            <p v-else class="library-state">Каталог пока пуст. Загляните позже.</p>
        </section>
        <Slider class="page-width home-section" />
    </main>
</template>
<script>
import Book from "../../components/items/Book.vue";
import Slider from "../../components/items/Slider.vue";
import { getApi, GET_NEW_BOOKS } from "../../api-routes";
export default {
    components: { Book, Slider },
    data() { return { books: [], search: "", loadingBool: true, error: false }; },
    mounted() { this.getbook(); },
    methods: {
        findBook() { this.$router.push({ name: 'Search', query: { query: this.search.trim() } }); },
        async getbook() {
            this.loadingBool = true; this.error = false;
            try {
                const r = await getApi(GET_NEW_BOOKS);
                if (!Array.isArray(r.data)) throw new Error('Invalid catalog');
                this.books = r.data;
            } catch (_) { this.error = true; }
            finally { this.loadingBool = false; }
        },
    },
};
</script>
<style lang="scss">
.library-hero {
    position: relative; isolation: isolate; overflow: hidden; color: white; background: #173c32;
    background-image: linear-gradient(90deg, #173c32f7 0%, #173c32dd 50%, #173c3266), url(../../../static/img/forest.jpg);
    background-size: cover; background-position: center;
    padding: clamp(28px, 3.8vw, 52px) 0;
}
.hero-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, .6fr); align-items: end; gap: 32px; }
.hero-copy { max-width: 750px; }
.hero-kicker { color: #bed6ab; font: .72rem mm,sans-serif; margin-bottom: 18px; letter-spacing: .14em; }
.library-hero h1 { font: clamp(2.1rem, 3.8vw, 3.6rem)/1.08 mb,sans-serif; margin-bottom: 18px; letter-spacing: -.05em; }
.library-hero .hero-copy > p:not(.hero-kicker) { font: clamp(.9rem,1.3vw,1.05rem)/1.65 mr,sans-serif; color: #dce8df; max-width: 580px; }
.hero-search { display: flex; gap: 8px; background: white; padding: 6px; border-radius: 11px; max-width: 600px; margin-top: 24px;
    input { min-width: 0; flex: 1; border: 0; padding: 8px 12px; color: #213c31; font-size: .95rem; }
    button { flex-shrink: 0; border: 0; background: #deab60; color: #25372a; padding: 12px 18px; border-radius: 8px; white-space: nowrap; font-size: .9rem; }
}
.hero-link { display: inline-block; font-size: .85rem; color: #dce8df; margin-top: 20px; text-decoration: none; }
.hero-link:hover { color: white; text-decoration: underline; }
.hero-note { justify-self: end; display: flex; align-items: center; gap: 12px; padding: 16px; border-radius: 12px; border: 1px solid #ffffff50; background: #16392fbf; color: #fff;
    strong { font: .85rem mm,sans-serif; display: block; }
    small { color: #c4d5c6; display: block; margin-top: 5px; font-size: .7rem; }
}
.hero-note-icon { color: #deab60; font-size: 1.9rem; }
.home-section { margin-block: 36px; }
.section-title { display: flex; align-items: end; justify-content: space-between; gap: 15px; }
.eyebrow { color: #638171; letter-spacing: .13em; font: .68rem mm,sans-serif; margin-bottom: 6px; }
.section-title h2 { font: clamp(1.3rem,2.4vw,1.8rem) mb,sans-serif; margin-bottom: 0; }
.section-title > a { color: #245641; font-size: .8rem; flex-shrink: 0; text-decoration: none; padding-bottom: 3px; }
.library-state { padding: 25px; border: 1px dashed #cbd9ce; border-radius: 12px; color: #607367; font-size: .95rem; margin-block: 16px; }
@media (max-width: 860px) { .hero-grid { grid-template-columns: 1fr; } .hero-note { display: none; } }
@media (max-width: 600px) { .home-section { margin-block: 25px; } .hero-search input { font-size: .82rem; padding-left: 6px; } .hero-search button { padding: 10px 12px; } }
</style>
