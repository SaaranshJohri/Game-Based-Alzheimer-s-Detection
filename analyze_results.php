<?php
header("Content-Type: application/json");

$API_KEY = "AIzaSyC3pID_ETC1E9bzhwy29ZmtWbvSKAKk-Qs"; // keep your key safe

// === 1) Read input ===
$data = json_decode(file_get_contents("php://input"), true);
if (!$data) { 
    echo json_encode(["error" => "Invalid input"]); 
    exit; 
}

// === 2) Build base prompt for Gemini ===
$base_prompt = "You are a cognitive health assistant. 
Given these Alzheimer's test metrics, interpret them and explain 
whether the results are within normal range or if medical consultation may be needed.
Respond briefly in simple human-friendly language.

Metrics JSON:
" . json_encode($data, JSON_PRETTY_PRINT);

// === 3) Ask RL server to tune prompt ===
$rl_tune_url = "http://localhost:5001/tune";
$ch = curl_init($rl_tune_url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS => json_encode(["prompt" => $base_prompt])
]);
$rl_resp = curl_exec($ch);
curl_close($ch);
$rl_json = json_decode($rl_resp, true);
$tuned_prompt = $rl_json["tuned_prompt"] ?? $base_prompt;
$prompt_weight = $rl_json["weight"] ?? null;

// === 4) Ask RL server for policy decision ===
$rl_policy_url = "http://localhost:5001/policy";
$ch2 = curl_init($rl_policy_url);
curl_setopt_array($ch2, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS => json_encode(["context" => ["age" => $data["participant"]["age"] ?? null]])
]);
$policy_resp = curl_exec($ch2);
curl_close($ch2);
$policy_json = json_decode($policy_resp, true);
$action = $policy_json["action"] ?? null;
$action_id = $policy_json["action_id"] ?? ($action["id"] ?? null);

// === 5) Run the local RL agent (Python) for deeper analysis ===
$encodedInput = base64_encode(json_encode($data));
$python = 'python'; // or full path if needed
$command = escapeshellcmd("$python rl_agent.py $encodedInput");
$rl_output = shell_exec($command);
$rl_analysis = null;
if ($rl_output) {
    $decoded = json_decode($rl_output, true);
    $rl_analysis = $decoded["analysis"] ?? $rl_output;
}

// === 6) Call Gemini API for interpretation ===
$gemini_url = "https://generativelanguage.googleapis.com/v1/models/gemini-2.0-flash:generateContent?key=$API_KEY";
$body = json_encode([
    "contents" => [
        [
            "parts" => [
                ["text" => $tuned_prompt]
            ]
        ]
    ]
]);

$ch3 = curl_init($gemini_url);
curl_setopt_array($ch3, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS => $body
]);
$gem_resp = curl_exec($ch3);
curl_close($ch3);

$gem_json = json_decode($gem_resp, true);
$output = $gem_json['candidates'][0]['content']['parts'][0]['text'] 
    ?? ($gem_json['error']['message'] ?? "No valid response from Gemini.");

// === 7) Return Combined Analysis ===
echo json_encode([
    "timestamp" => date("Y-m-d H:i:s"),
    "participant" => $data["participant"] ?? null,
    "gemini_analysis" => trim($output),
    "rl_analysis" => $rl_analysis,
    "prompt_weight" => $prompt_weight,
    "policy_action" => $action,
    "policy_action_id" => $action_id
], JSON_PRETTY_PRINT);
?>
