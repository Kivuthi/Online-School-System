<?php
require_once __DIR__ . '/../includes/db.php';

$fullName = "Administrator";
$email = "admin@examportal.com";
$plainPassword = "Admin@12345!";

try {
    $check = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $check->execute([$email]);

    if ($check->fetch()) {
        echo "An admin account with this email already exists.";
        exit;
    }

    $hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare(
        "INSERT INTO users (full_name, email, password, role, status)
         VALUES (?, ?, ?, 'admin', 'active')"
    );
    $stmt->execute([$fullName, $email, $hashedPassword]);

    echo "Admin created successfully!";
} catch (PDOException $e) {
    echo "Failed to create admin: " . htmlspecialchars($e->getMessage());
}
?>
