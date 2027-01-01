<template>
    <div class="NotFound missing-page" @pointermove.passive="updateParallax" @pointerleave="resetParallax">
        <nav class="missing-nav page-width" aria-label="Навигация">
            <router-link :to="{ name: 'Home' }" class="missing-brand">
                <img src="../../../static/img/logo.png" alt="" />
                <span>Library<small>Электронная библиотека</small></span>
            </router-link>
            <router-link :to="{ name: 'Books' }" class="missing-nav-link">Каталог книг →</router-link>
        </nav>

        <main class="missing-main">
            <div class="NotFound404 space-scene" :style="{ '--shift-x': shiftX + 'px', '--shift-y': shiftY + 'px' }" aria-hidden="true">
                <span class="space-four">4</span>
                <div class="orbit-system">
                    <div class="orbit-trajectory"></div>
                    <img class="NotFound404planet orbit-earth" src="../../../static/img/planet.png" alt="" />
                    <div class="NotFound404rocket rocket-orbit">
                        <img class="orbit-rocket" src="../../../static/img/rocket.png" alt="" />
                    </div>
                    <div class="NotFound404moon moon-orbit">
                        <img class="orbit-moon" src="../../../static/img/moon.png" alt="" />
                    </div>
                </div>
                <span class="space-four">4</span>
            </div>

            <section class="NotFoundtext missing-copy">
                <p class="missing-kicker">Ошибка 404</p>
                <h1>Страница не найдена</h1>
                <p class="missing-description">Вы немного сбились с орбиты. Давайте вернёмся в библиотеку и найдём нужную книгу.</p>
                <div class="missing-time">Вы тут уже {{ elapsedLabel }}</div>
                <div class="missing-actions">
                    <router-link :to="{ name: 'Home' }" class="missing-primary">← На главную</router-link>
                    <router-link :to="{ name: 'Books' }" class="missing-secondary">Открыть каталог</router-link>
                </div>
            </section>
        </main>

        <footer class="missing-footer page-width">
            <span>Library · Электронная библиотека</span>
            <router-link :to="{ name: 'Adout' }">О проекте</router-link>
        </footer>
    </div>
</template>

<script>
export default {
    data() {
        return { elapsed: 0, intervalId: null, shiftX: 0, shiftY: 0 };
    },
    computed: {
        elapsedLabel() {
            const n = this.elapsed, last = n % 10, lastTwo = n % 100;
            const form = lastTwo >= 11 && lastTwo <= 14 ? 'секунд' :
                last === 1 ? 'секунду' : last >= 2 && last <= 4 ? 'секунды' : 'секунд';
            return n + ' ' + form;
        },
    },
    mounted() {
        const startedAt = Date.now();
        this.intervalId = window.setInterval(() => {
            this.elapsed = Math.floor((Date.now() - startedAt) / 1000);
        }, 1000);
    },
    beforeUnmount() { window.clearInterval(this.intervalId); },
    methods: {
        updateParallax(event) {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            this.shiftX = ((window.innerWidth / 2 - event.clientX) / window.innerWidth) * 10;
            this.shiftY = ((window.innerHeight / 2 - event.clientY) / window.innerHeight) * 10;
        },
        resetParallax() { this.shiftX = 0; this.shiftY = 0; },
    },
};
</script>

