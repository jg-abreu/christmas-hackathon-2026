<?php

return [
    // Who gets the weekly report, comma-separated. Empty means nobody: the
    // command refuses to send. During the hackathon evaluation this is only a
    // test address of mine, never a city address.
    'weekly_to' => array_values(array_filter(array_map('trim', explode(',', (string) env('WEEKLY_REPORT_TO', ''))))),
];
