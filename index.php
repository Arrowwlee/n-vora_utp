<?php
require_once __DIR__ . '/auth.php';
require_nevora_admin();
header('Location: ' . nevora_base_path() . 'nevora.php');
exit;
