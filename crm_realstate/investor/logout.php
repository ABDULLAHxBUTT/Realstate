<?php
session_start();
session_destroy();
require_once __DIR__ . '/../config.php';
redirect_to_home();
