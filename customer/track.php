<?php
require_once __DIR__ . '/../includes/helpers.php';
$t = trim($_GET['t'] ?? '');
redirect('track.php' . ($t !== '' ? '?t=' . urlencode($t) : ''));
