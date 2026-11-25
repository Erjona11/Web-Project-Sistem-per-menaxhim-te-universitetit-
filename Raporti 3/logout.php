
<?php
session_start();
$_SESSION = [];
session_destroy();
header("Location: ../Raporti%202/login.php");
exit;
