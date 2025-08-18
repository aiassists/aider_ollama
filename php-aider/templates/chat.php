<!DOCTYPE html>
<html>
<head>
    <title>PHP Aider - Chat</title>
    <style>
        body, html {
            height: 100%;
            margin: 0;
            font-family: sans-serif;
            display: flex;
            flex-direction: column;
        }
        #main-container {
            display: flex;
            flex-grow: 1;
            overflow: hidden;
        }
        #file-browser {
            width: 20%;
            border-right: 1px solid #ccc;
            padding: 10px;
            overflow-y: auto;
        }
        #chat-container {
            width: 80%;
            display: flex;
            flex-direction: column;
        }
        #chat-history {
            flex-grow: 1;
            padding: 10px;
            overflow-y: auto;
            border-bottom: 1px solid #ccc;
        }
        #chat-form {
            padding: 10px;
        }
        #chat-form textarea {
            width: 100%;
            box-sizing: border-box;
        }
        ul {
            list-style-type: none;
            padding-left: 10px;
        }
        li {
            cursor: pointer;
        }
        li:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <h1>PHP Aider</h1>
    <div id="main-container">
        <div id="file-browser">
            <h2>Files</h2>
            <ul id="file-list">
                <!-- File list will be loaded here by JavaScript -->
            </ul>
        </div>
        <div id="chat-container">
            <div id="chat-history">
                <!-- Chat messages will appear here -->
            </div>
            <form id="chat-form">
                <textarea name="message" rows="4" placeholder="Enter your message..."></textarea>
                <button type="submit">Send</button>
            </form>
            <div id="commit-container">
                <form id="commit-form">
                    <input type="text" name="commit_message" placeholder="Commit message..." size="50" required>
                    <button type="submit">Commit Changes</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const fileList = document.getElementById('file-list');
            const chatForm = document.getElementById('chat-form');
            const chatHistory = document.getElementById('chat-history');
            const messageInput = chatForm.querySelector('textarea');

            // Fetch file list
            fetch('/index.php/api/files')
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(files => {
                    fileList.innerHTML = ''; // Clear loading message
                    if (files.error) {
                        const errorItem = document.createElement('li');
                        errorItem.textContent = files.error;
                        errorItem.style.color = 'red';
                        fileList.appendChild(errorItem);
                        return;
                    }
                    files.forEach((file, index) => {
                        const listItem = document.createElement('li');
                        const checkbox = document.createElement('input');
                        checkbox.type = 'checkbox';
                        checkbox.id = 'file-' + index;
                        checkbox.name = 'files';
                        checkbox.value = file;

                        const label = document.createElement('label');
                        label.htmlFor = 'file-' + index;
                        label.textContent = file;

                        listItem.appendChild(checkbox);
                        listItem.appendChild(label);
                        fileList.appendChild(listItem);
                    });
                })
                .catch(error => {
                    fileList.innerHTML = ''; // Clear loading message
                    const errorItem = document.createElement('li');
                    errorItem.textContent = 'Failed to load files.';
                    errorItem.style.color = 'red';
                    fileList.appendChild(errorItem);
                    console.error('Error fetching files:', error);
                });

            // Handle chat form submission
            chatForm.addEventListener('submit', function(event) {
                event.preventDefault();
                const message = messageInput.value.trim();
                if (!message) return;

                appendMessage('You', message);
                messageInput.value = '';
                messageInput.disabled = true;

                const selectedFiles = Array.from(fileList.querySelectorAll('input[type="checkbox"]:checked'))
                    .map(checkbox => checkbox.value);

                fetch('/index.php/api/chat', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ message: message, files: selectedFiles }),
                })
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        appendMessage('Error', data.error, 'red');
                    } else {
                        appendMessage('Assistant', data.reply);
                        if (data.patch_results && data.patch_results.length > 0) {
                            let results_message = "Patch Results:\\n";
                            data.patch_results.forEach((result, index) => {
                                results_message += `Patch ${index + 1}: ${result.success ? 'SUCCESS' : 'FAILURE'}\\n`;
                                if (result.output) {
                                    results_message += `Output:\\n${result.output}\\n`;
                                }
                            });
                            appendMessage('System', results_message, 'grey');
                        }
                    }
                })
                .catch(error => {
                    appendMessage('Error', 'Failed to get response from server.', 'red');
                    console.error('Error in chat:', error);
                })
                .finally(() => {
                    messageInput.disabled = false;
                    messageInput.focus();
                });
            });

            const commitForm = document.getElementById('commit-form');

            commitForm.addEventListener('submit', function(event) {
                event.preventDefault();
                const messageInput = commitForm.querySelector('input[name="commit_message"]');
                const message = messageInput.value.trim();
                if (!message) {
                    alert('Commit message cannot be empty.');
                    return;
                }

                messageInput.disabled = true;

                fetch('/index.php/api/commit', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ message: message }),
                })
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        appendMessage('Commit Error', data.error, 'red');
                    } else {
                        appendMessage('Commit Output', data.output);
                        messageInput.value = '';
                    }
                })
                .catch(error => {
                    appendMessage('Commit Error', 'Failed to get response from server.', 'red');
                    console.error('Error in commit:', error);
                })
                .finally(() => {
                    messageInput.disabled = false;
                });
            });

            function appendMessage(sender, message, color = 'black') {
                const messageElement = document.createElement('div');
                const senderElement = document.createElement('strong');
                senderElement.textContent = sender + ': ';

                const messageText = document.createElement('span');
                messageText.textContent = message;
                messageText.style.color = color;

                messageElement.appendChild(senderElement);
                messageElement.appendChild(messageText);
                chatHistory.appendChild(messageElement);
                chatHistory.scrollTop = chatHistory.scrollHeight;
            }
        });
    </script>
</body>
</html>
