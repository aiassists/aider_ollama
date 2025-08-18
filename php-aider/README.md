# PHP Aider

PHP Aider is a web-based AI programming assistant, inspired by the original `aider` command-line tool. It has been rewritten in PHP and allows you to chat with an AI, like GPT-4, to edit code within a git repository directly from your web browser.

## Features

- **Clone Remote Repositories:** Start a new session by cloning any public git repository from a URL.
- **File Browser:** View the file structure of the cloned repository.
- **Context-Aware Chat:** Select files using checkboxes to provide their content as context to the AI for more accurate and relevant assistance.
- **AI-Powered Code Edits:** Request new features, bug fixes, or refactors. The AI will provide its suggested changes in the standard unified diff format.
- **Apply Patches:** The application can parse the AI's diffs and apply them as patches to the files in the repository.
- **Commit Changes:** Once you are happy with the changes, you can commit them to the repository's history with a custom commit message.

## How to Use

### Prerequisites

- A web server with PHP support (e.g., Apache, Nginx, or the built-in PHP server).
- `git` must be installed and accessible on the server's command line.

### Setup

1.  Navigate to the `php-aider/public` directory.
2.  Start the built-in PHP web server:
    ```bash
    php -S localhost:8000
    ```
3.  Open your web browser and go to `http://localhost:8000`.

### Step 1: Clone a Repository

On the home page, you will be prompted for two things:
- **Repository URL:** The URL of the public git repository you want to work on.
- **OpenAI API Key:** Your secret API key from OpenAI. This is required to communicate with the AI model.

After entering the required information, click the "Clone" button. The application will clone the repository to the server and redirect you to the main chat interface.

### Step 2: Chat and Edit

The main interface is divided into two parts: a file browser on the left and a chat window on the right.

1.  **Select Files for Context:** In the file browser, check the box next to any file you want the AI to have knowledge of. This is crucial for getting relevant code suggestions.
2.  **Chat with the AI:** Type your request in the chat input box at the bottom. For example, "Please add a new function to `src/utils.php` that calculates the factorial of a number."
3.  **Review and Apply Edits:** The AI will respond in the chat. If it wants to edit a file, it will provide the changes in a diff format. The application will automatically parse this diff and apply it to the corresponding file. You will see a "Patch Results" message in the chat indicating whether the patch was applied successfully.

### Step 3: Commit Changes

Once the AI has made the desired changes and you have verified them, you can save your work.
1.  Find the commit form below the chat input.
2.  Enter a descriptive commit message.
3.  Click the "Commit Changes" button. The application will stage all changes and create a new commit in the repository's history.

## Architecture

The project is organized into three main directories:
- `public/`: Contains the main entry point (`index.php`) and any public assets. This is the web server's document root.
- `src/`: Contains the backend PHP logic, including the `Coder` class for AI interaction and the `GitRepo` class for repository management.
- `templates/`: Contains the HTML templates for the user interface.
