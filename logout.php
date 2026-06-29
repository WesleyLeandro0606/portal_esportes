<?php
session_start();
session_destroy(); // apaga toda a sessão
header('Location: index.php');
exit();
?>