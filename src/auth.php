<?php
// src/auth.php
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict'
]);

function is_logged_in() {
    return isset($_SESSION['usuario_id']);
}

function require_login() {
    if (!is_logged_in()) {
        header("Location: /login.php");
        exit;
    }
}

function logout() {
    session_unset();
    session_destroy();
    header("Location: /login.php");
    exit;
}