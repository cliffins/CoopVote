<?php
declare(strict_types=1);
function handle_printing(array $args): never {
    json_error('Administrator ballot printing has been removed.', 410, ['code'=>'ADMIN_PRINTING_REMOVED']);
}
