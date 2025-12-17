<?php
header('Content-Type: text/plain');
$data = json_decode(file_get_contents('php://input'), true);
if(!$data) { echo "Invalid data"; exit; }

$file = 'feedback_log.csv';
$isNew = !file_exists($file);

$fp = fopen($file, 'a');
if($isNew) fputcsv($fp, ['Name', 'Age', 'Feedback', 'Comment', 'Memory_Errors', 'Simon_Score', 'Trail_Time', 'Stroop_Correct']);

fputcsv($fp, [
  $data['participant']['name'] ?? '',
  $data['participant']['age'] ?? '',
  $data['feedback'] ?? '',
  $data['comment'] ?? '',
  $data['results']['memory']['errors'] ?? '',
  $data['results']['simon']['score'] ?? '',
  $data['results']['trail']['time'] ?? '',
  $data['results']['stroop']['correct'] ?? ''
]);
fclose($fp);

echo "Feedback saved successfully!";
?>
