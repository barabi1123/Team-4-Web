<?php
require_once __DIR__ . '/config/app.php';
logoutUser();
redirect('/login.php');
