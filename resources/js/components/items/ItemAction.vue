<template>
    <router-link :to="'/action/' + item.id" class="action-card">
        <img :src="img" alt="" loading="lazy" @error="fallback = true" />
        <div class="action-caption"><h3>{{ item.title_action }}</h3><span>Подробнее →</span></div>
    </router-link>
</template>
<script>
import fonaction from "../../../static/img/fonaction.jpg";
export default {
    props: ["item"],
    data() { return { fallback: false }; },
    computed: { img() { return this.item.img_action && !this.fallback ? '/storage/' + this.item.img_action : fonaction; } }
};
</script>
<style lang="scss">
.action-card { position: relative; display: block; flex: 0 0 min(290px, 80%); aspect-ratio: 16/9; overflow: hidden; border-radius: 12px; text-decoration: none; color: white; background: #234838; scroll-snap-align: start;
    img { width: 100%; height: 100%; display: block; object-fit: cover; }
    &:hover { color: white; }
}
.action-caption { position: absolute; inset: 0; display: flex; flex-direction: column; justify-content: end; padding: 17px; background: linear-gradient(transparent 8%, #0d2f29dd); color: white;
    h3 { font: 1rem mb,sans-serif; overflow-wrap: anywhere; }
    span { font-size: .78rem; color: #d8e6d9; }
}
</style>
