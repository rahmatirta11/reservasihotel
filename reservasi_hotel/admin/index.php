<?php
// Prevent direct access to admin folder
http_response_code(403);
echo "Access Forbidden";
exit();
?>
