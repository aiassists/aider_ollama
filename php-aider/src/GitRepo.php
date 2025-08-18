<?php

class GitRepo
{
    private $repoPath;

    public function __construct($repoPath)
    {
        if (!is_dir($repoPath) || !is_dir($repoPath . '/.git')) {
            throw new \Exception("Invalid repository path provided.");
        }
        // Resolve the real path to prevent directory traversal
        $this->repoPath = realpath($repoPath);
    }

    /**
     * Lists all tracked files in the git repository.
     *
     * @return array An array of file paths relative to the repo root.
     */
    public function listFiles()
    {
        $command = "cd " . escapeshellarg($this->repoPath) . " && git ls-files";
        $output = shell_exec($command);
        $files = explode("\n", trim($output));
        return array_filter($files); // remove any empty lines
    }

    /**
     * Reads the content of a specific file in the repository.
     *
     * @param string $filePath The path to the file, relative to the repo root.
     * @return string|false The content of the file, or false on failure.
     */
    public function readFile($filePath)
    {
        // Sanitize the file path to prevent directory traversal
        $sanitizedPath = $this->sanitizePath($filePath);
        if (!$sanitizedPath) {
            return false;
        }

        $fullPath = realpath($this->repoPath . '/' . $sanitizedPath);

        // Security check: ensure the resolved path is still within the repo directory
        if ($fullPath === false || strpos($fullPath, $this->repoPath) !== 0) {
            // Path traversal attempt or file does not exist
            return false;
        }

        if (is_file($fullPath)) {
            return file_get_contents($fullPath);
        }

        return false;
    }

    /**
     * Sanitizes a file path to prevent directory traversal.
     *
     * @param string $filePath
     * @return string|null
     */
    private function sanitizePath($filePath)
    {
        // Collapse segments like /./ and /../
        $filePath = preg_replace('~/\./~', '/', $filePath);
        $filePath = preg_replace('~/[^/]+/\.\./~', '/', $filePath);

        // Ensure no ".." segments remain
        if (strpos($filePath, '..') !== false) {
            return null;
        }

        // Remove leading slashes
        return ltrim($filePath, '/');
    }

    /**
     * Writes content to a specific file in the repository.
     *
     * @param string $filePath The path to the file, relative to the repo root.
     * @param string $content The new content to write to the file.
     * @return bool True on success, false on failure.
     */
    public function writeFile($filePath, $content)
    {
        $sanitizedPath = $this->sanitizePath($filePath);
        if (!$sanitizedPath) {
            return false;
        }

        $fullPath = $this->repoPath . '/' . $sanitizedPath;
        $resolvedPath = realpath(dirname($fullPath));

        // Security check: ensure the directory is within the repo
        if ($resolvedPath === false || strpos($resolvedPath, $this->repoPath) !== 0) {
            // Directory traversal attempt
            return false;
        }

        try {
            // Ensure the directory exists
            if (!is_dir(dirname($fullPath))) {
                mkdir(dirname($fullPath), 0755, true);
            }
            file_put_contents($fullPath, $content);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Commits all changes in the repository with a given message.
     *
     * @param string $message The commit message.
     * @return string The output from the git commit command.
     */
    public function commit($message)
    {
        $escaped_message = escapeshellarg($message);
        $command = "cd " . escapeshellarg($this->repoPath) . " && git add . && git commit -m " . $escaped_message;

        // We need to configure a user for the commit to work
        $config_user_command = "cd " . escapeshellarg($this->repoPath) . " && git config user.name 'PHP Aider' && git config user.email 'aider@example.com'";
        shell_exec($config_user_command);

        return shell_exec($command . " 2>&1");
    }

    /**
     * Applies a patch to the repository using `git apply`.
     *
     * @param string $diff The diff content to apply.
     * @return array An array with 'success' (bool) and 'output' (string).
     */
    public function applyPatch($diff)
    {
        $patchFile = tempnam(sys_get_temp_dir(), 'aider-patch-');
        if ($patchFile === false) {
            return ['success' => false, 'output' => 'Could not create temporary patch file.'];
        }

        file_put_contents($patchFile, $diff);

        $command = "cd " . escapeshellarg($this->repoPath) . " && git apply " . escapeshellarg($patchFile);

        $full_command = $command . " 2>&1; echo $?";
        $output = shell_exec($full_command);

        unlink($patchFile);

        $lines = explode("\n", trim($output));
        $exit_code = array_pop($lines);
        $output = implode("\n", $lines);

        $success = trim($exit_code) === '0';

        return ['success' => $success, 'output' => $output];
    }
}
