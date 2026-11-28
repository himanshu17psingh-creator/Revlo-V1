<?php
session_start();
header("Content-Type: application/json");
require '../../../db_connect.php';

$userId = $_SESSION['user_id'] ?? ($_GET['user_id'] ?? null);

if (!$userId) {
  echo json_encode(['success' => false, 'message' => 'Unauthorized']);
  exit;
}

$userId = (int)$userId;

$sql = "
  SELECT 
    s.service_type AS name,
    s.service_date AS last_service_date,
    DATEDIFF(CURDATE(), s.service_date) AS days_since
  FROM services s
  WHERE s.user_id = ?
  ORDER BY s.service_date DESC
  LIMIT 5
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();

$result = $stmt->get_result();
$data = [];

while ($row = $result->fetch_assoc()) {
  if (!$row['last_service_date']) {
    $status = 'scheduled';
  } elseif ($row['days_since'] <= 90) {
    $status = 'completed';
  } elseif ($row['days_since'] <= 180) {
    $status = 'scheduled';
  } else {
    $status = 'overdue';
  }

  $data[] = [
    'name' => $row['name'],
    'last_service_date' => $row['last_service_date'],
    'status' => $status
  ];
}

echo json_encode(['success' => true, 'data' => $data]);
