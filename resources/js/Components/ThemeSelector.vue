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
    <div class="flex items-center space-x-2">
      <span class="text-sm font-medium text-gray-700">Tema:</span>
      <div class="flex space-x-2">
        <button
          v-for="theme in themes"
          :key="theme.id"
          @click="changeTheme(theme.id)"
          :class="[
            'flex items-center space-x-2 px-3 py-2 rounded-lg border-2 transition-all duration-300',
            currentTheme === theme.id 
              ? 'border-primary-500 bg-primary-50 text-primary-700' 
              : 'border-gray-200 bg-white text-gray-600 hover:border-gray-300'
          ]"
        >
          <span class="text-lg">{{ theme.icon }}</span>
          <div class="flex flex-col items-start">
            <span class="text-sm font-medium">{{ theme.name }}</span>
            <span class="text-xs opacity-75">{{ theme.description }}</span>
          </div>
          <div class="flex space-x-1">
            <div 
              v-for="color in theme.colors" 
              :key="color"
              class="w-3 h-3 rounded-full"
              :style="{ backgroundColor: color }"
            ></div>
          </div>
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.theme-selector {
  @apply p-4 bg-white rounded-lg shadow-sm border border-gray-200;
}
</style>
