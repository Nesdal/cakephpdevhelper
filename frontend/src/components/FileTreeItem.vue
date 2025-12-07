<script setup>
defineProps({
  item: Object,
  depth: Number,
  expandedDirs: Set,
  childrenCache: Object,
  loadingDirs: Set,
  getFileIcon: Function,
  getFileClass: Function,
  toggleDirectory: Function,
  selectFile: Function,
  isSelected: Function,
})
</script>

<template>
  <div>
    <div 
      :class="[
        'file-item',
        isSelected(item) && 'file-item-active'
      ]"
      :style="{ paddingLeft: (depth * 12 + 8) + 'px' }"
      @click="selectFile(item)"
    >
      <span v-if="loadingDirs.has(item.path)" class="loading-spinner w-4 h-4"></span>
      <span v-else :class="getFileClass(item)">{{ getFileIcon(item) }}</span>
      <span class="truncate" :class="item.type === 'directory' ? 'font-medium' : ''">
        {{ item.name }}
      </span>
    </div>
    
    <template v-if="item.type === 'directory' && expandedDirs.has(item.path) && childrenCache[item.path]">
      <FileTreeItem
        v-for="child in childrenCache[item.path]"
        :key="child.path"
        :item="child"
        :depth="depth + 1"
        :expanded-dirs="expandedDirs"
        :children-cache="childrenCache"
        :loading-dirs="loadingDirs"
        :get-file-icon="getFileIcon"
        :get-file-class="getFileClass"
        :toggle-directory="toggleDirectory"
        :select-file="selectFile"
        :is-selected="isSelected"
      />
    </template>
  </div>
</template>

