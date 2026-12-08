<?php
require __DIR__ . '/inc/init.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION = [];
    session_destroy();
}
rediriger('index.php');
