document.addEventListener('DOMContentLoaded', function(){
    const chatBox = document.getElementById('chatBox');
    const input = document.getElementById('chatInput');
    const btn = document.getElementById('chatSend');

    function appendMessage(content, cls='user'){
        const div = document.createElement('div');
        div.className = 'chat-message ' + cls;
        div.textContent = content;
        chatBox.appendChild(div);
        chatBox.scrollTop = chatBox.scrollHeight;
    }

    btn.addEventListener('click', send);
    input.addEventListener('keydown', function(e){ if(e.key === 'Enter') send(); });

    function send(){
        const msg = input.value.trim();
        if(!msg) return;
        appendMessage(msg, 'user');
        input.value = '';

        fetch('api/chat_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message: msg })
        })
        .then(r => r.json())
        .then(data => {
            if(data && data.success){
                appendMessage(data.reply || 'Sin respuesta', 'bot');
            } else {
                appendMessage('Error del servidor', 'bot');
            }
        })
        .catch(err => {
            console.error(err);
            appendMessage('Error de red', 'bot');
        });
    }
});
