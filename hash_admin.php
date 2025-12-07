<?php
$plain = "admin123";
$hash  = password_hash($plain, PASSWORD_DEFAULT);
echo "Plain: " . $plain . "<br>";
echo "Hash: " . $hash;
