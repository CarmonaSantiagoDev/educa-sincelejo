// Chatbot Mejorado con IA Avanzada - EduBot
class EduBot {
    constructor() {
        this.isOpen = false;
        this.isMinimized = false;
        this.messages = [];
        this.conversationHistory = [];
        this.init();
    }

    init() {
        this.createToggleButton();
        this.setupEventListeners();
        this.loadConversationHistory();
        setTimeout(() => this.showWelcomeMessage(), 1000);
    }

    createToggleButton() {
        const toggleBtn = document.createElement('button');
        toggleBtn.className = 'chatbot-toggle';
        toggleBtn.id = 'chatbot-toggle';
        toggleBtn.innerHTML = '<i class="fas fa-comments"></i>';
        toggleBtn.title = 'Abrir chat de ayuda';
        document.body.appendChild(toggleBtn);
    }

    setupEventListeners() {
        // Toggle button
        const toggle = document.getElementById('chatbot-toggle');
        if (toggle) {
            toggle.addEventListener('click', () => this.toggle());
        }

        // Minimize button
        const minimize = document.getElementById('chatbot-minimize');
        if (minimize) {
            minimize.addEventListener('click', () => this.minimize());
        }

        // Send button and input
        const sendBtn = document.getElementById('chatbot-send');
        const input = document.getElementById('chatbot-input');

        if (sendBtn && input) {
            // Enable/disable send button based on input
            input.addEventListener('input', () => {
                sendBtn.disabled = !input.value.trim();
            });

            sendBtn.addEventListener('click', () => this.sendMessage());
            input.addEventListener('keypress', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    if (input.value.trim()) {
                        this.sendMessage();
                    }
                }
            });
        }

        // Suggestion buttons
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('suggestion-btn')) {
                const suggestion = e.target.dataset.suggestion;
                this.sendSuggestion(suggestion);
            }
        });

        // Close on outside click
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.chatbot-container') && !e.target.closest('.chatbot-toggle')) {
                this.close();
            }
        });
    }

    toggle() {
        const container = document.querySelector('.chatbot-container');
        const toggle = document.getElementById('chatbot-toggle');

        if (!this.isOpen) {
            this.open();
        } else {
            this.close();
        }
    }

    open() {
        const container = document.querySelector('.chatbot-container');
        const toggle = document.getElementById('chatbot-toggle');

        if (container && toggle) {
            container.classList.add('open');
            toggle.classList.add('hidden');
            this.isOpen = true;
            this.isMinimized = false;
            this.focusInput();
            this.markAsRead();
        }
    }

    close() {
        const container = document.querySelector('.chatbot-container');
        const toggle = document.getElementById('chatbot-toggle');

        if (container && toggle) {
            container.classList.remove('open');
            toggle.classList.remove('hidden');
            this.isOpen = false;
        }
    }

    minimize() {
        const container = document.querySelector('.chatbot-container');
        if (container) {
            container.style.height = '60px';
            this.isMinimized = true;
        }
    }

    showWelcomeMessage() {
        if (this.messages.length === 0) {
            this.addMessage({
                text: '¡Hola! 👋 Soy EduBot, tu asistente virtual especializado en matrículas escolares en Sincelejo.',
                type: 'bot',
                avatar: 'fas fa-robot',
                isWelcome: true
            });
        }
    }

    async sendMessage() {
        const input = document.getElementById('chatbot-input');
        if (!input) return;

        const message = input.value.trim();
        if (!message) return;

        // Add user message
        this.addMessage({
            text: message,
            type: 'user',
            avatar: 'fas fa-user'
        });

        input.value = '';
        this.disableInput();

        // Show typing indicator
        this.showTyping();

        try {
            // Send to API
            const response = await this.callAPI(message);
            this.hideTyping();

            // Add bot response
            this.addMessage({
                text: response,
                type: 'bot',
                avatar: 'fas fa-robot'
            });

        } catch (error) {
            this.hideTyping();
            this.addMessage({
                text: 'Lo siento, hubo un error al procesar tu mensaje. Por favor, intenta de nuevo.',
                type: 'bot',
                avatar: 'fas fa-robot'
            });
            console.error('Chatbot error:', error);
        }

        this.enableInput();
        this.saveConversationHistory();
    }

    sendSuggestion(suggestion) {
        const input = document.getElementById('chatbot-input');
        if (input) {
            input.value = suggestion;
            input.focus();
            const sendBtn = document.getElementById('chatbot-send');
            if (sendBtn) sendBtn.disabled = false;
        }
    }

    async callAPI(message) {
        try {
            const response = await fetch('api/chatbot.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ message: message })
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();
            return data.response || 'Lo siento, no pude procesar tu mensaje.';

        } catch (error) {
            console.error('API call failed:', error);
            throw error;
        }
    }

    addMessage({ text, type, avatar, isWelcome = false }) {
        const messagesContainer = document.getElementById('chatbot-messages');
        if (!messagesContainer) return;

        const messageDiv = document.createElement('div');
        messageDiv.className = `message ${type} ${isWelcome ? 'welcome-message' : ''}`;

        messageDiv.innerHTML = `
            <div class="message-avatar">
                <i class="${avatar}"></i>
            </div>
            <div class="message-content">
                <p>${this.formatMessage(text)}</p>
                ${isWelcome ? this.getQuickSuggestions() : ''}
            </div>
        `;

        messagesContainer.appendChild(messageDiv);
        this.scrollToBottom();

        this.messages.push({
            text,
            type,
            avatar,
            timestamp: new Date(),
            isWelcome
        });
    }

    formatMessage(text) {
        // Convert URLs to links
        text = text.replace(/(https?:\/\/[^\s]+)/g, '<a href="$1" target="_blank">$1</a>');

        // Convert line breaks
        text = text.replace(/\n/g, '<br>');

        return text;
    }

    getQuickSuggestions() {
        return `
            <div class="quick-suggestions">
                <button class="suggestion-btn" data-suggestion="¿Cómo consultar cupos disponibles?">Cupos disponibles</button>
                <button class="suggestion-btn" data-suggestion="¿Cómo hacer una preinscripción?">Preinscripción</button>
                <button class="suggestion-btn" data-suggestion="¿Qué documentos necesito?">Documentos</button>
                <button class="suggestion-btn" data-suggestion="¿Dónde están ubicados los colegios?">Ubicación</button>
            </div>
        `;
    }

    showTyping() {
        const typingDiv = document.getElementById('typing-indicator');
        if (typingDiv) {
            typingDiv.style.display = 'flex';
            this.scrollToBottom();
        }
    }

    hideTyping() {
        const typingDiv = document.getElementById('typing-indicator');
        if (typingDiv) {
            typingDiv.style.display = 'none';
        }
    }

    disableInput() {
        const input = document.getElementById('chatbot-input');
        const sendBtn = document.getElementById('chatbot-send');
        if (input) input.disabled = true;
        if (sendBtn) sendBtn.disabled = true;
    }

    enableInput() {
        const input = document.getElementById('chatbot-input');
        const sendBtn = document.getElementById('chatbot-send');
        if (input) {
            input.disabled = false;
            input.focus();
        }
        if (sendBtn) sendBtn.disabled = !input?.value.trim();
    }

    scrollToBottom() {
        const messagesContainer = document.getElementById('chatbot-messages');
        if (messagesContainer) {
            setTimeout(() => {
                messagesContainer.scrollTop = messagesContainer.scrollHeight;
            }, 100);
        }
    }

    focusInput() {
        const input = document.getElementById('chatbot-input');
        if (input && this.isOpen && !this.isMinimized) {
            setTimeout(() => input.focus(), 300);
        }
    }

    markAsRead() {
        // Could implement notification system here
    }

    saveConversationHistory() {
        try {
            localStorage.setItem('edubot_history', JSON.stringify(this.messages.slice(-50))); // Keep last 50 messages
        } catch (error) {
            console.warn('Could not save conversation history:', error);
        }
    }

    loadConversationHistory() {
        try {
            const history = localStorage.getItem('edubot_history');
            if (history) {
                this.messages = JSON.parse(history);
                // Optionally restore messages to UI
            }
        } catch (error) {
            console.warn('Could not load conversation history:', error);
        }
    }
}

// Initialize chatbot when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.eduBot = new EduBot();
});

// Auto-show chatbot after 10 seconds if user hasn't interacted
setTimeout(() => {
    if (!window.eduBot?.isOpen) {
        const toggle = document.getElementById('chatbot-toggle');
        if (toggle) {
            toggle.style.animation = 'pulse 2s infinite';
        }
    }
}, 10000);