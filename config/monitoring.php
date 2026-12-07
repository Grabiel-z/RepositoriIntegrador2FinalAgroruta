<?php

return [
    'enabled' => (bool) env('MONITORING_ENABLED', false),
    'path' => env('MONITORING_PATH', storage_path('app/private/monitoring')),
    'grafana_url' => env('MONITORING_GRAFANA_URL', 'http://localhost:3000'),
    'raw_days' => 7,
    'report_days' => 90,
    'qa_accounts_enabled' => (bool) env('QA_ACCOUNTS_ENABLED', false),
    'qa_synthetic_password' => (string) env('QA_SYNTHETIC_PASSWORD', ''),
    'qa_email_domain' => (string) env('QA_EMAIL_DOMAIN', 'qa.agroruta.test'),
];
