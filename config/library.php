<?php

return [
    // Only an explicitly configured verified email gets the administrator role.
    'admin_email' => env('LIBRARY_ADMIN_EMAIL', ''),
];
