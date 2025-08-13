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
        $messages[] = [
            'role' => 'system',
            'content' => 'You are a helpful AI programming assistant.'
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
        // For now, we are not including the history to keep it simple.
        // array_push($messages, ...$this->history);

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
}
