<template>
    <div class="library-shell">
        <header class="header_menu">
            <nav class="library-nav page-width" aria-label="Основная навигация">
                <router-link to="/" class="library-brand"><img src="../../static/img/logo.png" alt="" /><span>Library<small>Электронная библиотека</small></span></router-link>
                <div class="library-nav-links">
                    <router-link to="/" exact-active-class="nav-selected">Главная</router-link>
                    <router-link to="/books" :class="{ 'nav-selected': ['Books','Ganre','Bookadout','Action'].includes($route.name) }">Книги</router-link>
                    <router-link to="/search" active-class="nav-selected">Поиск</router-link>
                    <router-link to="/favourites" active-class="nav-selected">Избранное <span class="nav-count">{{ $root.cartArrId.length }}</span></router-link>
                    <router-link class="nav-account" to="/profile">Личный кабинет</router-link>
                </div>
            </nav>
        </header>
        <div class="cntmain">
            <router-view></router-view>
            <footer class="library-footer" v-if="$route.name !== 'ChatBook'">
                <div class="page-width footer-content">
                    <router-link to="/" class="footer-brand">Library</router-link>
                    <span>Электронная библиотека</span>
                    <router-link to="/about">О проекте</router-link>
                </div>
            </footer>
        </div>
        <nav class="menumobile" aria-label="Мобильная навигация">
            <router-link to="/" class="menumobileItem" exact-active-class="active_menu"><img src="../../static/img/home.png" alt="" /><span>Главная</span></router-link>
            <router-link to="/books" class="menumobileItem" :class="{ active_menu: ['Books','Ganre','Bookadout','Action'].includes($route.name) }"><img src="../../static/img/books-stack-of-three.png" alt="" /><span>Книги</span></router-link>
            <router-link to="/search" class="menumobileItem" active-class="active_menu"><img src="../../static/img/search.png" alt="" /><span>Поиск</span></router-link>
            <router-link to="/favourites" class="menumobileItem" active-class="active_menu"><img src="../../static/img/favorites.png" alt="" /><span>Избранное</span><span v-if="$root.cartArrId.length" class="itemfolover">{{ $root.cartArrId.length }}</span></router-link>
            <router-link to="/profile" class="menumobileItem" :class="{ active_menu: $route.meta.name === 'profile' }"><img src="../../static/img/profile.png" alt="" /><span>Профиль</span></router-link>
        </nav>
    </div>
</template>
<style lang="scss">
.library-shell { min-height: 100vh; display: flex; flex-direction: column; }
.header_menu {
    position: sticky; inset: 0 0 auto; width: 100%; height: auto; min-height: 76px;
    background: #173c32; box-shadow: 0 2px 12px #163c3220; z-index: 20;
}
.library-nav { display: flex; justify-content: space-between; align-items: center; gap: 20px; padding-block: 14px; }
.library-brand { display: inline-flex; gap: 12px; align-items: center; font: 1.55rem mb, sans-serif; color: white; text-decoration: none; flex-shrink: 0;
    img { display: block; width: 35px; height: 35px; object-fit: contain; }
    small { display: block; font: 0.65rem mr, sans-serif; letter-spacing: .03em; color: #b6d2c4; }
    &:hover { color: white; }
}
.library-nav-links { display: flex; gap: clamp(4px,1vw,16px); align-items: center;
    a { color: #edf5ef; text-decoration: none; padding: 10px 12px; border-radius: 9px; font-size: .9rem; white-space: nowrap; }
    a:hover, .nav-selected { color: white; background: #ffffff19; }
    .nav-account { border: 1px solid #ffffff50; }
}
.nav-count { display: inline-flex; justify-content: center; min-width: 20px; padding-inline: 5px; background: #c9e6d3; color: #173c32; border-radius: 14px; font-size: .75rem; }
.cntmain { display: flex; flex-direction: column; flex: 1; min-height: 0; }
.cntmain > main { flex-grow: 1; min-width: 0; }
.library-footer { margin-top: auto; border-top: 1px solid #e0e6df; background: #fff; padding: 25px 0; }
.footer-content { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; font-size: .85rem; color: #68756c;
    a:last-child { margin-left: auto; color: #1e5945; }
}
.footer-brand { text-decoration: none; font-family: mb, sans-serif; color: #173c32; }
.menumobile { display: none; }
@media (max-width: 860px) {
    .library-nav-links { display: none; }
    .header_menu { min-height: 58px; }
    .library-nav { padding-block: 8px; }
    .library-brand { font-size: 1.3rem; img { width: 29px; height: 29px; } small { font-size: .58rem; } }
    .library-shell { padding-bottom: calc(62px + env(safe-area-inset-bottom, 0px)); }
    .menumobile {
        position: fixed; width: 100%; bottom: 0; left: 0; z-index: 21; display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 2px; padding: 5px 4px calc(5px + env(safe-area-inset-bottom, 0px));
        background: #fff; border-top: 1px solid #dfe5dc; box-shadow: 0 -3px 14px #173c3213;
    }
    .menumobileItem {
        text-decoration: none; position: relative; display: flex; flex-direction: column; align-items: center; justify-content: center;
        gap: 3px; min-height: 50px; border-radius: 9px; font-size: clamp(.55rem,2.1vw,.68rem); color: #57665d;
        img { width: 21px; height: 21px; object-fit: contain; }
        &.active_menu { background: #e6f0e7; color: #173c32; box-shadow: none; font-weight: bold; }
    }
    .itemfolover { position: absolute; top: 2px; left: calc(50% + 10px); background: #1e5945; color: white; font-size: .65rem; border-radius: 10px; padding: 2px 4px; }
}
</style>
