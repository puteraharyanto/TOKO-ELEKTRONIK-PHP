<?php
require_once __DIR__ . '/includes/functions.php';

logoutCurrentUser();
session_regenerate_id(true);
header('Location: index.php');
exit;
