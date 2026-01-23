import { defineStore } from 'pinia'
import { ref } from 'vue'

export const useNotificationStore = defineStore('notification', () => {
    const show = ref(false)
    const message = ref('')
    const type = ref('success')
    const duration = ref(2000)

    const notify = (msg, t = 'success', dur = 2000) => {
        message.value = msg
        type.value = t
        duration.value = dur
        show.value = true
    }

    const close = () => {
        show.value = false
    }

    return {
        show,
        message,
        type,
        duration,
        notify,
        close
    }
})
