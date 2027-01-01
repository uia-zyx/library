<template>
    <div class="book-cover">
        <img v-if="item.bookimg && !fallback" :src="'/storage/' + item.bookimg" :alt="'Обложка: ' + item.title" loading="lazy" @error="fallback = true" />
        <div v-else class="book-cover-fallback" :style="coverStyle" aria-hidden="true">
            <span class="cover-genre">{{ item.genrename || 'LIBRARY' }}</span>
            <span class="cover-design">◈</span>
            <span class="cover-title">{{ item.title }}</span>
            <span class="cover-author">{{ item.author || 'Library' }}</span>
        </div>
    </div>
</template>
<script>
export default {
    props: { item: { type: Object, required: true } },
    data() { return { fallback: false }; },
    watch: { 'item.bookimg'() { this.fallback = false; } },
    computed: {
        coverStyle() {
            const colors = [['#233f38','#91b5a2'],['#613f41','#e3b2a1'],['#334765','#9dbacb'],['#5b472b','#e2c481'],['#46415d','#beb0d7'],['#285157','#b5d3b6']];
            const hash = [...String(this.item.title || this.item.id)].reduce((acc,c)=>(acc * 31 + c.charCodeAt(0)) >>> 0,0);
            const [bg, accent] = colors[hash % colors.length];
            return { '--cover-bg': bg, '--cover-accent': accent };
        }
    }
};
</script>
<style lang="scss">
.book-cover { height: 100%; width: 100%; background: #e8eee6; overflow: hidden; border-radius: inherit; text-decoration: none;
    > img { display: block; width: 100%; height: 100%; object-fit: contain; }
}
.book-cover-fallback { background: var(--cover-bg); color: #fff; height: 100%; padding: 14px; display: flex; flex-direction: column; justify-content: center; gap: 7px; position: relative; border-left: 5px solid var(--cover-accent);
    &::before { content: ''; pointer-events: none; position: absolute; inset: 9px; border: 1px solid var(--cover-accent); opacity: .4; border-radius: 2px; }
    .cover-genre { color: var(--cover-accent); text-transform: uppercase; font: .6rem mm,sans-serif; text-align: center; letter-spacing: .13em; }
    .cover-design { color: var(--cover-accent); font-size: clamp(1.5rem,4vw,2.4rem); line-height: 1; text-align: center; margin-block: 4px; }
    .cover-title { font: clamp(.85rem,1.3vw,1.15rem)/1.2 mb,sans-serif; text-align: center; overflow-wrap: anywhere; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
    .cover-author { text-align: center; font: .7rem mr,sans-serif; color: var(--cover-accent); }
}
@media (max-width: 600px) { .book-cover-fallback { padding: 9px; gap: 5px; } .book-cover-fallback::before { inset: 5px; } }
</style>
