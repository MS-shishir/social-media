import { createApp } from 'vue'
import { createPinia } from 'pinia'
import router from './router'
import './style.css'
import App from './App.vue'
import Echo from 'laravel-echo'
import Pusher from 'pusher-js'

window.Pusher = Pusher

const enableRealtime = true // Force enabled for migration
const broadcaster = 'pusher'

if (enableRealtime) {
    try {
        const echoConfig = {
            broadcaster: 'pusher',
            key: import.meta.env.VITE_PUSHER_APP_KEY,
            cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER,
            forceTLS: true,
            enabledTransports: ['ws', 'wss'],
            authEndpoint: `${import.meta.env.VITE_API_BASE_URL}/broadcasting/auth`,
            auth: {
                headers: {
                    get Authorization() {
                        const token = localStorage.getItem('auth_token');
                        return token ? `Bearer ${token}` : '';
                    },
                    Accept: 'application/json',
                }
            }
        }
        
        window.Echo = new Echo(echoConfig)
    } catch (e) {
        console.error('Echo init failed:', e)
        window.Echo = null
    }
} else {
    window.Echo = null
}

const app = createApp(App)

app.use(createPinia())
app.use(router)

app.mount('#app')
