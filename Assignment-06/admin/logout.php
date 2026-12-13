<?php
require_once '../db.php';
unset($_SESSION['admin_id'], $_SESSION['admin_name']);
redirect('index.php');
