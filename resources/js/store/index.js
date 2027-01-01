import { createStore } from 'vuex';
import { GET_PROFILE, GET_AWARDS, GET_TOKENS, authCheck } from '../api-routes';

const headers = () => ({ Accept: 'application/json', Authorization: 'Bearer ' + localStorage.getItem('token') });
const errorMessage = error => error.status === 401 ? 'Сеанс истёк. Войдите снова.' : 'Сервер недоступен. Попробуйте ещё раз.';
async function get(url) {
    const response = await fetch(url, { headers: headers() });
    if (!response.ok) throw Object.assign(new Error('Request failed'), { status: response.status });
    return (await response.json()).data;
}
const store = createStore({
    state() { return { myId: null, profile: {}, loadingBool: true, profileError: '', topAwards: [], awardsLoading: false, awardsError: '', tokens: [], tokensLoading: false, tokensError: '', auth: false }; },
    getters: {
        getpauth: state => state.auth,
        getprofile: state => state.profile,
        gettokens: state => state.tokens,
        getTokensLoading: state => state.tokensLoading,
        getTokensError: state => state.tokensError,
        getawards: state => state.topAwards.slice().sort((a,b) => b.sunPoints - a.sunPoints).slice(0,100),
        getAwardsLoading: state => state.awardsLoading,
        getAwardsError: state => state.awardsError,
        getloading: state => state.loadingBool,
        getProfileError: state => state.profileError
    },
    mutations: {
        setMyId(state, id) { state.myId = id; },
        setAuth(state, auth) { state.auth = auth; },
        setTokens(state, tokens) { state.tokens = tokens; },
        tokensLoading(state, value) { state.tokensLoading = value; },
        tokensError(state, value) { state.tokensError = value; },
        setAwards(state, awards) { state.topAwards = awards; },
        awardsLoading(state, value) { state.awardsLoading = value; },
        awardsError(state, value) { state.awardsError = value; },
        loadingBool(state, value) { state.loadingBool = value; },
        profileError(state, value) { state.profileError = value; },
        setProfiled(state, profile) { state.profile = profile; }
    },
    actions: {
        async AUTH_CHECK({ commit }) { try { commit('setAuth', (await authCheck()).status === 200); } catch (_) { commit('setAuth', false); } },
        async GET_TOKENS({ commit }) {
            commit('tokensLoading', true); commit('tokensError', '');
            const token = localStorage.getItem('token');
            try { const data = await get(GET_TOKENS); if (token !== localStorage.getItem('token')) return false; commit('setTokens', Array.isArray(data) ? data : []); return true; }
            catch (error) { commit('tokensError', errorMessage(error)); return false; }
            finally { commit('tokensLoading', false); }
        },
        async GET_API_PROFILE({ commit }) {
            commit('loadingBool', true); commit('profileError', '');
            const token = localStorage.getItem('token');
            try { const data = await get(GET_PROFILE); if (token !== localStorage.getItem('token')) return false; if (!data || !data.id) throw new Error('Missing profile'); commit('setProfiled', data); return true; }
            catch (error) { commit('profileError', errorMessage(error)); if (error.status === 401) commit('setProfiled', {}); return false; }
            finally { commit('loadingBool', false); }
        },
        async GET_API_AWARDS({ commit, state }) {
            if (state.awardsLoading) return false;
            commit('awardsLoading', true); commit('awardsError', '');
            try { const data = await get(GET_AWARDS); commit('setAwards', Array.isArray(data) ? data.filter(item => item.awardUsers) : []); return true; }
            catch (error) { commit('awardsError', errorMessage(error)); return false; }
            finally { commit('awardsLoading', false); }
        }
    }
});
export default store;
