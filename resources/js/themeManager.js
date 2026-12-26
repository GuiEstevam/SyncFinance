// Sistema de Temas Dinâmico
const COLOR_SCHEMES = ['marca', 'rosa', 'azul'];
class ThemeManager {
    constructor() {
        this.currentTheme = this.getStoredTheme() || 'light';
        this.currentColorScheme = this.getStoredColorScheme();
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
        // Migrar valores antigos para nova nomenclatura
        const stored = localStorage.getItem('colorScheme');
        if (stored === 'feminine') {
            localStorage.setItem('colorScheme', 'rosa');
            return 'rosa';
        }
        if (stored === 'masculine') {
            localStorage.setItem('colorScheme', 'azul');
            return 'azul';
        }
        return COLOR_SCHEMES.includes(stored) ? stored : 'marca';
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

        // Ler a variável CSS --background do tema atual
        // Usa getComputedStyle para obter o valor real da variável CSS
        const bgColor = getComputedStyle(document.documentElement)
            .getPropertyValue('--background')
            .trim();
        
        // Se a variável CSS não estiver disponível, usar fallback
        metaThemeColor.content = bgColor || (this.currentTheme === 'dark' ? '#161013' : '#f8f2f0');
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
            // Tema alterado - evento já processado
        });
    }

    // Métodos públicos para componentes Vue
    toggleTheme() {
        this.setTheme(this.currentTheme === 'light' ? 'dark' : 'light');
    }

    toggleColorScheme() {
        const next = (COLOR_SCHEMES.indexOf(this.currentColorScheme) + 1) % COLOR_SCHEMES.length;
        this.setColorScheme(COLOR_SCHEMES[next]);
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
