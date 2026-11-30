<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { X } from 'lucide-vue-next'

const notification = ref(null)
const page = usePage()
let notificationTimeout
let removeSuccessListener

const dismiss = () => {
    clearTimeout(notificationTimeout)
    notification.value = null
}

const displayNotification = (message, type = 'success') => {
    if (!message) return

    notification.value = { message, type }
    clearTimeout(notificationTimeout)
    notificationTimeout = setTimeout(dismiss, 4000)
}

const show = (event) => {
    const { message, type = 'success' } = event.detail ?? {}
    displayNotification(message, type)
}

const showFlashSuccess = (event) => {
    const message = event.detail.page.props.flash?.success

    if (notification.value?.message === message) return

    displayNotification(message)
}

onMounted(() => {
    window.addEventListener('app:notification', show)

    removeSuccessListener = router.on('success', showFlashSuccess)
    displayNotification(page.props.flash?.success)
})

onBeforeUnmount(() => {
    window.removeEventListener('app:notification', show)
    removeSuccessListener?.()
    dismiss()
})
</script>

<template>
    <Teleport to="body">
        <div
            v-if="notification"
            class="fixed right-4 top-4 z-[200] flex w-[calc(100%-2rem)] max-w-sm items-start justify-between gap-4 rounded-xl border bg-white p-4 shadow-lg"
            :class="notification.type === 'error'
                ? 'border-red-200 text-red-800'
                : notification.type === 'info'
                    ? 'border-sky-200 text-sky-800'
                    : 'border-emerald-200 text-emerald-800'"
            :role="notification.type === 'error' ? 'alert' : 'status'"
            aria-live="polite"
        >
            <p class="text-sm font-medium">{{ notification.message }}</p>
            <button
                type="button"
                aria-label="Tutup notifikasi"
                @click="dismiss"
                class="shrink-0 rounded-md p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
            >
                <X :size="16" />
            </button>
        </div>
    </Teleport>
</template>
