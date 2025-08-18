<!DOCTYPE html>
<html>
<head>
    <title>PHP Aider - Clone Repository</title>
</head>
<body>
    <h1>Clone a Git Repository</h1>
    <form action="/index.php/clone" method="post">
        <label for="repo_url">Repository URL:</label><br>
        <input type="text" id="repo_url" name="repo_url" size="50" required><br><br>
        <label for="api_key">OpenAI API Key:</label><br>
        <input type="password" id="api_key" name="api_key" size="50" required><br><br>
        <button type="submit">Clone</button>
    </form>
</body>
</html>
