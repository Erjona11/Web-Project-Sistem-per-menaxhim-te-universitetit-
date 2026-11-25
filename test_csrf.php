<?php
require_once "auth.php";

echo "Autentikimi funksionon!<br>";
echo "Roli: " . e($role) . "<br>";

echo "CSRF Token: " . e(csrfToken());