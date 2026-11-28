<script setup>
import { computed, onMounted, ref } from 'vue'
import { useCrudList } from '@/Helpers/Dictionaries/useCrudList'
import LoadingLineIndicator from '@/Components/Custom/LoadingLineIndicator.vue'
import BasicAddForm from '@/Components/Custom/BasicAddForm.vue'
import TagGroupNode from '@/Components/Tags/TagGroupNode.vue'

const props = defineProps({ type: String })
const emit = defineEmits(['selectTag'])

const tagsCrud = useCrudList('/api/tags')
const groupsCrud = useCrudList('/api/tag-groups')
const searchQuery = ref('')
const error = ref('')
const newGroupForm = { name: '', public: false }
const isLoading = computed(() => tagsCrud.isLoading.value || groupsCrud.isLoading.value)
const searching = computed(() => !!searchQuery.value.trim())

const filteredGroups = computed(() => {
  const query = searchQuery.value.trim().toLocaleLowerCase('uk')
  return groupsCrud.items.value.map(group => {
    const matchesGroup = group.name.toLocaleLowerCase('uk').includes(query)
    const allTags = tagsCrud.items.value.filter(tag => tag.tag_group_id === group.id)
    const tags = allTags.filter(tag => (
      !query || matchesGroup || tag.name.toLocaleLowerCase('uk').includes(query)
    ))
    return { ...group, tags, tagCount: allTags.length }
  }).filter(group => !query || group.name.toLocaleLowerCase('uk').includes(query) || group.tags.length)
})

async function mutate(action, payload, refreshTags = false) {
  error.value = ''
  try {
    await action(payload)
    if (refreshTags) await tagsCrud.load()
  } catch (err) {
    error.value = Object.values(err.response?.data?.errors || {}).flat().join(' ') || 'Не вдалося зберегти зміни.'
  }
}

onMounted(async () => {
  try {
    await Promise.all([groupsCrud.load(), tagsCrud.load()])
  } catch {
    error.value = 'Не вдалося завантажити теги.'
  }
})
</script>

<template>
  <div class="space-y-4 pb-3 relative">
    <div class="sticky top-0 z-10 bg-white">
      <LoadingLineIndicator :isLoading="isLoading" />
      <input
        v-model="searchQuery"
        type="text"
        placeholder="Пошук..."
        class="w-full px-3 py-2 border rounded"
      />
    </div>
    <p v-if="error" role="alert" class="text-sm text-red-600">{{ error }}</p>

    <BasicAddForm
      label="групу тегів"
      :defaultForm="newGroupForm"
      @create="mutate(groupsCrud.handleCreate, $event)"
    >
      <template #extra="{ form }">
        <label class="flex items-center gap-2 text-sm text-gray-600">
          <input v-model="form.public" type="checkbox" class="rounded border-gray-300" />
          Публічно видиме
        </label>
      </template>
    </BasicAddForm>

    <TagGroupNode
      v-for="group in filteredGroups"
      :key="group.id"
      :group="group"
      :groups="groupsCrud.items.value"
      :type="props.type"
      :expanded="group.id === groupsCrud.items.value[0]?.id"
      :searching="searching"
      :busy="isLoading"
      @update-group="mutate(groupsCrud.handleUpdate, $event, true)"
      @delete-group="mutate(groupsCrud.handleDelete, $event)"
      @create-tag="mutate(tagsCrud.handleCreate, $event)"
      @update-tag="mutate(tagsCrud.handleUpdate, $event)"
      @delete-tag="mutate(tagsCrud.handleDelete, $event)"
      @selectTag="emit('selectTag', $event)"
    />
    <p v-if="searching && !filteredGroups.length && !isLoading" class="text-sm text-gray-500 px-2">
      Нічого не знайдено.
    </p>
  </div>
</template>
