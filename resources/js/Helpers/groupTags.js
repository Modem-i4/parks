export function groupTags(tags = []) {
  const groups = new Map()
  for (const tag of tags) {
    if (!tag.group) continue
    if (!groups.has(tag.group.id)) {
      groups.set(tag.group.id, { ...tag.group, tags: [] })
    }
    groups.get(tag.group.id).tags.push(tag)
  }
  return [...groups.values()].sort((a, b) => a.id - b.id)
}
