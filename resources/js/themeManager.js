// Sistema de Temas Dinâmico
class ThemeManager {
    constructor() {
        this.currentTheme = this.getStoredTheme() || 'light';
        this.currentColorScheme = this.getStoredColorScheme() || 'feminine';
        this.init();
    }

    init() {
        this.applyTheme();
        this.bindEvents();
    }

    getStoredTheme() {
        return localStorage.getItem('theme') || 'light';
    }

    getStoredColorScheme() {
        return localStorage.getItem('colorScheme') || 'feminine';
    }

    setTheme(theme) {
        this.currentTheme = theme;
        localStorage.setItem('theme', theme);
        this.applyTheme();
    }

    setColorScheme(colorScheme) {
        this.currentColorScheme = colorScheme;
        localStorage.setItem('colorScheme', colorScheme);
        this.applyTheme();
    }

    applyTheme() {
        const html = document.documentElement;
        
        // Remover classes anteriores
        html.removeAttribute('data-theme');
        html.removeAttribute('data-color-scheme');
        
        // Aplicar novo tema
        html.setAttribute('data-theme', this.currentTheme);
        html.setAttribute('data-color-scheme', this.currentColorScheme);
        
        // Atualizar meta theme-color para mobile
        this.updateMetaThemeColor();
        
        // Disparar evento customizado
        window.dispatchEvent(new CustomEvent('themeChanged', {
            detail: {
                theme: this.currentTheme,
                colorScheme: this.currentColorScheme
            }
        }));
    }

    updateMetaThemeColor() {
        let metaThemeColor = document.querySelector('meta[name="theme-color"]');
        if (!metaThemeColor) {
            metaThemeColor = document.createElement('meta');
            metaThemeColor.name = 'theme-color';
            document.head.appendChild(metaThemeColor);
        }

        // Definir cor baseada no tema atual
        if (this.currentColorScheme === 'feminine') {
            metaThemeColor.content = this.currentTheme === 'dark' ? '#1f1f23' : '#fdf2f8';
        } else {
            metaThemeColor.content = this.currentTheme === 'dark' ? '#0f172a' : '#eff6ff';
        }
    }

    bindEvents() {
        // Escutar mudanças de tema do sistema
        if (window.matchMedia) {
            const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
            mediaQuery.addEventListener('change', (e) => {
                // Só aplicar se não houver preferência salva
                if (!localStorage.getItem('theme')) {
                    this.setTheme(e.matches ? 'dark' : 'light');
                }
            });
        }

        // Escutar eventos de mudança de tema
        window.addEventListener('themeChanged', (e) => {
            console.log('Tema alterado:', e.detail);
        });
    }

    // Métodos públicos para componentes Vue
    toggleTheme() {
        this.setTheme(this.currentTheme === 'light' ? 'dark' : 'light');
    }

    toggleColorScheme() {
        this.setColorScheme(this.currentColorScheme === 'feminine' ? 'masculine' : 'feminine');
    }

    getCurrentTheme() {
        return {
            theme: this.currentTheme,
            colorScheme: this.currentColorScheme
        };
    }
}

// Instanciar o gerenciador de temas
window.themeManager = new ThemeManager();

// Exportar para uso em componentes Vue
export default window.themeManager;
