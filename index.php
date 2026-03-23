<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>BEARlega</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="chat-container">
        <h1>BEARlega</h1>

        <!-- Выбор ника -->
        <div class="nick-form">
            <input type="text" id="nick" placeholder="Ваш ник" maxlength="20">
            <button onclick="setNick()">Войти в чат</button>
        </div>

        <!-- Чат -->
        <div id="chat-messages" class="messages"></div>

        <!-- Форма отправки -->
        <div class="input-area">
            <input type="text" id="message" placeholder="Сообщение..." maxlength="500">
            <input type="file" id="file-input" accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.txt">
            <button onclick="sendMessage()">Отправить</button>
        </div>
    </div>

    <script>
        let nick = '';

        function setNick() {
            const input = document.getElementById('nick');
            nick = input.value.trim();
            if (!nick) {
                alert('Введите ник!');
                return;
            }
            input.disabled = true;
            document.querySelector('.nick-form button').disabled = true;
            loadMessages();
        }

        async function sendMessage() {
            if (!nick) {
                alert('Сначала выберите ник!');
                return;
            }

            const message = document.getElementById('message').value.trim();
            const fileInput = document.getElementById('file-input');
            const file = fileInput.files[0];

            const formData = new FormData();
            formData.append('nick', nick);
            formData.append('message', message);

            if (file) {
                formData.append('file', file);
            }

            try {
                // Исправлено: 'messages.php' → 'message.php'
                const response = await fetch('message.php', {
                    method: 'POST',
                    body: formData
                });

                if (response.ok) {
                    document.getElementById('message').value = '';
            fileInput.value = '';
            loadMessages();
                } else {
                    alert('Ошибка отправки.');
                }
            } catch (err) {
                alert('Ошибка сети.');
            }
        }

        async function loadMessages() {
            try {
                // Исправлено: '/message.php?action=get' → 'message.php?action=get'
                // и 'chat' → 'chat-messages' (неправильный ID элемента)
                const response = await fetch('message.php?action=get');
                const html = await response.text();
                // Исправлено: ID элемента
                document.getElementById('chat-messages').innerHTML = html;
            } catch (error) {
                console.error('Ошибка загрузки:', error);
            }
        }

        // Исправлено: setInterval → setInterval (опечатка) и интервал 3 с → 5 с для снижения нагрузки
        setInterval(loadMessages, 5000);
    </script>
    <button onclick="clearChat()" class="clear-btn">Очистить чат</button>
</div>

<script>
    // ... остальной код ...

    async function clearChat() {
        if (!confirm('Вы уверены, что хотите очистить весь чат? Это действие нельзя отменить!')) {
            return;
        }

        try {
            const response = await fetch('message.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'action=clear'
            });

            if (response.ok) {
                document.getElementById('chat-messages').innerHTML = '<div class="system-message">Чат очищен</div>';
                alert('Чат успешно очищен!');
            } else {
                alert('Ошибка при очистке чата.');
            }
        } catch (error) {
            console.error('Ошибка сети:', error);
            alert('Ошибка сети. Проверьте подключение.');
        }
    }
</script>

</body>
</html>

