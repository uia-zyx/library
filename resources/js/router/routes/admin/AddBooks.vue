<template  >
    <div class="container  ">
        <div class="form d-flex flex-column bg-dark p-5 ml-3  mr-3">

            <div class="mb-2">
                <h2>Создать жанр</h2>
                <div class="mb-2">
                    <label for="genre-slug" class="form-label text-light">аббревиатура жанра на английском
                    </label>
                    <input type="text" v-model="genre" class="form-control" id="genre-slug"
                        placeholder="введите аббревиатуру" />
                </div>
                <div class="mb-2">
                    <label for="genre-name" class="form-label text-light">Назавание жанра
                    </label>
                    <input type="text" v-model="genrename" class="form-control" id="genre-name"
                        placeholder="введите назавание" />
                </div>
                <button type="button" @click="createGanre()" class="btn btn-primary">
                    Создать жанр
                </button>
            </div>
            <div class="mb-2">
                <h2>Создать стутус</h2>
                <div class="mb-2">
                    <label for="status-name" class="form-label text-light">Назавание стутус
                    </label>
                    <input type="text" v-model="status" class="form-control" id="status-name"
                        placeholder="введите назавание" />
                </div>
                <button type="button" @click="createStatus()" class="btn btn-primary">
                    Создать статус
                </button>
            </div>
            <h2>Добавить книгу</h2>
            <section class="metadata-panel mb-4" aria-labelledby="metadata-title">
                <h3 id="metadata-title">Поиск метаданных в каталогах</h3>
                <p class="metadata-hint">Найдите книгу по названию, автору или ISBN. Выберите результат для заполнения полей ниже. Обложка и файл книги загружаются вручную; внешние файлы не скачиваются.</p>
                <form class="metadata-search" @submit.prevent="searchMetadata">
                    <div>
                        <label for="metadata-query" class="form-label">Название, автор или ISBN</label>
                        <input id="metadata-query" v-model.trim="metadataQuery" class="form-control" maxlength="120" minlength="2" required :disabled="metadataLoading" placeholder="Например, Лев Толстой" />
                    </div>
                    <div>
                        <label for="metadata-provider" class="form-label">Источник</label>
                        <select id="metadata-provider" v-model="metadataProvider" :disabled="metadataLoading" class="form-select">
                            <option value="all">Все источники</option>
                            <option value="openlibrary">Open Library</option>
                            <option value="gutenberg">Project Gutenberg (Gutendex)</option>
                        </select>
                    </div>
                    <button class="btn btn-primary" type="submit" :disabled="metadataLoading || metadataQuery.length < 2">{{ metadataLoading ? 'Поиск…' : 'Найти' }}</button>
                </form>
                <p v-if="metadataError" role="alert" class="metadata-error mb-2">{{ metadataError }}</p>
                <div role="status" aria-live="polite" class="metadata-status" v-if="metadataSearched">
                    <p v-for="(state, provider) in metadataStates" :key="provider" class="mb-1">
                        {{ providerName(provider) }}: {{ metadataStateText(state) }}
                    </p>
                    <p v-if="!metadataResults.length && !metadataError">Нет подходящих результатов. Уточните запрос или выберите другой источник.</p>
                </div>
                <ul v-if="metadataResults.length" class="metadata-results list-unstyled mt-3 mb-0">
                    <li v-for="item in metadataResults" :key="item.source + ':' + item.source_id" class="metadata-result">
                        <div class="metadata-result-text">
                            <strong>{{ item.title }}</strong>
                            <span>{{ item.author || 'Автор не указан' }}<template v-if="item.release"> · {{ item.release }}</template></span>
                            <a :href="item.source_url" target="_blank" rel="noopener noreferrer">{{ providerName(item.source) }} ↗</a>
                        </div>
                        <button class="btn btn-outline-light btn-sm" type="button" @click="selectMetadata(item)">Заполнить поля</button>
                    </li>
                </ul>
                <div v-if="selectedMetadata" class="metadata-selected mt-3">
                    <span>Источник: <a :href="selectedMetadata.source_url" target="_blank" rel="noopener noreferrer">{{ providerName(selectedMetadata.source) }} ↗</a></span>
                    <button class="btn btn-sm btn-outline-light" type="button" @click="selectedMetadata = null">Убрать источник</button>
                </div>
            </section>
            <div class="mb-2">
                <label for="book-title" class="form-label text-light">Назавание книги</label>
                <input type="text" v-model="title" class="form-control" id="book-title"
                    placeholder="введите назавание" />
            </div>
            <div class="mb-2">
                <label for="book-description" class="form-label text-light">Описание</label>
                <textarea type="text" v-model="description" class="form-control" rows="6" id="book-description"
                    placeholder="введите Описание" />
            </div>
            <div class="mb-2">
                <label for="book-genre" class="form-label text-light">Выберите жанр</label>
                <select id="book-genre" class="form-select" v-model="genre_book_id">
                    <option v-for="(item, index) in genres" :key="index" :value="item.id">
                        {{ item.genrename }}
                    </option>
                </select>
            </div>
            <div class="mb-2">
                <label for="book-status" class="form-label text-light">Выберите статус</label>
                <select id="book-status" class="form-select" v-model="book_status_id">
                    <option v-for="(item, index) in statuses" :key="index" :value="item.id">
                        {{ item.status }}
                    </option>
                </select>
                <div class="mb-2 pt-2">
                    <label for="bookimg" class="form-label text-light">Обложка книги</label>
                    <input class="form-control" type="file" id="bookimg" />
                </div>
                <div class="mb-2 pt-2">
                    <label for="bookurl" class="form-label text-light">Файл книги</label>
                    <input class="form-control" type="file" id="bookurl" />
                </div>
                <div class="mb-2">
                    <label for="customRange1" class="form-label text-light">Рейтинг {{ reting }}</label>
                    <input type="range" v-model="reting" class="form-range" min="0" step="0.1" max="5"
                        id="customRange1" />
                </div>
                <div class="mb-2">
                    <label for="book-release" class="form-label text-light">дата написания</label>
                    <input type="text" v-model="release" class="form-control" id="book-release"
                        placeholder="введите дату" />
                </div>
                <div class="mb-2">
                    <label for="book-author" class="form-label text-light">Автор</label>
                    <input type="text" v-model="author" class="form-control" id="book-author"
                        placeholder="введите Автора" />
                </div>
                <p v-if="bookError" role="alert" class="metadata-error">{{ bookError }}</p>
                <button type="button" class="btn btn-primary" :disabled="bookSaving" @click="setBook()">
                    {{ bookSaving ? 'Сохранение…' : 'Создать книгу' }}
                </button>
            </div>
        </div>
    </div>
