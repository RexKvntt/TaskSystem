<?php
require 'cryptograph_process.php';

$jsonData = file_get_contents("users.json");
$data = json_decode($jsonData, true);

$fullname        = $_POST['fullname']; //hmtlspecialchars
$rawpn           = trim($_POST['phonenumber']);
$newUser         = trim($_POST['username']);
$newPassword     = $_POST['password'];
$newEmail        = encryptData($_POST['email']);
$confirmPassword = $_POST['confirm_password'];

// Check for duplicate username
foreach ($data['user'] as $user) {
    if ($user['username'] === $newUser) {
        header("Location: register.php?error=duplicate_username");
        exit();
    }
}

if (!preg_match('/^[a-zA-Z.\-]+\s[a-zA-Z.]{1,2}\s[a-zA-Z.\-]+$/', $fullname)) {
    header("Location: register.php?error=invalid_name");
    exit();
}

if (!preg_match('/^\+63\d{10}$/', $rawpn)) {
    header("Location: register.php?error=invalid_phone");
    exit();
}
$phoneNumber = encryptData($rawpn);

if (strlen($newUser) < 4 ||
    !preg_match("/[A-Z]/", $newUser) || !preg_match("/[a-z]/", $newUser) || !preg_match("/[\_]/", $newUser)
) {
    header("Location: register.php?error=invalid_username");
    exit();
}

if (
    strlen($newPassword) < 8 ||
    !preg_match("/[A-Z]/", $newPassword) ||
    !preg_match("/[a-z]/", $newPassword) ||
    !preg_match("/[0-9]/", $newPassword) ||
    !preg_match("/[\W]/", $newPassword)
) {
    header("Location: register.php?error=weak_password");
    exit();
}

if ($newPassword !== $confirmPassword) {
    header("Location: register.php?error=password_mismatch");
    exit();
}

$hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

$data['user'][] = [
    'fullname'    => $fullname,
    'phonenumber' => $phoneNumber,
    'username'    => $newUser,
    'email'       => $newEmail,
    'password'    => $hashedPassword,
    'role'        => null,
];

file_put_contents("users.json", json_encode($data, JSON_PRETTY_PRINT));

header("Location: login.php?registered=1");
exit();
?>
