<?php

return [
    [
        'key' => 'requirements',
        'name' => 'Requirements',
        'route' => 'admin.cored.requirements.index',
        'sort' => 2.5,                       // directly after Leads
        'icon-class' => 'icon-note',
    ],
    [
        'key' => 'security',
        'name' => 'Security',
        'route' => 'admin.cored.security.index',
        'sort' => 19,
        'icon-class' => 'icon-role',
    ],
    [
        'key' => 'cored',
        'name' => 'CoreD',
        'route' => 'admin.cored.follow_ups.index',
        'sort' => 20,
        'icon-class' => 'icon-product',
    ],
    [
        'key' => 'cored.follow_ups',
        'name' => 'Follow-ups',
        'route' => 'admin.cored.follow_ups.index',
        'sort' => 1,
        'icon-class' => '',
    ],
    [
        'key' => 'cored.partners',
        'name' => 'Cloud Partners',
        'route' => 'admin.cored.partners.index',
        'sort' => 2,
        'icon-class' => '',
    ],
];
