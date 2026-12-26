/**
 * Sistema de Toast Global - GJ Finance Hub
 * 
 * Sistema unificado de notificações toast para toda a aplicação.
 * NUNCA criar novos sistemas de toast - usar apenas este.
 */

class ToastManager {
    constructor() {
        this.container = null;
        this.toasts = [];
        this.maxToasts = 5;
        this.dialogs = [];
        this.init();
    }

    init() {
        // Criar container se não existir
        if (!document.getElementById('toast-container')) {
            const container = document.createElement('div');
            container.id = 'toast-container';
            container.className = 'global-toast-container';
            document.body.appendChild(container);
        }
        this.container = document.getElementById('toast-container');
    }

    /**
     * Um <dialog> modal cobre e desativa o resto da página, qualquer que seja o z-index.
     * O container acompanha o modal aberto por último e volta ao body quando não há nenhum.
     */
    enterDialog(dialog) {
        this.leaveDialog(dialog);
        this.dialogs.push(dialog);
        this.moveContainer();
    }

    leaveDialog(dialog) {
        this.dialogs = this.dialogs.filter((item) => item !== dialog);
        this.moveContainer();
    }

    moveContainer() {
        const host = this.dialogs[this.dialogs.length - 1] || document.body;
        if (this.container && this.container.parentNode !== host) {
            host.appendChild(this.container);
        }
    }

    /**
     * Mostra um toast
     * @param {string} message - Mensagem a ser exibida
     * @param {string} type - Tipo: 'success', 'error', 'warning', 'info'
     * @param {number} duration - Duração em milissegundos (padrão: 5000)
     */
    show(message, type = 'info', duration = 5000) {
        if (!this.container) {
            this.init();
        }

        // Limitar número de toasts
        if (this.toasts.length >= this.maxToasts) {
            this.remove(this.toasts[0].id);
        }

        const toastId = `toast-${Date.now()}-${Math.random().toString(36).substr(2, 9)}`;
        const toast = this.createToast(toastId, message, type);
        
        this.container.appendChild(toast);
        this.toasts.push({ id: toastId, element: toast });

        // Animar entrada
        requestAnimationFrame(() => {
            toast.classList.add('toast-enter');
        });

        // Remover automaticamente após duração
        if (duration > 0) {
            setTimeout(() => {
                this.remove(toastId);
            }, duration);
        }

        return toastId;
    }

    /**
     * Cria elemento HTML do toast
     */
    createToast(id, message, type) {
        const toast = document.createElement('div');
        toast.id = id;
        toast.className = `toast toast-${type}`;
        // Só o erro interrompe o leitor de tela; os demais esperam a vez.
        toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
        toast.setAttribute('aria-live', type === 'error' ? 'assertive' : 'polite');
        toast.setAttribute('aria-atomic', 'true');

        // Ícones SVG do Ionicons por tipo
        const iconSVGs = {
            success: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" class="w-5 h-5"><path fill="currentColor" d="M256 48C141.31 48 48 141.31 48 256s93.31 208 208 208 208-93.31 208-208S370.69 48 256 48zm-38 312.38l-80.6-89.57 23.79-21.41 56.81 63.05L350.39 153.22 374.22 177z"/></svg>',
            error: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" class="w-5 h-5"><path fill="currentColor" d="M256 48C141.31 48 48 141.31 48 256s93.31 208 208 208 208-93.31 208-208S370.69 48 256 48zm75.31 260.69a16 16 0 11-22.62 22.62L256 278.63l-52.69 52.68a16 16 0 01-22.62-22.62L233.37 256l-52.68-52.69a16 16 0 0122.62-22.62L256 233.37l52.69-52.68a16 16 0 0122.62 22.62L278.63 256z"/></svg>',
            warning: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" class="w-5 h-5"><path fill="currentColor" d="M449.07 399.08L278.64 82.58c-12.08-22.44-44.26-22.44-56.35 0L51.87 399.08A32 32 0 0080 446.25h340.89a32 32 0 0028.18-47.17zm-198.6-1.83a20 20 0 1120-20 20 20 0 01-20 20zm21.72-201.15l-5.74 122a16 16 0 01-32 0l-5.74-121.95a21.73 21.73 0 0121.5-22.69h.21a21.74 21.74 0 0121.73 22.7z"/></svg>',
            info: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" class="w-5 h-5"><path fill="currentColor" d="M256 48C141.31 48 48 141.31 48 256s93.31 208 208 208 208-93.31 208-208S370.69 48 256 48zm20 296h-40v-40h40zm0-96h-40v-88h40z"/></svg>',
        };

        const toastContent = document.createElement('div');
        toastContent.className = 'toast-content';
        
        const toastIcon = document.createElement('span');
        toastIcon.className = 'toast-icon';
        toastIcon.setAttribute('aria-hidden', 'true');
        toastIcon.innerHTML = iconSVGs[type] || iconSVGs.info;
        
        const toastMessage = document.createElement('span');
        toastMessage.className = 'toast-message';
        toastMessage.textContent = message;
        
        const toastClose = document.createElement('button');
        toastClose.className = 'toast-close';
        toastClose.setAttribute('aria-label', 'Fechar notificação');
        toastClose.addEventListener('click', () => this.remove(id));
        toastClose.innerHTML = `
            <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        `;
        
        toastContent.appendChild(toastIcon);
        toastContent.appendChild(toastMessage);
        toastContent.appendChild(toastClose);
        toast.appendChild(toastContent);

        return toast;
    }

    /**
     * Remove um toast
     */
    remove(toastId) {
        const toastIndex = this.toasts.findIndex(t => t.id === toastId);
        if (toastIndex === -1) return;

        const toast = this.toasts[toastIndex].element;
        
        // Animar saída
        toast.classList.add('toast-exit');
        
        setTimeout(() => {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
            this.toasts.splice(toastIndex, 1);
        }, 300);
    }

    /**
     * Remove todos os toasts
     */
    removeAll() {
        this.toasts.forEach(toast => {
            if (toast.element.parentNode) {
                toast.element.parentNode.removeChild(toast.element);
            }
        });
        this.toasts = [];
    }

}

// Instanciar o gerenciador de toasts
const toastManager = new ToastManager();

// Expor globalmente
window.toastManager = toastManager;

/**
 * Função global para mostrar toast
 * @param {string} message - Mensagem
 * @param {string} type - Tipo: 'success', 'error', 'warning', 'info'
 * @param {number} duration - Duração em ms (padrão: 5000)
 */
window.showToast = (message, type = 'info', duration = 5000) => {
    return toastManager.show(message, type, duration);
};

export default toastManager;
