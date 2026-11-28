<template>
    <div
      v-if="blockedMessage"
      role="status"
      class="flex items-start justify-between gap-3 bg-amber-50 border border-amber-200 text-sm text-amber-800 px-3 py-2 rounded"
    >
      <span>{{ blockedMessage }}</span>
      <button
        type="button"
        aria-label="Закрити повідомлення"
        class="shrink-0 text-lg leading-5 hover:text-amber-950"
        @click="emit('cancelDelete')"
      >×</button>
    </div>
    <div
      v-else
      class="flex items-center justify-between bg-red-50 border border-red-300 text-sm text-red-700 px-3 py-2 rounded"
    >
      <span>Справді видалити "{{ label }}"?</span>
      <div class="space-x-1 flex">
        <SecondaryButton size="sm" variant="danger" @click="emit('confirmDelete')">Так</SecondaryButton>
        <SecondaryButton size="sm" @click="emit('cancelDelete')">Ні</SecondaryButton>
      </div>
    </div>
</template>

<script setup>
import SecondaryButton from '@/Components/Default/SecondaryButton.vue';

defineProps({
    label: String,
    blockedMessage: { type: String, default: '' },
})
const emit = defineEmits(['confirmDelete', 'cancelDelete'])
</script>
