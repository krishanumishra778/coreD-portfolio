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
        'requirement' => 'Requirements portal',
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
            'requirement' => (int) env('CORED_FOLLOW_UP_HOURS_REQUIREMENT', 24),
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
        // The booking form uses the labels from the website's Services & Pricing catalogue.
        'services' => [
            'AI-Powered CRM',
            'AI Agents & Automation',
            'AI Consulting',
            'AI Cybersecurity Consulting',
            'Cybersecurity',
        ],
        'channels' => ['phone', 'email', 'whatsapp'],
    ],
    // Requirements portal (requirements.coredhristi.com -> POST /cored/api/requirements/*). See docs/REQUIREMENTS-PORTAL.md.
    'requirements' => [
        'enabled' => (bool) env('CORED_REQUIREMENTS', true),
        // Exact https origin(s) of the portal; also add them to CORED_ALLOWED_ORIGINS.
        'portal_origins' => array_filter(array_map('trim', explode(',', (string) env('CORED_REQUIREMENTS_ORIGINS', '')))),
        // The portal's own Turnstile widget ("CoreDhristi Requirements"). Server .env only. When unset, the website
        // widget's CORED_TURNSTILE_SECRET / CORED_TURNSTILE_HOSTNAMES are used instead.
        'turnstile' => [
            'secret' => env('CORED_REQ_TURNSTILE_SECRET'),
            'hostnames' => array_filter(array_map('trim', explode(',', (string) env('CORED_REQ_TURNSTILE_HOSTNAMES', '')))),
        ],
        'session_minutes' => (int) env('CORED_REQ_SESSION_MINUTES', 180),
        'draft_upload_hours' => (int) env('CORED_REQ_DRAFT_HOURS', 24),           // unattached uploads are deleted after this
        // Briefs (answers, contact snapshot, files, events) are deleted this many days after submission; 0 = keep until staff delete.
        // The CRM person and lead are not touched by this job. Must match the period stated in the portal privacy notice.
        'retention_days' => (int) env('CORED_REQ_RETENTION_DAYS', 730),
        'rate_limits' => [
            'sessions_per_hour_ip' => (int) env('CORED_RL_REQ_SESSION_IP', 12),
            'submits_per_minute_ip' => (int) env('CORED_RL_REQ_SUBMIT_IP', 5),
            'submits_per_hour_email' => (int) env('CORED_RL_REQ_SUBMIT_EMAIL', 5),
            'upload_calls_per_minute_session' => (int) env('CORED_RL_REQ_UPLOAD', 240),
        ],
        'max_body_bytes' => (int) env('CORED_REQ_MAX_BODY', 262144),   // JSON submit body cap (256 KB)
        // Upload policy. Measure the host's upload/post limits first: chunk_bytes must stay below upload_max_filesize/post_max_size.
        'uploads' => [
            'enabled' => (bool) env('CORED_REQ_UPLOADS', true),
            'disk_path' => env('CORED_REQ_STORAGE', 'app/cored-requirements'),    // under storage_path(): outside the public web root
            'chunk_bytes' => (int) env('CORED_REQ_CHUNK_BYTES', 4 * 1024 * 1024),
            'max_files' => (int) env('CORED_REQ_MAX_FILES', 12),
            'max_total_bytes' => (int) env('CORED_REQ_MAX_TOTAL', 400 * 1024 * 1024),
            'max_bytes' => [
                'image' => (int) env('CORED_REQ_MAX_IMAGE', 15 * 1024 * 1024),
                'video' => (int) env('CORED_REQ_MAX_VIDEO', 250 * 1024 * 1024),
                'pdf' => (int) env('CORED_REQ_MAX_PDF', 20 * 1024 * 1024),
            ],
            // Malware scanner: none | clamd | clamdscan | clamscan | cloudmersive (see Security/MalwareScanner.php and CRM > Security).
            // Without a working engine, originals stay blocked until a permitted user reviews them.
            'scanner' => env('CORED_REQ_SCANNER', 'none'),
            'scan' => [
                'clamd' => env('CORED_SCAN_CLAMD'),                                        // unix:///var/run/clamav/clamd.ctl or tcp://127.0.0.1:3310
                'api_key' => env('CORED_SCAN_API_KEY'),                                     // Cloudmersive key: server .env only
                'api_url' => env('CORED_SCAN_API_URL', 'https://api.cloudmersive.com/virus/scan/file'),
                'max_bytes' => (int) env('CORED_SCAN_MAX_BYTES', 3 * 1000 * 1000),          // larger files are not sent; they wait for staff review
                'max_attempts' => (int) env('CORED_SCAN_MAX_ATTEMPTS', 5),                  // background re-scan tries per file after an engine error
            ],
            'max_links' => 10,
        ],
        // Staff alert for a new brief (bell + notify_to e-mail). The e-mail carries the receipt, services and a CRM link only.
        'alert' => (bool) env('CORED_REQ_ALERT', true),
    ],
    // Public API is hidden unless explicitly enabled; keeps the module inert until configured.
    'public_api_enabled' => (bool) env('CORED_PUBLIC_API', true),

    // CRM admin shell: black top header, module capsule, grouped mega-menu, mobile drawer (Services/AdminShell.php).
    // CORED_SHELL=false (then config:clear) returns the stock Krayin header and sidebar without a code change.
    // The shell also switches itself off when the installed Krayin layout differs from the reviewed one.
    'shell' => [
        'enabled' => (bool) env('CORED_SHELL', true),
        // Menu keys come from Krayin's admin menu (config menu.admin), already filtered by the user's role permissions.
        // Keys not listed here still appear, under "More", so a menu item added later is never lost.
        'groups' => [
            'overview' => ['label' => 'Overview', 'items' => ['dashboard', 'requirements']],
            'sales' => ['label' => 'Sales', 'items' => ['leads', 'quotes', 'contacts', 'products']],
            'workspace' => ['label' => 'Workspace', 'items' => ['mail', 'activities']],
            'admin' => ['label' => 'Admin', 'items' => ['settings', 'configuration', 'security', 'cored', 'help']],
        ],
        // One-line hints under each link in the mega-menu (UI copy only).
        'hints' => [
            'dashboard' => 'Pipeline and activity overview',
            'requirements' => 'Briefs from the requirements portal',
            'leads' => 'Enquiries and deals by stage',
            'quotes' => 'Quotes prepared for clients',
            'contacts' => 'Persons and organizations',
            'products' => 'Services and packages you sell',
            'mail' => 'Inbox, drafts and sent mail',
            'activities' => 'Calls, meetings and notes',
            'settings' => 'Users, roles, pipelines, automation',
            'configuration' => 'CRM-wide preferences',
            'security' => 'File scanning and alert recipients',
            'cored' => 'Follow-ups and cloud partners',
            'help' => 'Support contacts and guides',
        ],
        // Children are listed under these parents; Krayin itself shows Settings and Configuration as single pages.
        'flat' => ['settings', 'configuration'],
    ],
];
