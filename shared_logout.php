<?php
session_start();
session_destroy();
header("Location: shared_login.php");
exit();
?>
