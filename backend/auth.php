<?php
// ============================================================
// backend/auth.php — Registration & Login Handler
// ============================================================

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';

$action = $_GET['action'] ?? '';

// ---- REGISTER --------------------------------------------
if ($action === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = post('name');
    $email    = post('email');
    $password = post('password');
    $confirm  = post('confirm_password');

    // Validate
    $errors = [];
    if (strlen($name) < 2)                          $errors[] = 'Name must be at least 2 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
    if (strlen($password) < 6)                      $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm)                     $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $db = getDB();
        // Check duplicate email
        $stmt = $db->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'An account with that email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $ins  = $db->prepare('INSERT INTO users (name, email, password) VALUES (?, ?, ?)');
            $ins->execute([$name, $email, $hash]);
            setFlash('success', 'Account created! Please log in.');
            header('Location: ' . SITE_URL . '/frontend/login.php');
            exit;
        }
    }

    if (!empty($errors)) {
        setFlash('error', implode(' ', $errors));
        header('Location: ' . SITE_URL . '/frontend/register.php');
        exit;
    }
}

// ---- LOGIN -----------------------------------------------
if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = post('email');
    $password = post('password');

    if (empty($email) || empty($password)) {
        setFlash('error', 'Please fill in all fields.');
        header('Location: ' . SITE_URL . '/frontend/login.php');
        exit;
    }

    $db   = getDB();
    $stmt = $db->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        loginUser($user);
        setFlash('success', 'Welcome back, ' . $user['name'] . '!');
        header('Location: ' . SITE_URL . '/frontend/dashboard.php');
        exit;
    } else {
        setFlash('error', 'Invalid email or password.');
        header('Location: ' . SITE_URL . '/frontend/login.php');
        exit;
    }
}

// ---- LOGOUT ----------------------------------------------
if ($action === 'logout') {
    logoutUser();
    setFlash('success', 'You have been logged out.');
    header('Location: ' . SITE_URL . '/frontend/login.php');
    exit;
}
