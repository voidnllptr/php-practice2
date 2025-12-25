import { createApp } from 'vue'
import { createPinia } from 'pinia'
import router from './router'
import App from './App.vue'
import { useAuthStore } from './stores/auth'

const app = createApp(App)

app.use(createPinia())
app.use(router)

const authStore = useAuthStore()
if (authStore.token) {
  authStore.fetchUser().catch(() => {
    authStore.logout()
  })
}

app.mount('#app')