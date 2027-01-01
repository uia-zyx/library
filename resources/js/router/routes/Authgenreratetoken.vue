<template >
</template>
<script>
import {TOKEN_UPDATE} from '../../api-routes'
export default {
    mounted() {
        localStorage.setItem('token', this.$route.params.id)
        const form = new FormData();
        form.append("api_token", this.$route.params.id);
        form.append("browser", navigator.userAgent.toLowerCase());
        fetch(TOKEN_UPDATE, { method: 'POST', body: form, headers: { Authorization: 'Bearer ' + this.$route.params.id } })
            .then(r => {
                if (!r.ok) throw new Error('Token rejected');
                this.$router.replace('/profile');
            })
            .catch(() => {
                localStorage.removeItem('token');
                this.$router.replace('/login');
            });
    }
}
</script>
