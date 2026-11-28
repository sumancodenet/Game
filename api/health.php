<?php
// api/health.php — Health check
header('Content-Type: application/json');
echo json_encode(['success' => true, 'status' => 'ok']);