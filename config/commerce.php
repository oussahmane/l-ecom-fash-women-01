<?php

return [

    'max_quantity' => (int) env('ORDER_MAX_QUANTITY', 5),

    'duplicate_window_minutes' => 3,

    'notify_email' => env('ORDER_NOTIFY_EMAIL'),

];