<style lang="scss" scoped>
.missing-page {
    min-height: 100vh; min-height: 100svh; display: flex; flex-direction: column;
    position: relative; isolation: isolate; overflow: hidden;
    background: radial-gradient(ellipse at 50% 40%, #0c264533 0%, #000000a6 56%, #000d 100%), url(../../../static/img/stars.png) center / cover, #000;
    color: #eef4fa; padding-bottom: env(safe-area-inset-bottom,0px);
}
.missing-nav {
    display: flex; align-items: center; justify-content: space-between;
    padding-block: 20px; gap: 12px;
}
.missing-brand {
    display: inline-flex; gap: 12px; align-items: center; color: #f0f3f5;
    text-decoration: none; font: 1.55rem mb,sans-serif; flex-shrink: 0;
    img { width: 35px; height: 35px; object-fit: contain; }
    small { display: block; font: .65rem mr,sans-serif; letter-spacing: .03em; color: #a4b8c2; }
}
.missing-nav-link { color: #e5b572; font: .87rem mm,sans-serif; text-decoration: none; }
.missing-main {
    width: min(100% - 28px,720px); margin: auto; display: flex; flex-direction: column;
    align-items: center; justify-content: center; text-align: center; padding-block: 30px 42px;
}
.space-scene {
    --earth-size: clamp(120px,24vw,200px); --orbit-size: calc(var(--earth-size) * 1.4);
    min-width: 0; max-width: 100%; display: flex; align-items: center; justify-content: center;
    gap: clamp(7px,2.4vw,27px); margin: 20px 0 22px;
    transform: translate(var(--shift-x,0px),var(--shift-y,0px)); transition: transform .12s ease-out;
}
.space-four { font: clamp(4.5rem,10vw,6.6rem)/1 mb,sans-serif; color: #fff; text-shadow: 0 0 24px #ffffff38; flex-shrink: 0; }
.orbit-system { position: relative; width: var(--orbit-size); height: var(--orbit-size); flex-shrink: 0; }
.orbit-trajectory { position: absolute; inset: 5%; border: 1px dashed #b6d5f73b; border-radius: 100%; }
.orbit-earth {
    position: absolute; left: 50%; top: 50%; width: var(--earth-size); height: var(--earth-size);
    transform: translate(-50%,-50%); border-radius: 100%;
    box-shadow: inset 0 0 40px #0099ff75,0 0 38px #0051ff77,0 0 110px #006dcf54;
    animation: earth-spin 200s linear infinite;
}
.rocket-orbit { position: absolute; inset: 0; border-radius: 50%; z-index: 3; animation: rocket-orbit-spin 5s linear infinite; }
.orbit-rocket {
    width: clamp(32px,5.6vw,50px); height: auto; position: absolute; top: 50%; left: 94%;
    transform: translate(-50%,-50%); filter: drop-shadow(0 0 5px #ff5100);
}
.moon-orbit {
    position: absolute; left: 50%; top: 50%; width: clamp(24px,4.2vw,50px); height: auto; z-index: 2;
    transform: translate(-50%,-50%) rotate(120deg) translateX(calc(var(--orbit-size) * -.56)) scale(.65);
    animation: moon-orbit-motion 15s cubic-bezier(.645,.045,.355,1) infinite;
}
.orbit-moon { width: 100%; height: auto; display: block; animation: moon-spin 15s linear infinite; }
.missing-copy { max-width: 620px; min-width: 0; }
.missing-kicker { color: #e5b572; font: .7rem mm,sans-serif; letter-spacing: .16em; text-transform: uppercase; margin-bottom: 12px; }
.missing-copy h1 { font: clamp(1.7rem,3.8vw,2.7rem)/1.16 mb,sans-serif; letter-spacing: -.025em; color: #fff; margin: 0 0 13px; }
.missing-description { color: #adbfce; font: clamp(.85rem,1.3vw,1.02rem)/1.7 mr,sans-serif; max-width: 500px; margin: 0 auto 13px; }
.missing-time { font: .8rem mr,sans-serif; color: #8ca4b9; font-variant-numeric: tabular-nums; min-height: 1.2em; }
.missing-actions { display: flex; justify-content: center; flex-wrap: wrap; gap: 11px; margin-top: 23px; }
.missing-primary, .missing-secondary {
    display: inline-flex; justify-content: center; align-items: center;
    font: .9rem mm,sans-serif; padding: 12px 18px; border-radius: 9px; text-decoration: none; min-height: 46px;
}
.missing-primary { background: #e3aa5e; color: #182b36; border: 1px solid #e3aa5e; &:hover { background: #f2c487; color: #182b36; } }
.missing-secondary { background: #122332b0; border: 1px solid #536e84; color: #f0f3f5; &:hover { background: #223b52; color: #fff; } }
.missing-footer {
    display: flex; justify-content: space-between; flex-wrap: wrap; gap: 8px;
    color: #92a7b3; font-size: .75rem; padding-block: 20px;
    border-top: 1px solid #607c9140; margin-top: auto; a { color: #b6c8d2; text-decoration: none; }
}
@keyframes rocket-orbit-spin { from { transform: rotate(0deg); } to { transform: rotate(-360deg); } }
@keyframes earth-spin { from { transform: translate(-50%,-50%) rotate(0deg); } to { transform: translate(-50%,-50%) rotate(360deg); } }
@keyframes moon-spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
@keyframes moon-orbit-motion {
    0%,100% { transform: translate(-50%,-50%) rotate(120deg) translateX(calc(var(--orbit-size) * -.56)) scale(.65); }
    50% { transform: translate(-50%,-50%) rotate(120deg) translateX(calc(var(--orbit-size) * .56)) scale(1.35); }
}
@media (max-width: 600px) {
    .missing-nav { padding-block: 13px; }
    .missing-brand { font-size: 1.3rem; gap: 8px; img { width: 29px; height: 29px; } small { font-size: .58rem; } }
    .missing-nav-link { font-size: .74rem; }
    .missing-main { padding-block: 20px 32px; }
    .space-scene { --earth-size: clamp(100px,30vw,150px); margin-block: 14px 18px; }
    .space-four { font-size: clamp(3.8rem,16vw,5.15rem); }
    .missing-copy h1 { font-size: 1.72rem; }
    .missing-description { font-size: .84rem; }
    .missing-actions { gap: 7px; }
    .missing-primary,.missing-secondary { flex: 1; font-size: .82rem; padding-inline: 8px; white-space: nowrap; }
}
@media (prefers-reduced-motion: reduce) {
    .space-scene { transform: none; transition: none; }
    .rocket-orbit, .orbit-earth, .moon-orbit, .orbit-moon { animation: none; }
}
</style>