</template>
<script>
import {
    CREATE_BOOKS,
    GET_ALL_GENRES,
    getApi,
    CREATE_GENRE,
    CREATE_STARUS,
    GET_STARUSES,
    SEARCH_BOOK,
    DELETE_BOOK,
} from "../../../api-routes";

export default {
    data() {
        return {
            title: "",
            author: "",
            description: "",
            genre_book_id: null,
            book_status_id: "",
            bookimg: "",
            bookurl: "",
            reting: 0,
            release: "",
            genres: [],
            genre: "",
            genrename: "",
            status: "",
            statuses: [],
            books: [],
            searchbook: "",
            metadataQuery: "",
            metadataProvider: "all",
            metadataLoading: false,
            metadataSearched: false,
            metadataError: "",
            metadataStates: {},
            metadataResults: [],
            selectedMetadata: null,
            bookError: "",
            bookSaving: false,
        };
    },
    mounted() {
        this.getGanres();
        this.getStatus();
    },
    methods: {
        providerName(provider) {
            return provider === 'openlibrary' ? 'Open Library' : 'Project Gutenberg';
        },
        metadataStateText(state) {
            return state === 'ok' ? 'поиск завершён' : state === 'rate_limited'
                ? 'подождите несколько секунд и повторите поиск'
                : 'источник временно недоступен';
        },
        async searchMetadata() {
            if (this.metadataLoading || this.metadataQuery.length < 2) return;
            this.metadataLoading = true;
            this.metadataSearched = false;
            this.metadataError = '';
            this.metadataStates = {};
            this.metadataResults = [];
            try {
                const response = await fetch('/api/admin/book-metadata/search', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'Authorization': 'Bearer ' + localStorage.getItem('token'),
                    },
                    body: JSON.stringify({ query: this.metadataQuery, provider: this.metadataProvider }),
                });
                if (!response.ok) {
                    this.metadataError = response.status === 401 || response.status === 403
                        ? 'Поиск доступен только администратору после входа.'
                        : response.status === 429 ? 'Слишком много запросов. Повторите через минуту.'
                        : 'Не удалось выполнить поиск. Проверьте запрос и повторите.';
                    return;
                }
                const result = await response.json();
                this.metadataResults = Array.isArray(result.data) ? result.data : [];
                this.metadataStates = result.providers || {};
            } catch (error) {
                this.metadataError = 'Не удалось соединиться с сервером.';
            } finally {
                this.metadataSearched = true;
                this.metadataLoading = false;
            }
        },
        selectMetadata(item) {
            this.title = item.title;
            this.author = item.author || '';
            this.release = item.release || '';
            this.selectedMetadata = item;
            this.bookError = '';
        },
        dellbook(i) {
            fetch(DELETE_BOOK + i, {
                method: "GET",
                headers: {
                    Authorization: "Bearer " + localStorage.getItem("token"),
                },
            }).then((r) => this.setSearch());
        },
        setSearch() {
            getApi(SEARCH_BOOK + this.searchbook).then((r) => {
                this.books = r.data;
            });
        },

        getStatus() {
            getApi(GET_STARUSES).then((r) => {
                console.log(r);
                this.statuses = r.data;
            });
        },
        createStatus() {
            const formdata = new FormData();
            formdata.append("status", this.status.toLowerCase());
            fetch(CREATE_STARUS, {
                method: "POST",
                body: formdata,
                headers: {
                    Accept: "multipart/form-data",
                    Authorization: "Bearer " + localStorage.getItem("token"),
                },
            }).then((r) => {
                if (r.status == 204) {
                    this.status = "";
                    this.getStatus();
                    alert("Cтатус создан");
                }
            });
        },
        createGanre() {
            const formdata = new FormData();
            formdata.append("genre", this.genre.toLowerCase().replace(" ", ""));
            formdata.append("genrename", this.genrename.toLowerCase());
            fetch(CREATE_GENRE, {
                method: "POST",
                body: formdata,
                headers: {
                    Accept: "multipart/form-data",
                    Authorization: "Bearer " + localStorage.getItem("token"),
                },
            }).then((r) => {
                if (r.status == 204) {
                    this.genre = "";
                    this.genrename = "";
                    this.getGanres();
                    alert("жанр создан");
                }
            });
        },
        getGanres() {
            getApi(GET_ALL_GENRES).then((r) => {
                this.genres = r.data;
            });
        },
        async setBook() {
            if (this.bookSaving) return;
            this.bookError = '';
            this.bookSaving = true;
            const bookimg = document.querySelector('#bookimg');
            const bookurl = document.querySelector('#bookurl');
            const formdata = new FormData();
            formdata.append('title', this.title);
            formdata.append('author', this.author);
            formdata.append('description', this.description);
            if (this.genre_book_id !== null && this.genre_book_id !== '') formdata.append('genre_book_id', this.genre_book_id);
            if (this.book_status_id !== null && this.book_status_id !== '') formdata.append('book_status_id', this.book_status_id);
            formdata.append('reting', this.reting);
            formdata.append('release', this.release);
            if (this.selectedMetadata) {
                formdata.append('metadata_provider', this.selectedMetadata.source);
                formdata.append('metadata_id', this.selectedMetadata.source_id);
            }
            if (bookimg.files.length) formdata.append('bookimg', bookimg.files[0]);
            if (bookurl.files.length) formdata.append('bookurl', bookurl.files[0]);
            try {
                const response = await fetch(CREATE_BOOKS, {
                    method: 'POST', body: formdata,
                    headers: { Accept: 'application/json', Authorization: 'Bearer ' + localStorage.getItem('token') },
                });
                if (response.status !== 204) {
                    const data = await response.json().catch(() => ({}));
                    const errors = data.error || data.errors;
                    this.bookError = errors && typeof errors === 'object'
                        ? Object.values(errors).flat().join(' ')
                        : 'Не удалось сохранить книгу. Проверьте поля и права доступа.';
                    return;
                }
                this.title = '';
                this.author = '';
                this.description = '';
                this.genre_book_id = null;
                this.book_status_id = '';
                this.bookimg = '';
                this.bookurl = '';
                this.reting = 0;
                this.release = '';
                this.selectedMetadata = null;
                bookimg.value = '';
                bookurl.value = '';
                alert('Книга создана');
            } catch (error) {
                this.bookError = 'Не удалось соединиться с сервером.';
            } finally {
                this.bookSaving = false;
            }
        },
    },
};
</script>
<style lang="scss" scoped>
.form {
    border-radius: 10px;
    @media (max-width: 576px) { padding: 1.15rem !important; }

    h2 {
        color: white;
    }
}

 .metadata-panel {
    padding: 1.25rem;
    border: 1px solid rgba(255,255,255,.2);
    border-radius: .75rem;
    background: rgba(255,255,255,.045);
    color: #f2f5f3;
    h3 { font-size: 1.1rem; margin-bottom: .6rem; }
    a { color: #c6e4cc; overflow-wrap: anywhere; }
    .metadata-hint { font-size: .9rem; color: #d3ddd7; }
}
.metadata-search {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 13rem) auto;
    align-items: end;
    gap: .75rem;
    margin-bottom: .75rem;
    @media (max-width: 700px) { grid-template-columns: 1fr; }
}
.metadata-status { font-size: .88rem; color: #d3ddd7; }
.metadata-error { color: #ffcdcd; }
.metadata-result, .metadata-selected {
    display: flex;
    gap: .75rem;
    align-items: center;
    justify-content: space-between;
    border-top: 1px solid rgba(255,255,255,.18);
    padding: .8rem 0;
    @media (max-width: 576px) { flex-wrap: wrap; }
}
.metadata-result-text {
    display: flex; flex-direction: column; min-width: 0; gap: .2rem;
    overflow-wrap: anywhere;
    span, a { font-size: .85rem; }
}
th,
td {
    button {

        @media (max-width: 500px) {
            font-size: 0.7rem;
            padding: 3px 2px;
        }
    }

    @media (max-width: 500px) {
        font-size: 0.8rem;
        padding: 2px;
    }
}
</style>
