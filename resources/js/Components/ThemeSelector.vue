<script setup>
import { ref, onMounted, computed } from 'vue';
import themeManager from '@/themeManager.js';

const currentTheme = ref('light');
const currentColorScheme = ref('marca');

const colorSchemes = [
  { value: 'marca', label: 'Ameixa', icon: 'contrast' },
  { value: 'rosa', label: 'Rosa', icon: 'flower' },
  { value: 'azul', label: 'Azul', icon: 'water' },
];

const schemeIndex = computed(() => Math.max(0, colorSchemes.findIndex((s) => s.value === currentColorScheme.value)));

const changeColorScheme = (scheme) => {
  themeManager.setColorScheme(scheme);
  currentColorScheme.value = scheme;
};

const changeTheme = (theme) => {
  themeManager.setTheme(theme);
  currentTheme.value = theme;
};

onMounted(() => {
  // Sincronizar com o themeManager
  const themeState = themeManager.getCurrentTheme();
  currentTheme.value = themeState.theme;
  currentColorScheme.value = themeState.colorScheme;
  
  // Escutar mudanças do themeManager
  window.addEventListener('themeChanged', (e) => {
    currentTheme.value = e.detail.theme;
    currentColorScheme.value = e.detail.colorScheme;
  });
});
</script>

<template>
  <div class="theme-selector">
    <div class="space-y-4">
      <!-- Título -->
      <div class="text-center">
        <span class="text-sm font-medium" style="color: var(--text)">Personalização</span>
      </div>
      
      <!-- Slide Button Ameixa/Rosa/Azul -->
      <div class="space-y-2">
        <div class="text-xs font-medium uppercase tracking-wider" style="color: var(--text-secondary)">
          Estilo
        </div>
        <div class="slide-toggle-container">
          <div class="slide-toggle">
            <button
              v-for="scheme in colorSchemes"
              :key="scheme.value"
              type="button"
              :aria-pressed="currentColorScheme === scheme.value"
              @click="changeColorScheme(scheme.value)"
              :class="[
                'slide-option',
                currentColorScheme === scheme.value ? 'slide-active' : 'slide-inactive'
              ]"
            >
              <ion-icon :name="scheme.icon" class="w-5 h-5 slide-icon"></ion-icon>
              <span class="slide-text">{{ scheme.label }}</span>
            </button>
            
            <!-- Indicador deslizante -->
            <div
              class="slide-indicator slide-indicator-left slide-indicator-third"
              :style="{ transform: `translateX(${schemeIndex * 100}%)` }"
            ></div>
          </div>
        </div>
      </div>
      
      <!-- Slide Button Claro/Escuro -->
      <div class="space-y-2">
        <div class="text-xs font-medium uppercase tracking-wider" style="color: var(--text-secondary)">
          Modo
        </div>
        <div class="slide-toggle-container">
          <div class="slide-toggle">
            <button
              @click="changeTheme('light')"
              :class="[
                'slide-option',
                currentTheme === 'light' ? 'slide-active' : 'slide-inactive'
              ]"
            >
              <ion-icon name="sunny-outline" class="w-5 h-5 slide-icon"></ion-icon>
              <span class="slide-text">Claro</span>
            </button>
            
            <button
              @click="changeTheme('dark')"
              :class="[
                'slide-option',
                currentTheme === 'dark' ? 'slide-active' : 'slide-inactive'
              ]"
            >
              <ion-icon name="moon-outline" class="w-5 h-5 slide-icon"></ion-icon>
              <span class="slide-text">Escuro</span>
            </button>
            
            <!-- Indicador deslizante -->
            <div 
              class="slide-indicator"
              :class="currentTheme === 'dark' ? 'slide-indicator-right' : 'slide-indicator-left'"
            ></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.theme-selector {
  @apply w-full;
  display: block !important;
}

/* Container do slide toggle */
.slide-toggle-container {
  @apply relative;
}

.slide-toggle {
  @apply relative flex bg-gray-100 rounded-lg p-1;
  background: var(--surface);
  border: 1px solid var(--border);
}

/* Opções do slide */
.slide-option {
  @apply relative flex-1 flex flex-col items-center justify-center py-2 px-3 rounded-md transition-all duration-300 ease-in-out;
  @apply focus:outline-none focus:ring-2 focus:ring-offset-2;
  z-index: 2;
  background: transparent;
  border: none;
  cursor: pointer;
}

.slide-active {
  color: var(--surface);
  font-weight: 600;
}

.slide-inactive {
  color: var(--text-secondary);
  font-weight: 500;
}

.slide-inactive:hover {
  color: var(--text);
}

/* Ícones e texto */
.slide-icon {
  @apply text-sm mb-1;
}

.slide-text {
  @apply text-xs;
}

/* Indicador deslizante */
.slide-indicator {
  @apply absolute top-1 bottom-1 w-1/2 rounded-md transition-all duration-300 ease-in-out;
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
  z-index: 1;
}

.slide-indicator-left {
  left: 4px;
}

.slide-indicator-third {
  width: calc((100% - 8px) / 3);
}

.slide-indicator-right {
  left: calc(50% + 4px);
}

/* Efeitos de hover */
.slide-option:hover {
  transform: translateY(-1px);
}

.slide-option:active {
  transform: scale(0.98);
}

/* Responsividade */
@media (max-width: 640px) {
  .slide-toggle {
    @apply p-0.5;
  }

  .slide-indicator-third {
    left: 2px;
    width: calc((100% - 4px) / 3);
  }
  
  .slide-option {
    @apply py-1.5 px-2;
  }
  
  .slide-icon {
    @apply text-xs mb-0.5;
  }
  
  .slide-text {
    @apply text-xs;
  }
}
</style>