<?php
session_start();
session_unset();
session_destroy();
header('Location: /luxstay/auth/login.php');
exit;
