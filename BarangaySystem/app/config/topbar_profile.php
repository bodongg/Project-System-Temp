<?php
$topbarProfile = [
  'full_name' => 'Admin',
  'role' => 'Barangay Official',
];

try {
  require_once __DIR__ . '/database.php';
  $stmt = db()->query("SELECT full_name, role FROM admin_users WHERE id = 1 LIMIT 1");
  $row = $stmt->fetch();

  if ($row) {
    $topbarProfile['full_name'] = (string) ($row['full_name'] ?? $topbarProfile['full_name']);
    $topbarProfile['role'] = (string) ($row['role'] ?? $topbarProfile['role']);
  }
} catch (Throwable $e) {
  // Keep defaults when profile table/database is not available.
}