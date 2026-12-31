<?php

return [
    // Pages crawled per audit. The crawler enforces its own hard ceiling of 200.
    'page_cap' => (int) env('SPIDER_PAGE_CAP', 30),

    // Minutes before the same account can audit the same domain again. 0 disables the wait.
    'rescan_frequency_minutes' => (int) env('SPIDER_RESCAN_FREQUENCY_MINUTES', 60),
];
