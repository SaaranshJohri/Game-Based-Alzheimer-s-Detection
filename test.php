<?php
// test.php
include('auth.php'); // Optional: only if you’ve stored API key separately


// Gemini / Google AI Studio endpoint
$url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash-latest:generateContent?key=" . $api_key;

// Example prompt (you can replace this with your MMSE logic later)
$data = [
    "contents" => [
        [
            "parts" => [
                ["text" => "Hello! This is the MMSE cognitive assessment assistant. How can I help you today?"]
            ]
        ]
    ]
];

$options = [
    "http" => [
        "header"  => "Content-Type: application/json\r\n",
        "method"  => "POST",
        "content" => json_encode($data),
    ],
];

$context  = stream_context_create($options);
$response = file_get_contents($url, false, $context);

if ($response === FALSE) {
    echo "Error contacting Google AI Studio API.";
} else {
    $result = json_decode($response, true);
    echo "<h1>AI Response:</h1>";
    echo "<pre>" . htmlspecialchars($result['candidates'][0]['content']['parts'][0]['text']) . "</pre>";
}
?>
