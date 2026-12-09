<?php
require_once __DIR__ . '/../includes/db.php';

$fullName = "James Mwangi";
$email = "james@examportal.com";
$plainPassword = "James@2027!";



try {
    $check = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $check->execute([$email]);

    if ($check->fetch()) {
        echo "A teacher account with this email already exists.";
        exit;
    }

    $hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare(
        "INSERT INTO users (full_name, email, password, role, status)
         VALUES (?, ?, ?, 'teacher', 'active')"
    );
    $stmt->execute([$fullName, $email, $hashedPassword]);

    echo "Teacher created successfully!";
} catch (PDOException $e) {
    echo "Failed to create teacher: " . htmlspecialchars($e->getMessage());
}
?>
