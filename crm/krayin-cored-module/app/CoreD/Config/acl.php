<?php

return [
    // Requirements portal briefs. Route arrays: Krayin's Bouncer maps each listed route to the permission key.
    ['key' => 'requirements', 'name' => 'Requirements', 'route' => 'admin.cored.requirements.index', 'sort' => 2],
    ['key' => 'requirements.view', 'name' => 'View', 'route' => ['admin.cored.requirements.view', 'admin.cored.requirements.preview'], 'sort' => 1],
    ['key' => 'requirements.edit', 'name' => 'Update status, owner and notes',
        'route' => ['admin.cored.requirements.status', 'admin.cored.requirements.assign', 'admin.cored.requirements.note'], 'sort' => 2],
    ['key' => 'requirements.files', 'name' => 'Download and review files',
        'route' => ['admin.cored.requirements.download', 'admin.cored.requirements.review'], 'sort' => 3],
    // Security: scanning status/history and alert recipients. Changing settings and running tests need security.manage.
    ['key' => 'security', 'name' => 'Security', 'route' => 'admin.cored.security.index', 'sort' => 3],
    ['key' => 'security.manage', 'name' => 'Change alert settings, run tests and re-scans',
        'route' => ['admin.cored.security.alerts', 'admin.cored.security.test_alert', 'admin.cored.security.test_scanner', 'admin.cored.security.rescan'], 'sort' => 1],
    ['key' => 'cored', 'name' => 'CoreD', 'route' => 'admin.cored.follow_ups.index', 'sort' => 20],
    ['key' => 'cored.follow_ups', 'name' => 'Follow-ups', 'route' => 'admin.cored.follow_ups.index', 'sort' => 1],
    ['key' => 'cored.partners', 'name' => 'Cloud Partners', 'route' => 'admin.cored.partners.index', 'sort' => 2],
];
