let currentNickname = '';

function setNickname() {
    const input = document.getElementById('nicknameInput');
    currentNickname = input.value.trim();

    if (currentNickname) {
        document.getElementById('nicknameSetup').style.display = 'none';
        document.getElementById('chatArea').style.display = 'flex';
        loadMessages();
        setInterval(loadMessages, 2000);
    } else {
        alert('Введите ник!');
    }
}

function sendMessage() {
    const messageInput = document.getElementById('messageInput');
    const fileInput = document.getElementById('fileInput');

    const message = messageInput.value.trim();
    const file = fileInput.files[0];

    if (!message && !file) {
        alert('Введите сообщение или выберите файл!');
        return;
    }

    const formData = new FormData();
    formData.append('nickname', currentNickname);
    formData.append('message', message);

    if (file) {
        formData.append('file', file);
    }

    fetch('upload.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            messageInput.value = '';
            fileInput.value = '';
            loadMessages();
        } else {
            alert('Ошибка отправки: ' + data.error);
        }
    });
}

function loadMessages() {
    fetch('messages.json?_=' + new Date().getTime())
        .then(response => response.json())
        .then(messages => {
            const messagesDiv = document.getElementById('messages');
            messagesDiv.innerHTML = '';

            messages.forEach(msg => {
                const messageDiv = document.createElement('div');
                messageDiv.className = 'message';

                if (msg.type === 'system') {
                    messageDiv.className += ' system-message';
                    messageDiv.textContent = msg.text;
                } else {
                    const nicknameSpan = document.createElement('span');
                    nicknameSpan.textContent = msg.nickname + ': ';
                    nicknameSpan.style.fontWeight = 'bold';

                    if (msg.nickname === currentNickname) {
                        messageDiv.className += ' user-message';
                    }

                    messageDiv.appendChild(nicknameSpan);

                    if (msg.file) {
                        const fileLink = document.createElement('a');
                        fileLink.href = 'uploads/' + msg.file;
                        fileLink.textContent = '📎 ' + msg.file;
                        fileLink.target = '_blank';
                        messageDiv.appendChild(fileLink);
                    } else if (msg.text) {
                        messageDiv.appendChild(document.createTextNode(msg.text));
                    }
                }

                messagesDiv.appendChild(messageDiv);
            });

            messagesDiv.scrollTop = messagesDiv.scrollHeight;
        });
}
