<?php
// Forward compatibility wrapper for legacy links pointing to profile.php
header("Location: preview.php" . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
exit;
