<template>
    <InfoItem v-if="infopanel" :closeInfo="closeInfo" title="Коллекция" textbody="Ваши коллекции отображаются здесь. Нажмите на название коллекции, чтобы увидеть книги." />
    <section class="profile-surface collections-section">
        <p class="profile-eyebrow">Мои книги</p>
        <div class="collections-heading"><div><h2 class="profile-section-title">Коллекции</h2><p class="profile-muted">Сохраняйте любимые книги в собственных подборках.</p></div><router-link to="/favourites" class="profile-button is-secondary">Избранное</router-link></div>
        <p v-if="loading" role="status" class="profile-muted">Загрузка коллекций…</p>
        <p v-if="error" role="alert" class="profile-notice is-error">{{ error }} <button type="button" class="profile-button is-secondary" @click="getCollections">Повторить</button></p>
        <div v-else-if="!loading && !collections.length" class="profile-empty collection-empty">
            <img src="../../../static/img/bookshelf.png" alt="" /><h3 class="profile-section-title">Пока нет коллекций</h3>
            <p class="profile-muted">Добавьте книги в избранное и создайте первую подборку.</p><router-link to="/books" class="profile-button">Открыть каталог</router-link>
        </div>
        <div v-for="collection in collections" :key="collection.id" class="collection-card">
            <div class="collection-title-row">
                <button type="button" class="collection-toggle" :aria-expanded="openIds.includes(collection.id)" :aria-controls="'collection-books-' + collection.id" @click="toggle(collection.id)">
                    <span><strong>{{ collection.namecollection }}</strong><small>{{ bookCount(books(collection).length) }}</small></span><span aria-hidden="true">{{ openIds.includes(collection.id) ? '−' : '+' }}</span>
                </button>
                <button type="button" class="profile-button is-danger" :aria-label="'Удалить коллекцию ' + collection.namecollection" :disabled="deleting.includes(collection.id)" @click="remove(collection.id)">{{ deleting.includes(collection.id) ? 'Удаляем…' : 'Удалить' }}</button>
            </div>
            <div v-show="openIds.includes(collection.id)" :id="'collection-books-' + collection.id" class="collection-body">
                <div v-if="books(collection).length" class="books"><Book v-for="item in books(collection)" :key="item.id" :item="item" :collection="true" /></div>
                <p v-else class="profile-muted">В этой коллекции пока нет книг.</p>
            </div>
        </div>
    </section>
</template>
<script>
import Book from '../../components/items/Book.vue';
import InfoItem from '../../components/items/InfoItem.vue';
import { GET_COLLECTION, DELL_COLLECTION } from '../../api-routes';
export default {
    components: { Book, InfoItem },
    data() {
        let saved = null;
        try { saved = JSON.parse(localStorage.getItem('infopanelprofile')); } catch (_) { /* Invalid old preference. */ }
        return { collections: [], openIds: [], deleting: [], loading: true, error: '', infopanel: saved };
    },
    mounted() { this.getCollections(); },
    methods: {
        books(collection) { return Array.isArray(collection.books) ? collection.books : []; },
        bookCount(n) { const mod10=n%10, mod100=n%100; return n + ' ' + (mod100>=11 && mod100<=14 ? 'книг' : mod10===1 ? 'книга' : mod10>=2 && mod10<=4 ? 'книги' : 'книг'); },
        toggle(id) { this.openIds = this.openIds.includes(id) ? this.openIds.filter(value => value !== id) : [...this.openIds,id]; },
        closeInfo() { this.infopanel = false; localStorage.setItem('infopanelprofile','false'); },
        async getCollections() {
            this.loading = true; this.error = '';
            try {
                const response = await fetch(GET_COLLECTION, { headers: { Accept: 'application/json', Authorization: 'Bearer ' + localStorage.getItem('token') } });
                if (!response.ok) throw new Error('collections');
                const data = (await response.json()).data;
                this.collections = Array.isArray(data) ? data : [];
                if (this.collections.length && this.infopanel == null) this.infopanel = true;
            } catch (_) { this.error = 'Не удалось загрузить коллекции.'; }
            finally { this.loading = false; }
        },
        async remove(id) {
            if (this.deleting.includes(id)) return;
            this.deleting.push(id); this.error = '';
            try {
                const response = await fetch(DELL_COLLECTION + encodeURIComponent(id), { headers: { Accept: 'application/json', Authorization: 'Bearer ' + localStorage.getItem('token') } });
                if (response.status !== 204) throw new Error('delete');
                this.collections = this.collections.filter(item => item.id !== id);
                this.openIds = this.openIds.filter(value => value !== id);
            } catch (_) { this.error = 'Не удалось удалить коллекцию. Попробуйте снова.'; }
            finally { this.deleting = this.deleting.filter(value => value !== id); }
        }
    }
};
</script>
<style scoped lang="scss">
.collections-heading { display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 10px; margin-bottom: 15px; }
.collection-empty img { width: 68px; height: 68px; object-fit: contain; margin-bottom: 15px; opacity: .8; }
.collection-card { border: 1px solid #dde5da; border-radius: 11px; margin-top: 12px; overflow: hidden; }
.collection-title-row { display: flex; align-items: center; background: #f8faf6; gap: 8px; padding: 8px 12px 8px 0; min-width: 0; }
.collection-toggle { display: flex; align-items: center; justify-content: space-between; flex: 1; min-width: 0; text-align: left; background: transparent; border: 0; padding: 9px 14px; color: #173c32; gap: 10px; }
.collection-toggle strong { display: block; font: .97rem mm,sans-serif; overflow-wrap: anywhere; }
.collection-toggle small { color: #627268; font: .78rem mr,sans-serif; }
.collection-toggle > span:last-child { font-size: 1.3rem; }
.collection-body { border-top: 1px solid #dde5da; padding: 16px; }
.collection-body .books { margin-top: 0; }
@media (max-width: 500px) { .collection-title-row .profile-button { padding: 8px; font-size: .73rem; } .collection-body { padding: 10px; } }
</style>
