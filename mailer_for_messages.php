<?php
// Dump everything sent via POST and stop script execution
echo "<pre>";
print_r($_POST);
echo "</pre>";
die();