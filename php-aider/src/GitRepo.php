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
}
