<?php

return [

    /*
    | Conversions API stays off until Phase 5. The purchase status is the
    | lifecycle key that will later emit Purchase. pending_confirmation is
    | rejected by the dispatcher.
    */

    'capi_enabled' => (bool) env('META_CAPI_ENABLED', false),

    'purchase_status' => env('META_PURCHASE_STATUS', 'delivered'),

];
