<?php
require_once '../includes/auth_check.php';
session_destroy();
header('Location: ' . BASE_URL . '/index.php');
exit;
