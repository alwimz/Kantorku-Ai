<?php

return [
    'driver' => env('AGY_DRIVER', 'cli'),

    'agy_binary' => env('AGY_BINARY', 'agy'),

    'agy_model' => env('AGY_MODEL', 'gemini-4-hydrogen-high'),

    'agy_model_label' => env('AGY_MODEL_LABEL', 'Gemini 4 Hydrogen (High)'),

    'agy_mode' => env('AGY_MODE', 'auto'),

    'agy_skip_permissions' => (bool) env('AGY_SKIP_PERMISSIONS', true),

    'task_timeout_seconds' => (int) env('AGY_TASK_TIMEOUT', 5400),

    'idle_timeout_seconds' => (int) env('AGY_IDLE_TIMEOUT', 1200),

    'cooldown_minutes' => (int) env('AGY_COOLDOWN_MINUTES', 60),

    'accounts_base' => env('KANTOR_AI_ACCOUNTS_BASE', storage_path('kantor-ai/accounts')),

    'workspaces_base' => env('KANTOR_AI_WORKSPACES_BASE', storage_path('kantor-ai/workspaces')),

    'brand_name' => env('KANTOR_BRAND_NAME', 'Kantorku Ai'),

    'brand_subtitle' => env('KANTOR_BRAND_SUBTITLE', 'BY MUH ALWI SYAHRIR'),

    'default_max_revisions' => (int) env('KANTOR_AI_MAX_REVISIONS', 10),

    'admin' => [
        'name' => env('KANTOR_ADMIN_NAME', 'Bos Alwi'),
        'email' => env('KANTOR_ADMIN_EMAIL', 'admin@kantor-ai.local'),
        'password' => env('KANTOR_ADMIN_PASSWORD', 'KantorAI!2026'),
    ],
];
