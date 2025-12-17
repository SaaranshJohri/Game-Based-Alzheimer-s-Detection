<?php
// save_results.php
header('Content-Type: text/plain');

// Path to store results (inside XAMPP's htdocs folder)
$file = 'results.csv';

// Get JSON input
$data = json_decode(file_get_contents('php://input'), true);

// If file doesn't exist, create it and add headers
if (!file_exists($file)) {
    $headers = [
        'Timestamp', 'Name', 'Age', 'Gender', 'Education',
        'Memory_Errors', 'Memory_Time',
        'Simon_Score',
        'Trail_Time',
        'Stroop_Correct', 'Stroop_Time',
        'Notes'
    ];
    $fp = fopen($file, 'w');
    fputcsv($fp, $headers);
    fclose($fp);
}

// Extract all data safely
$participant = $data['participant'] ?? [];
$memory = $data['memory'] ?? [];
$simon = $data['simon'] ?? [];
$trail = $data['trail'] ?? [];
$stroop = $data['stroop'] ?? [];

$row = [
    date('Y-m-d H:i:s'),
    $participant['name'] ?? '',
    $participant['age'] ?? '',
    $participant['gender'] ?? '',
    $participant['education'] ?? '',
    $memory['errors'] ?? '',
    $memory['time'] ?? '',
    $simon['score'] ?? '',
    $trail['time'] ?? '',
    $stroop['correct'] ?? '',
    $stroop['time'] ?? '',
    $participant['notes'] ?? ''
];

// Append to CSV
$fp = fopen($file, 'a');
fputcsv($fp, $row);
fclose($fp);

echo "✅ Results saved successfully!";
?>
