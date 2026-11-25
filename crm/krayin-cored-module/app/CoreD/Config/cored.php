<?php

return [
    'brand' => [
        'name' => 'CoreDhristi',
        'footer_label' => '© '.date('Y').' CoreDhristi. All rights reserved.',
    ],
    // Turnstile. mode "required" fails closed when no secret is configured.
    'turnstile' => [
        'secret' => env('CORED_TURNSTILE_SECRET'),
        'mode' => env('CORED_TURNSTILE_MODE', 'required'), // required | off (off is refused when APP_ENV=production unless forced)
        'allowed_hostnames' => array_filter(array_map('trim', explode(',', (string) env('CORED_TURNSTILE_HOSTNAMES', '')))),
        'verify_url' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
    ],
    'rate_limits' => [
        'intake_per_minute_ip' => (int) env('CORED_RL_INTAKE_IP', 5),
        'intake_per_hour_email' => (int) env('CORED_RL_INTAKE_EMAIL', 5),
        'booking_per_minute_ip' => (int) env('CORED_RL_BOOKING_IP', 5),
        'read_per_minute_ip' => (int) env('CORED_RL_READ_IP', 60),
    ],
    'partners' => [
        // Exact https origins of PROTECTED preview sites that may also receive DEMO providers. Empty = demo data is never public.
        'demo_origins' => array_filter(array_map('trim', explode(',', (string) env('CORED_DEMO_ORIGINS', '')))),
    ],
    'owner_user_id' => env('CORED_OWNER_USER_ID'), // CRM user that owns booking activities (defaults to the first user)
    'dedupe_window_minutes' => 15,
    // Exact https origins that may call the public API from a browser (comma separated), e.g. https://coredhristi.com,https://www.coredhristi.com
    'allowed_origins' => array_filter(array_map('trim', explode(',', (string) env('CORED_ALLOWED_ORIGINS', '')))),
    // Notification inbox for new submissions. Empty = notifications off (staging default).
    'notify_to' => env('CORED_NOTIFY_TO'),
    // Version label of the privacy copy shown to the visitor; stored with each submission as the consent reference.
    'consent_version' => env('CORED_CONSENT_VERSION', '2026-11-24'),
    'sources' => [
        'contact' => 'Website - Reach Us Out',
        'quote' => 'Website - Quote request',
        'faq_chatbot' => 'Website - FAQ chatbot',
        'booking' => 'Website - Appointment',
    ],
    // New website leads are typed "New Business" and start in the pipeline's first stage ("New").
    'lead_type' => env('CORED_LEAD_TYPE', 'New Business'),
    'stages' => ['new' => env('CORED_STAGE_NEW', 'New'), 'follow_up' => env('CORED_STAGE_FOLLOW_UP', 'Follow Up')],
    // Every new lead gets ONE follow-up activity (a call) for the owner. A lead moves New -> Follow Up when that activity is marked done.
    'follow_up' => [
        'enabled' => (bool) env('CORED_FOLLOW_UP', true),
        'activity_type' => 'call',
        'minutes' => 15,
        'due_hours' => [
            'contact' => (int) env('CORED_FOLLOW_UP_HOURS_CONTACT', 24),
            'quote' => (int) env('CORED_FOLLOW_UP_HOURS_QUOTE', 24),
            'faq_chatbot' => (int) env('CORED_FOLLOW_UP_HOURS_FAQ_CHATBOT', 48),
            'booking' => (int) env('CORED_FOLLOW_UP_HOURS_BOOKING', 4),
        ],
        'overdue_after_minutes' => (int) env('CORED_FOLLOW_UP_OVERDUE_MINUTES', 60),
    ],
    // Alerts: CRM bell (every user entitled to see the lead) and e-mail to notify_to. Each channel is logged and retried separately.
    'alerts' => ['bell' => (bool) env('CORED_ALERT_BELL', true), 'email' => (bool) env('CORED_ALERT_EMAIL', true), 'max_attempts' => 5],
    'booking' => [
        'timezone' => env('CORED_BOOKING_TZ', 'Asia/Kolkata'),
        'min_notice_hours' => 12,
        'max_days_ahead' => 45,
        'slot_minutes' => 30,
        'services' => ['Cloud & AI infrastructure', 'Web development', 'Automation & AI agents', 'General consultation'],
        'channels' => ['phone', 'email', 'whatsapp'],
    ],
    // Public API is hidden unless explicitly enabled; keeps the module inert until configured.
    'public_api_enabled' => (bool) env('CORED_PUBLIC_API', true),
];
