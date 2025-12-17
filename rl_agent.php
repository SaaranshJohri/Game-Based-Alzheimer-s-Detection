<?php
// === rl_agent.php ===
header('Content-Type: application/json');

// === Step 1: Read JSON Input ===
$input = json_decode(file_get_contents("php://input"), true);
if (!$input) { 
    echo json_encode(["error" => "Invalid JSON input"]); 
    exit; 
}

// === Step 2: Extract Results and Rewards Safely ===
$results = $input['results'] ?? [];
$rewards = $input['rewards'] ?? [];

$participant = $results['participant'] ?? ["name" => "Unknown", "age" => "N/A"];
$name = $participant['name'];
$age = $participant['age'];

$memory = $results['memory'] ?? ["errors" => "", "time" => ""];
$simon = $results['simon'] ?? ["score" => ""];
$trail = $results['trail'] ?? ["time" => ""];
$stroop = $results['stroop'] ?? ["correct" => "", "time" => ""];

// === Step 3: Log Results to CSV (structured format) ===
$csvFile = "results.csv";
if (!file_exists($csvFile)) {
    $header = [
        "Timestamp", "Name", "Age",
        "Memory_Errors", "Memory_Time",
        "Simon_Score", "Trail_Time",
        "Stroop_Correct", "Stroop_Time",
        "Reward_Memory", "Reward_Simon", "Reward_Trail", "Reward_Stroop"
    ];
    $fp = fopen($csvFile, 'w');
    fputcsv($fp, $header);
    fclose($fp);
}

// Append new data row
$fp = fopen($csvFile, 'a');
fputcsv($fp, [
    date('Y-m-d H:i:s'),
    $name,
    $age,
    $memory['errors'],
    $memory['time'],
    $simon['score'],
    $trail['time'],
    $stroop['correct'],
    $stroop['time'],
    $rewards['memory'] ?? '',
    $rewards['simon'] ?? '',
    $rewards['trail'] ?? '',
    $rewards['stroop'] ?? ''
]);
fclose($fp);

// === Step 4: Log Full JSON (for debugging) ===
$logFile = "participant_logs.csv";
$fp = fopen($logFile, 'a');
fputcsv($fp, [
    date('Y-m-d H:i:s'),
    json_encode($input['results']),
    json_encode($input['rewards'])
]);
fclose($fp);

// === Step 5: Send Data to Python RL Agent ===
// Convert PHP array to JSON string, then base64 encode
$encodedInput = base64_encode(json_encode($input));

// Use full path to Python executable if needed
$python = 'python'; // or 'C:\\Python311\\python.exe' if on Windows

$command = escapeshellcmd("$python rl_agent.py $encodedInput");
$output = shell_exec($command);

// === Step 6: Return Python Output to Frontend ===
if ($output) {
    echo $output;
} else {
    echo json_encode(["error" => "No response from RL agent"]);
}
?>
