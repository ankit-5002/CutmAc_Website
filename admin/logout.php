<?php
session_start();
$_SESSION = [];
session_destroy();
header("Location: /cutmodisha/public/");
exit;
?>
