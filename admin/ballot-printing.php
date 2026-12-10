<?php
// Retired module. Never render or retrieve ballot contents.
http_response_code(410);
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
exit('Administrator ballot printing has been removed.');
