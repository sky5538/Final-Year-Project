<?php
require_once __DIR__ . '/config/app.php';
start_app_session();
$_SESSION = [];
session_destroy();
redirect('/login.php');
