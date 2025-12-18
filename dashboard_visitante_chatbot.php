<div class="chatbot-container">
    <div class="chatbot-header">
        <div class="chatbot-avatar">
            <i class="fas fa-robot"></i>
        </div>
        <div class="chatbot-info">
            <h3>Asistente Virtual Educa</h3>
            <span class="chatbot-status">● En línea</span>
        </div>
        <button class="chatbot-minimize" id="chatbot-minimize">
            <i class="fas fa-minus"></i>
        </button>
    </div>

    <div class="chatbot-messages" id="chatbot-messages">
        <div class="message bot welcome-message">
            <div class="message-avatar">
                <i class="fas fa-robot"></i>
            </div>
            <div class="message-content">
                <p>¡Hola! 👋 Soy EduBot, tu asistente virtual especializado en matrículas escolares.</p>
                <p>¿En qué puedo ayudarte hoy?</p>
                <div class="quick-suggestions">
                    <button class="suggestion-btn" data-suggestion="¿Cómo consultar cupos?">Cupos disponibles</button>
                    <button class="suggestion-btn" data-suggestion="¿Cómo hacer preinscripción?">Preinscripción</button>
                    <button class="suggestion-btn" data-suggestion="¿Qué documentos necesito?">Documentos</button>
                </div>
            </div>
        </div>
    </div>

    <div class="chatbot-input-area">
        <div class="typing-indicator" id="typing-indicator" style="display: none;">
            <span></span>
            <span></span>
            <span></span>
        </div>
        <div class="input-container">
            <input type="text" id="chatbot-input" placeholder="Escribe tu mensaje..." autocomplete="off">
            <button id="chatbot-send" disabled>
                <i class="fas fa-paper-plane"></i>
            </button>
        </div>
    </div>
</div>

<script src="assets/js/chatbot.js"></script> 