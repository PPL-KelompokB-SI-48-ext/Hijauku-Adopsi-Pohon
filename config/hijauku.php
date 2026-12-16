<?php

return [
    // Pause new cancellations without reverting protections for existing cancelled tasks.
    'activity_cancellation_enabled' => (bool) env('HIJAUKU_ACTIVITY_CANCELLATION_ENABLED', true),
];
