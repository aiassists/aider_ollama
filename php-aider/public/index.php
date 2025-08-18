<?php
session_start();

require_once '../src/GitRepo.php';
require_once '../src/Coder.php';

// Simple router
$request_uri = strtok($_SERVER['REQUEST_URI'], '?');
$base_path = '/index.php';

// Normalize request URI to be independent of how the server is run
if (substr($request_uri, 0, strlen($base_path)) !== $base_path) {
    $request_uri = $base_path . $request_uri;
}
$route = str_replace($base_path, '', $request_uri);


if ($route === '/clone' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    handle_clone_request();
} else if ($route === '/chat') {
    show_chat_page();
} else if ($route === '/api/files' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    handle_get_files();
} else if ($route === '/api/chat' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    handle_chat_request();
} else if ($route === '/api/commit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    handle_commit_request();
} else {
    show_home_page();
}

function show_home_page() {
    if (isset($_SESSION['repo_path']) && is_dir($_SESSION['repo_path'])) {
        header('Location: /index.php/chat');
        exit;
    }
    require_once '../templates/home.php';
}

function show_chat_page() {
    if (!isset($_SESSION['repo_path']) || !is_dir($_SESSION['repo_path'])) {
        header('Location: /index.php');
        exit;
    }
    require_once '../templates/chat.php';
}

function handle_clone_request() {
    if (empty($_POST['repo_url'])) {
        http_response_code(400);
        echo "Repository URL is required.";
        return;
    }
    if (empty($_POST['api_key'])) {
        http_response_code(400);
        echo "OpenAI API Key is required.";
        return;
    }
    $_SESSION['api_key'] = $_POST['api_key'];

    $repo_url = filter_var($_POST['repo_url'], FILTER_SANITIZE_URL);
    if (!filter_var($repo_url, FILTER_VALIDATE_URL)) {
        http_response_code(400);
        echo "Invalid repository URL.";
        return;
    }

    $repo_dir = sys_get_temp_dir() . '/php-aider-' . session_id();
    $_SESSION['repo_path'] = $repo_dir;

    if (is_dir($repo_dir)) {
        shell_exec("rm -rf " . escapeshellarg($repo_dir));
    }
    mkdir($repo_dir, 0700, true);

    $escaped_url = escapeshellarg($repo_url);
    $escaped_dir = escapeshellarg($repo_dir);
    $command = "git clone --depth 1 " . $escaped_url . " " . $escaped_dir;

    $output = shell_exec($command . " 2>&1");

    if (!is_dir($repo_dir . '/.git')) {
        http_response_code(500);
        echo "Failed to clone repository.<br>";
        echo "<pre>" . htmlspecialchars($output) . "</pre>";
        shell_exec("rm -rf " . escapeshellarg($repo_dir));
        unset($_SESSION['repo_path']);
        return;
    }

    header('Location: /index.php/chat');
    exit;
}

function handle_get_files() {
    header('Content-Type: application/json');
    if (!isset($_SESSION['repo_path']) || !is_dir($_SESSION['repo_path'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Repository not found.']);
        return;
    }

    try {
        $repo = new GitRepo($_SESSION['repo_path']);
        $files = $repo->listFiles();
        echo json_encode($files);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

function handle_commit_request() {
    header('Content-Type: application/json');
    $post_data = json_decode(file_get_contents('php://input'), true);

    if (!isset($post_data['message']) || !isset($_SESSION['repo_path'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Commit message and repository are required.']);
        return;
    }

    try {
        $repo = new GitRepo($_SESSION['repo_path']);
        $output = $repo->commit($post_data['message']);
        echo json_encode(['output' => $output]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

function handle_chat_request() {
    header('Content-Type: application/json');
    $post_data = json_decode(file_get_contents('php://input'), true);

    if (!isset($post_data['message']) || !isset($_SESSION['api_key'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Message and API key are required.']);
        return;
    }

    try {
        $repo = new GitRepo($_SESSION['repo_path']);
        $fileContents = [];
        if (isset($post_data['files']) && is_array($post_data['files'])) {
            foreach ($post_data['files'] as $file) {
                $content = $repo->readFile($file);
                if ($content !== false) {
                    $fileContents[$file] = $content;
                }
            }
        }

        $coder = new Coder($_SESSION['api_key']);
        $response = $coder->chat($post_data['message'], $fileContents);

        $diffs = $coder->parseDiffs($response);
        $patch_results = [];
        foreach ($diffs as $diff) {
            $patch_results[] = $repo->applyPatch($diff);
        }

        echo json_encode(['reply' => $response, 'patch_results' => $patch_results]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}
