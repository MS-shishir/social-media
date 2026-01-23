<?php

return [
    'weights' => [
        'relationship' => 3.0,
        'engagement' => 2.5,
        'recency' => 2.0,
        'interest' => 1.5,
        'content_type' => 0.8,
        'trending' => 1.2,
    ],
    'decay' => [
        'half_life_hours' => 24,
    ],
    'thresholds' => [
        'engagement_saturation' => 100, // Maximum normalized engagement score
    ],
    'pagination' => [
        'page_size' => 20,
    ],
];
