<?php

return [
    // Global kill switch. Keep false until operational email delivery is
    // explicitly approved; nothing is sent while this is false.
    'enabled' => env('UIM_EMAIL_NOTIFICATIONS_ENABLED', false),

    // While the kill switch is off, queued jobs are released instead of
    // silently consumed. They retry within the job's normal bounded attempts;
    // an exhausted job leaves the intent row unsent for operator review.
    'disabled_retry_minutes' => (int) env('UIM_EMAIL_DISABLED_RETRY_MINUTES', 15),
];
