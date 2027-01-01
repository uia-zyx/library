<template>
    <main class="page-width catalogue-page">
        <p class="eyebrow">КАТАЛОГ</p><h1 class="page-heading">Поиск книг</h1>
        <form class="catalogue-search" @submit.prevent="setSearch">
            <label class="visually-hidden" for="searchbook">Название, автор или жанр</label>
            <input id="searchbook" type="search" v-model="search" placeholder="Название, автор или жанр" />
            <button type="submit" class="btn book_button_grean">Найти</button>
        </form>
        <p v-if="loadingBool" class="library-state" role="status">Ищем книги…</p>
        <div v-else-if="error" class="library-state" role="alert">Поиск недоступен. <button class="btn book_button_grean" @click="getBook">Повторить</button></div>
        <template v-else>
            <div class="section-title home-section"><h2>Результаты поиска</h2><span aria-live="polite">{{ books.length }} найдено</span></div>
            <div v-if="books.length" class="books"><Book :item="item" v-for="item in books" :key="item.id" /></div>
            <p v-else class="library-state">По вашему запросу ничего не найдено. Попробуйте другое название или автора.</p>
        </template>
    </main>
</template>
<script>
import { getApi, SEARCH_BOOK } from "../../api-routes";
import Book from "../../components/items/Book.vue";
export default {
    components: { Book },
    data() { return { search: String(this.$route.query.query ?? ''), books: [], loadingBool: true, error: false, requestId: 0 }; },
    watch: { '$route.query.query'(value) { if (this.$route.name !== 'Search') return; this.search = String(value ?? ''); this.getBook(); } },
    mounted() { this.getBook(); },
    beforeUnmount() { this.requestId++; },
    methods: {
        setSearch() {
            const query = this.search.trim();
            if (query === String(this.$route.query.query ?? '')) this.getBook();
            else this.$router.push({ name: 'Search', query: { query } });
        },
        async getBook() {
            const id = ++this.requestId, query = this.search;
            this.loadingBool = true; this.error = false;
            try {
                const r = await getApi(SEARCH_BOOK + encodeURIComponent(query));
                if (!Array.isArray(r.data)) throw new Error('Invalid results');
                if (id === this.requestId) this.books = r.data;
            } catch (_) { if (id === this.requestId) this.error = true; }
            finally { if (id === this.requestId) this.loadingBool = false; }
        },
    },
};
</script>
<style lang="scss">
.catalogue-search { display: flex; gap: 8px; background: #fff; padding: 9px; border: 1px solid #dfe6dc; border-radius: 12px; max-width: 720px;
    input { flex: 1; min-width: 0; border: 0; padding: 8px; color: #233b30; }
    button { font-size: .9rem; padding: 8px 18px; border-radius: 8px; }
}
</style>
