<script setup>
import { ref, onMounted } from 'vue';

const currentTheme = ref('feminine');

const themes = [
  {
    id: 'feminine',
    name: 'Feminino',
    description: 'Tons rosa e roxo',
    colors: ['#ec4899', '#a855f7', '#ef4444'],
    icon: '🌸'
  },
  {
    id: 'masculine', 
    name: 'Masculino',
    description: 'Tons azul e cinza',
    colors: ['#3b82f6', '#0ea5e9', '#64748b'],
    icon: '💙'
  }
];

const changeTheme = (themeId) => {
  currentTheme.value = themeId;
  document.documentElement.setAttribute('data-theme', themeId);
  localStorage.setItem('selected-theme', themeId);
};

onMounted(() => {
  const savedTheme = localStorage.getItem('selected-theme') || 'feminine';
  changeTheme(savedTheme);
});
</script>

<template>
  <div class="theme-selector">
    <div class="flex items-center space-x-1">
      <span class="text-sm text-gray-500">🎨</span>
      <div class="flex space-x-1">
        <button
          v-for="theme in themes"
          :key="theme.id"
          @click="changeTheme(theme.id)"
          :class="[
            'w-8 h-8 rounded-lg border-2 transition-all duration-300 flex items-center justify-center',
            currentTheme === theme.id 
              ? 'border-primary-500 bg-primary-50 shadow-sm' 
              : 'border-gray-200 bg-white hover:border-gray-300'
          ]"
          :title="`${theme.name} - ${theme.description}`"
        >
          <span class="text-sm">{{ theme.icon }}</span>
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.theme-selector {
  @apply flex items-center;
}
</style>
