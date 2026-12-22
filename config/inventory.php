<?php

return [
    // A product is "low stock" when stock_on_hand is strictly below this value.
    'low_stock_threshold' => (int) env('LOW_STOCK_THRESHOLD', 10),
];
