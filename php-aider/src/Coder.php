<?php

class Coder
{
    private $apiKey;
    private $history = [];
    private $model = 'gpt-4'; // Or another model

    public function __construct($apiKey)
    {
        if (empty($apiKey)) {
            throw new \Exception("OpenAI API key is required.");
        }
        $this->apiKey = $apiKey;
    }

    public function chat($userMessage, $fileContents = [])
    {
        $messages = [];

        // System prompt
        $system_prompt = <<<PROMPT
You are a helpful AI programming assistant.

To edit files, please provide your changes in the form of a unified diff.

For example, to edit the file `path/to/file.php`, you would respond with:

```diff
--- a/path/to/file.php
+++ b/path/to/file.php
@@ -1,3 +1,3 @@
 <?php
-// The old, original content of the file
-echo "Hello, world!";
+// The new, updated content of the file
+echo "Hello, Aider!";
 ?>
```

Only the files you have been shown are available to be edited.
PROMPT;
        $messages[] = [
            'role' => 'system',
            'content' => $system_prompt
        ];

        // Add file contents to the context
        if (!empty($fileContents)) {
            $filesPrompt = "Here are the contents of the files:\n\n";
            foreach ($fileContents as $path => $content) {
                $filesPrompt .= "{$path}\n```\n{$content}\n```\n\n";
            }
            $messages[] = ['role' => 'user', 'content' => $filesPrompt];
            $messages[] = ['role' => 'assistant', 'content' => 'Ok, I have read the files. How can I help you?'];
        }

        // Add chat history
        array_push($messages, ...$this->history);

        // Add the user's message
        $messages[] = ['role' => 'user', 'content' => $userMessage];

        $this->history[] = ['role' => 'user', 'content' => $userMessage];

        $response = $this->sendRequest($messages);

        if (isset($response['choices'][0]['message']['content'])) {
            $assistantMessage = $response['choices'][0]['message']['content'];
            $this->history[] = ['role' => 'assistant', 'content' => $assistantMessage];
            return $assistantMessage;
        } elseif (isset($response['error']['message'])) {
            return "Error: " . $response['error']['message'];
        } else {
            return "An unknown error occurred.";
        }
    }

    private function sendRequest($messages)
    {
        $url = 'https://api.openai.com/v1/chat/completions';

        $postData = [
            'model' => $this->model,
            'messages' => $messages,
            'temperature' => 0,
            'stream' => false,
        ];

        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->apiKey,
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $response = curl_exec($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpcode != 200) {
            return ['error' => ['message' => "HTTP Error {$httpcode}: " . $response]];
        }

        return json_decode($response, true);
    }

    /**
     * Parses the AI's response to extract diff code blocks.
     *
     * @param string $responseText The raw response from the AI.
     * @return array An array of diff strings.
     */
    public function parseDiffs($responseText)
    {
        $diffs = [];
        // Regex to find diff code blocks
        $pattern = '/```diff\n(.*?)\n```/s';
        preg_match_all($pattern, $responseText, $matches);

        if (!empty($matches[1])) {
            $diffs = $matches[1];
        }

        return $diffs;
    }
}
