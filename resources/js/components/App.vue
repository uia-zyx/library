<template><router-view></router-view></template>
<script>
export default {
    data() {
        let saved = [];
        try {
            const value = JSON.parse(localStorage.getItem('cartid'));
            if (Array.isArray(value)) saved = value;
        } catch (_) { /* Invalid old preferences should not block startup. */ }
        return { cartArrId: saved };
    },
    mounted() { this.$store.dispatch('GET_API_AWARDS'); }
};
</script>
