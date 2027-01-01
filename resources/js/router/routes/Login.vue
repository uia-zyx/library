<template >
    <Placeholder v-if="loadingBool" />
    <main class="main-login-pm">
        <div class="logincentr">
            <div class="login">
                <h2 style="font-size: 36px">Вход</h2>
                <div class="alert alert-warning" role="alert" v-if="loadingFetch">
                    идет проверка данных, пожалуйста дождитесь ответа!
                </div>
                <p v-if="networkError" class="alert alert-danger" role="alert">Не удалось подключиться к серверу. Попробуйте ещё раз.</p>
                <div class="item">
                    <div class="alert alert-danger" v-if="error.email != null" role="alert">
                        {{ error.email[0] }}
                    </div>
                    <label for="login">Email</label>
                    <input type="email" name="login" autocomplete="email" aria-label="Электронная почта" v-model="login" id="login" />
                </div>
                <div class="itembtn">
                    <button class="btn book_button_grean loginbtn" @click="getToken()" :disabled="loadingFetch">
                        Войти
                    </button>
                    <div>
                        <router-link to="/registration" class="link-grean">Регистрация</router-link>
                        |
                        <router-link to="/" class="link-grean">Главная страница
                        </router-link>
                    </div>
                </div>
            </div>
        </div>
    </main>
</template>
<script>
import { LOGIN } from "../../api-routes";
import { imglouder } from "../../script/imglouder";
import Placeholder from "../../components/items/Placeholder.vue";
export default {
    components: {
        Placeholder,
    },
    data() {
        return {
            login: "",
            error: {},
            loadingBool: true,
            check: false,
            loadingFetch: false,
            networkError: false
        };
    },
    mounted() {
        this.loadingBool = !imglouder()
    },
    methods: {
        getToken() {
            if (this.check) {
                return 0;
            }
            this.check = true
            const form = new FormData();
            form.append("email", this.login);
            form.append("browser", navigator.userAgent.toLowerCase());
            this.networkError = false; this.loadingFetch = true
            fetch(LOGIN, {
                method: "POST",
                body: form,
            })
                .then((r) => {
                    if (r.status == 204) {
                        this.$router.push('/checkemail')
                    } else {
                        return r.json();
                    }

                })
                .then((r) => {
                    if (r?.error != null) {
                        this.error = r.error;
                    }
                }).catch(() => { this.networkError = true; }).finally(r => {
                    this.check = false
                    this.loadingFetch = false
                });
        },
    },
};
</script>
<style lang="scss">
.main-login-pm, .main-login-p { min-height: 65vh; display: grid; place-items: center; padding: 26px 14px; }
.logincentr { width: min(100%, 470px); height: auto; }
.login {
    width: 100%; border: 1px solid #dbe5d9; border-radius: 16px; padding: clamp(18px, 5vw, 36px);
    background: white; box-shadow: 0 8px 34px #203b3110;
    h2 { font: 1.65rem mb,sans-serif; margin-bottom: 22px; }
    .item { margin-bottom: 12px; }
    .item label { display: block; font-size: .85rem; color: #587365; }
    .item input { width: 100%; min-height: 44px; border: 1px solid #cfdacf; border-radius: 9px; background: #f9fbf8; padding: 9px 10px; margin: 6px 0; }
    .itembtn { gap: 13px; font-size: .84rem; }
    .loginbtn { min-height: 44px; }
}
</style>
