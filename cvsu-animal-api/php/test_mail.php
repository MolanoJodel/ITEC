<?php
http_response_code(403);
header("Content-Type: text/plain; charset=utf-8");
echo "Email diagnostics disabled in local testing.";
