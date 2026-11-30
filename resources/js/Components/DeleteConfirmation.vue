<script setup>
import { Trash2 } from 'lucide-vue-next'

defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    title: {
        type: String,
        default: 'Hapus data?',
    },
    message: {
        type: String,
        required: true,
    },
    processing: {
        type: Boolean,
        default: false,
    },
})

const emit = defineEmits(['confirm', 'cancel'])
</script>

<template>
    <Teleport to="body">
        <div
            v-if="show"
            class="fixed inset-0 z-[120] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-[2px]"
            @click.self="emit('cancel')"
            @keydown.esc.stop.prevent="emit('cancel')"
        >
            <div
                role="alertdialog"
                aria-modal="true"
                aria-labelledby="delete-confirmation-title"
                class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"
            >
                <div class="flex items-start gap-3">
                    <div class="rounded-xl bg-red-50 p-2.5 text-red-600">
                        <Trash2 :size="20" />
                    </div>
                    <div>
                        <h2
                            id="delete-confirmation-title"
                            class="text-lg font-semibold text-slate-900"
                        >
                            {{ title }}
                        </h2>
                        <p class="mt-2 text-sm leading-6 text-slate-600">
                            {{ message }}
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <button
                        type="button"
                        :disabled="processing"
                        @click="emit('cancel')"
                        class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="processing"
                        @click="emit('confirm')"
                        class="inline-flex items-center gap-2 rounded-xl bg-red-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <Trash2 :size="16" />
                        {{ processing ? 'Menghapus...' : 'Hapus' }}
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
