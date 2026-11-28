<script setup>
import { computed, ref, watch } from 'vue'
import ArrowIcon from '@/Components/Custom/Icons/ArrowIcon.vue'
import BasicAddForm from '@/Components/Custom/BasicAddForm.vue'
import DeleteForm from '@/Components/Custom/DeleteForm.vue'
import FloatingInput from '@/Components/Custom/FloatingInput.vue'
import Tooltip from '@/Components/Custom/Tooltip.vue'
import SecondaryButton from '@/Components/Default/SecondaryButton.vue'
import { isMobile } from '@/Helpers/isMobileHelper'
import TagNode from './TagNode.vue'

const props = defineProps({
  group: { type: Object, required: true },
  groups: { type: Array, default: () => [] },
  type: String,
  expanded: Boolean,
  searching: Boolean,
  busy: Boolean,
})
const emit = defineEmits(['update-group', 'delete-group', 'create-tag', 'update-tag', 'delete-tag', 'selectTag'])
const expanded = ref(props.expanded)
watch(() => props.expanded, value => { expanded.value = value })
const isExpanded = computed(() => expanded.value || props.searching)
const isEditing = ref(false)
const confirmingDelete = ref(false)
const showErrors = ref(false)
const form = ref({ name: props.group.name, public: props.group.public })
const deleteBlockedMessage = computed(() => {
  if (props.group.tagCount > 0) return 'Щоб видалити категорію, спершу видаліть усі елементи.'
  if (props.groups.length < 2) return 'Потрібно залишити хоча б одну групу тегів.'
  return ''
})

const typeOptions = {
  all: 'спільний',
  tree: 'для дерев',
  bush: 'для кущів',
  hedge: 'для живоплотів',
  flower: 'для квіток',
  infrastructure: 'інфраструктурний',
}
const addDefaultForm = computed(() => ({ name: '', type: props.type || 'all', tag_group_id: props.group.id }))
const tagsByType = computed(() => Object.keys(typeOptions).map(type => ({
  type,
  tags: props.group.tags.filter(tag => tag.type === type).sort((a, b) => a.name.localeCompare(b.name, 'uk', { sensitivity: 'base' })),
})).filter(node => node.tags.length))

const nameError = computed(() => {
  if (!showErrors.value) return ''
  if (!form.value.name.trim()) return 'Поле обовʼязкове'
  if (form.value.name.trim().length < 3) return 'Щонайменше 3 літери'
  return ''
})

function startEdit() {
  form.value = { name: props.group.name, public: props.group.public }
  showErrors.value = false
  confirmingDelete.value = false
  isEditing.value = true
}

function saveEdit() {
  showErrors.value = true
  if (nameError.value || props.busy) return
  emit('update-group', { id: props.group.id, data: { ...form.value, name: form.value.name.trim() } })
  isEditing.value = false
  showErrors.value = false
}

function confirmDelete() {
  if (props.busy || deleteBlockedMessage.value) return
  emit('delete-group', { id: props.group.id })
  confirmingDelete.value = false
}
</script>

<template>
  <section class="space-y-1" :aria-label="group.name">
    <DeleteForm v-if="confirmingDelete" :label="group.name"
      :blockedMessage="deleteBlockedMessage"
      @confirmDelete="confirmDelete" @cancelDelete="confirmingDelete = false" />

    <div class="flex items-center gap-2 px-2 rounded"
      :class="isExpanded ? 'bg-gray-100' : 'bg-white border hover:bg-gray-200'">
      <div v-if="isEditing" class="min-w-0 flex-1 space-y-1 pb-2 relative">
        <FloatingInput v-model="form.name" label="Назва групи" :inputClasses="nameError ? 'border-red-500' : ''" />
        <Tooltip v-if="nameError">{{ nameError }}</Tooltip>
        <label class="flex items-center gap-2 px-1 text-sm text-gray-600">
          <input v-model="form.public" type="checkbox" class="rounded border-gray-300" />
          Публічно видиме
        </label>
      </div>
      <button v-else type="button" :aria-expanded="isExpanded" :aria-label="group.name"
        class="flex min-w-0 flex-1 items-center gap-2 py-3 text-left"
        @click="expanded = !expanded">
        <ArrowIcon :class="{ 'rotate-90': isExpanded }" class="transition-transform duration-200 w-4 h-4 shrink-0 text-gray-500" />
        <span class="min-w-0 flex-1">
          <span class="block font-semibold text-sm text-gray-800 break-words">{{ group.name }}</span>
          <span class="block text-xs text-gray-500">{{ group.public ? 'Публічно видиме' : 'Для працівників' }}</span>
        </span>
        <span class="text-xs text-gray-600">{{ group.tags.length }}</span>
      </button>

      <div class="flex shrink-0 gap-1">
        <template v-if="isEditing">
          <SecondaryButton class="bg-inherit" :size="isMobile ? 'sm' : 'md'" :disabled="busy"
            aria-label="Зберегти групу" @click="saveEdit">✔️</SecondaryButton>
          <SecondaryButton size="sm" class="bg-inherit" :disabled="busy"
            aria-label="Скасувати редагування групи" @click="isEditing = false">❌</SecondaryButton>
        </template>
        <template v-else>
          <SecondaryButton class="bg-inherit" :size="isMobile ? 'sm' : 'md'" :disabled="busy"
            :aria-label="`Редагувати групу ${group.name}`" @click="startEdit">✏️</SecondaryButton>
          <SecondaryButton size="sm" variant="danger" class="bg-inherit" :disabled="busy"
            :aria-label="`Видалити групу ${group.name}`" @click="confirmingDelete = !confirmingDelete">🗑️</SecondaryButton>
        </template>
      </div>
    </div>

    <Transition name="accordion">
      <div v-if="isExpanded" class="ml-4 pl-2 border-l border-gray-300 space-y-1">
        <BasicAddForm label="тег" :fields="['name', 'type']" :typeOptions="typeOptions"
          :defaultForm="addDefaultForm" @create="emit('create-tag', $event)" />
        <TagNode
          v-for="node in tagsByType"
          :key="node.type"
          :type="node.type"
          :tags="node.tags"
          :groups="groups"
          :expanded="tagsByType.length === 1 || searching || node.type === 'all' || node.type === props.type"
          @update="emit('update-tag', $event)"
          @delete="emit('delete-tag', $event)"
          @selectTag="emit('selectTag', $event)"
        />
      </div>
    </Transition>
  </section>
</template>

<style scoped>
@import '@/../css/assets/accordion.css';
</style>
