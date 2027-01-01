<template>
    <main class="page-width catalogue-page">
        <p class="eyebrow">ОТКРОЙТЕ ДЛЯ СЕБЯ НОВОЕ</p><h1 class="page-heading">Каталог книг</h1>
        <section>
            <h2 class="catalogue-subtitle">Жанры</h2>
            <div v-if="genres.length" class="genre-list">
                <router-link :to="'/booksganre/' + item.genre" v-for="item in genres" :key="item.genre">{{ item.genrename }}</router-link>
            </div>
            <p v-else-if="!loading" class="library-state">Нет доступных жанров.</p>
        </section>
        <p v-if="loading" role="status" class="library-state">Загружаем каталог…</p>
        <div v-else-if="error" role="alert" class="library-state">Не удалось загрузить каталог. <button class="btn book_button_grean" @click="loadCatalogue">Повторить</button></div>
        <template v-else>
            <section class="home-section"><div class="section-title"><h2>Популярные</h2></div>
                <div class="books" v-if="getpopularbooks.length"><Book :item="item" v-for="item in getpopularbooks" :key="item.id" /></div>
                <p v-else class="library-state">Здесь пока нет книг.</p>
            </section>
            <section class="home-section"><div class="section-title"><h2>Новые</h2></div>
                <div class="books" v-if="getnewbooks.length"><Book :item="item" v-for="item in getnewbooks" :key="item.id" /></div>
                <p v-else class="library-state">Здесь пока нет книг.</p>
            </section>
        </template>
        <Slider class="home-section" />
    </main>
</template>
<script>
import Slider from "../../components/items/Slider.vue";
import { getApi, GET_ALL_GENRES, GET_NEW_BOOKS, GET_POPULAR_BOOKS } from "../../api-routes";
import Book from "../../components/items/Book.vue";
export default {
    components: { Book, Slider },
    data() { return { genres: [], getpopularbooks: [], getnewbooks: [], loading: true, error: false }; },
    mounted() { this.loadCatalogue(); },
    methods: {
        async loadCatalogue() {
            this.loading = true; this.error = false;
            try {
                const [g,n,p] = await Promise.all([getApi(GET_ALL_GENRES),getApi(GET_NEW_BOOKS),getApi(GET_POPULAR_BOOKS)]);
                if (![g.data,n.data,p.data].every(Array.isArray)) throw new Error('Invalid catalog');
                this.genres = g.data; this.getnewbooks = n.data; this.getpopularbooks = p.data;
            } catch (_) { this.error = true; }
            finally { this.loading = false; }
        }
    }
};
</script>
<style lang="scss">
.catalogue-page { padding-block: 34px; }
.page-heading { font: clamp(1.7rem, 3.6vw, 2.8rem) mb,sans-serif; margin-bottom: 22px; color: #233b30; }
.catalogue-subtitle { font: 1.1rem mm,sans-serif; }
.genre-list { display: flex; flex-wrap: wrap; gap: 8px; margin-block: 14px 26px;
    a { border: 1px solid #d6e0d5; border-radius: 20px; background: #fff; padding: 8px 13px; font-size: .87rem; text-decoration: none; color: #27563f; }
    a:hover { background: #e6f0e7; color: #234a37; }
}
</style>
