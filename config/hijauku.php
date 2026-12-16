<?php

return [
    // Only local/test enable by default. Shared deployments must opt in after rollback checks.
    'activity_cancellation_enabled' => env(
        'HIJAUKU_ACTIVITY_CANCELLATION_ENABLED',
        in_array(env('APP_ENV', 'production'), ['local', 'testing'], true),
    ) === true,
];
