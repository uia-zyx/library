<template>
    <article class="Book">
        <router-link :to="bookRoute" class="BookImg" :aria-label="'Открыть книгу «' + item.title + '»'">
            <BookCover :item="item" />
        </router-link>
        <div class="BookCnt">
            <p class="book-genre">{{ item.genrename || 'Книга' }}</p>
            <router-link :to="bookRoute" class="book-title" :title="item.title">{{ item.title }}</router-link>
            <p v-if="item.author" class="book-author">{{ item.author }}</p>
            <div class="book-actions">
                <router-link class="btn book_button_grean" :to="bookRoute">Открыть</router-link>
                <button v-if="!collection" type="button" class="favourite-button" :class="{ 'is-favourite': isFavourite }"
                    :aria-label="isFavourite ? 'Удалить из избранного' : 'В избранное'" :aria-pressed="isFavourite"
                    @click="toggleFavourite">
                    <span aria-hidden="true">{{ isFavourite ? '♥' : '♡' }}</span>
                </button>
            </div>
            <p v-if="item.reting !== null && item.reting !== undefined" class="book-rating"><span aria-hidden="true">★</span> {{ item.reting }} / 5</p>
        </div>
    </article>
</template>
<script>
import BookCover from "./BookCover.vue";
export default {
    components: { BookCover },
    props: ["item", "collection"],
    computed: {
        bookRoute() { return { name: 'Bookadout', params: { ganre: this.item.genre || "books", id: this.item.id } }; },
        isFavourite() { return this.$root.cartArrId.some(id => String(id) === String(this.item.id)); }
    },
    methods: {
        toggleFavourite() {
            const ids = this.$root.cartArrId.filter(id => String(id) !== String(this.item.id));
            if (!this.isFavourite) ids.push(this.item.id);
            this.$root.cartArrId = ids;
            localStorage.setItem("cartid", JSON.stringify(ids));
            this.$emit('favourite-change');
        },
    },
};
</script>
<style lang="scss">
.Book {
    display: flex; flex-direction: column; min-width: 0; overflow: hidden;
    border-radius: 14px; background: #fff; border: 1px solid #e1e6dd; padding: 11px;
    box-shadow: 0 3px 12px #203b3110;
    transition: box-shadow .18s, transform .18s;
    &:hover { box-shadow: 0 7px 22px #203b3118; }
}
.BookImg {
    display: block; position: relative; border-radius: 8px; overflow: hidden; text-decoration: none;
    background: #e8eee6; aspect-ratio: 4 / 4.5;
    img { display: block; width: 100%; height: 100%; object-fit: contain; }
}
.BookCnt { display: flex; flex-direction: column; flex: 1; padding-top: 12px; min-width: 0; }
.book-genre { color: #638171; font: .7rem mm, sans-serif; margin-bottom: 5px; overflow-wrap: anywhere; }
.book-title {
    text-decoration: none; font: 1rem mb, sans-serif; line-height: 1.4; color: #213e31;
    display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; overflow-wrap: anywhere;
}
.book-author { font-size: .75rem; color: #697970; margin: 6px 0 0; overflow-wrap: anywhere; }
.book-actions { display: flex; align-items: center; gap: 7px; padding-top: 13px; margin-top: auto;
    .btn { flex: 1; min-width: 0; font-size: .86rem; padding: 8px 3px; border-radius: 8px; }
}
.favourite-button {
    border: 1px solid #dfe7df; background: #fff; color: #406653; width: 36px; height: 36px; border-radius: 8px;
    display: grid; place-items: center; font-size: 1.45rem; line-height: 1; flex-shrink: 0;
    &.is-favourite { color: #b74945; background: #fff1ef; border-color: #e7c7c1; }
}
.book-rating { font: .72rem mr, sans-serif; margin: 9px 0 0; color: #5a6b60; span { color: #a76e20; } }
@media (max-width: 600px) {
    .Book { padding: 8px; border-radius: 11px; }
    .book-title { font-size: .84rem; }
    .book-cover-fallback { background: var(--cover-bg); color: #fff; height: 100%; padding: 14px; display: flex; flex-direction: column; justify-content: center; gap: 7px; position: relative; border-left: 5px solid var(--cover-accent);
    &::before { content: ''; pointer-events: none; position: absolute; inset: 9px; border: 1px solid var(--cover-accent); opacity: .4; border-radius: 2px; }
    .cover-genre { color: var(--cover-accent); text-transform: uppercase; font: .6rem mm,sans-serif; text-align: center; letter-spacing: .13em; }
    .cover-design { color: var(--cover-accent); font-size: clamp(1.5rem,4vw,2.4rem); line-height: 1; text-align: center; margin-block: 4px; }
    .cover-title { font: clamp(.85rem,1.3vw,1.15rem)/1.2 mb,sans-serif; text-align: center; overflow-wrap: anywhere; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
    .cover-author { text-align: center; font: .7rem mr,sans-serif; color: var(--cover-accent); }
}
@media (max-width: 600px) { .book-cover-fallback { padding: 9px; gap: 5px; } .book-cover-fallback::before { inset: 5px; } }
.BookCnt { padding-top: 8px; }
}
</style>
