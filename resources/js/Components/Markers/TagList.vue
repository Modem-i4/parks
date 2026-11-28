<script setup>
import { computed } from 'vue'
import { groupTags } from '@/Helpers/groupTags'
import { useAuthStore } from '@/Stores/useAuthStore'

const props = defineProps({
  modelValue: Array,
  edit:  {
    type: Boolean,
    default: false
  },
  loading: {
    type: Boolean,
    default: false
  }
})

const emit = defineEmits(['update:modelValue'])
const authStore = useAuthStore()

const tags = computed({
  get: () => props.modelValue || [],
  set: (val) => emit('update:modelValue', val)
})

const groups = computed(() => groupTags(tags.value).filter(group => group.public || authStore.can.view))

function removeTag(tagId) {
  tags.value = tags.value.filter(tag => tag.id !== tagId)
}
</script>

<template>
  <div v-if="loading" class="text-gray-600 bg-white rounded px-4 py-6" aria-busy="true">
    <div class="h-7 bg-gray-100 rounded animate-pulse" />
  </div>
  <section v-for="group in groups" :key="group.id" class="text-gray-600 bg-white rounded px-4 py-6">
    <h3 class="text-lg font-semibold pb-2">{{ group.name }}</h3>
    <div class="flex flex-wrap gap-2 min-h-7">
      <span
        v-for="tag in group.tags"
        :key="tag.id"
        class="relative text-sm px-2 py-1 rounded-full font-medium cursor-default"
        :class="[tag.custom ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-700',
                {
                  'border border-green-400': tag.type === 'tree',
                  'border border-yellow-400': tag.type === 'bush',
                  'border border-red-400': tag.type === 'hedge',
                  'border border-pink-400': tag.type === 'flower',
                  'border border-indigo-400': tag.type === 'infrastructure',
                  'border border-gray-300': tag.type === 'all',
                }
              ]"
      >
        {{ tag.name }}
        <button
          v-if="edit"
          :aria-label="`Прибрати тег ${tag.name}`"
          @click.prevent="removeTag(tag.id)"
          class="ml-1 text-xl text-gray-500 hover:text-red-600"
        >
          ×
        </button>
      </span>
    </div>
  </section>
</template>
