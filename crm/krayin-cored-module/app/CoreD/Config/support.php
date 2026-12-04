<?php

// Replaces upstream's "Help & Resources" content (which promotes the upstream vendor's paid services) with CoreDhristi contacts.
// Titles/descriptions are plain strings (the view passes them through @lang(), which returns unknown keys unchanged).
return [
    'services' => [
        ['icon' => 'support', 'title' => 'Support', 'description' => 'Questions about your CRM workspace, access or data? Write to our support desk.', 'url' => 'mailto:support@coredhristi.com', 'url_label' => 'support@coredhristi.com'],
        ['icon' => 'extensions', 'title' => 'New enquiries and projects', 'description' => 'Talk to CoreDhristi about automation, AI agents, cloud infrastructure or web development.', 'url' => 'mailto:info@coredhristi.com', 'url_label' => 'info@coredhristi.com'],
    ],
    'resources' => [
        ['icon' => 'docs', 'title' => 'Leads: how to work an enquiry', 'description' => 'Every website enquiry arrives as a lead in stage "New", type "New Business", with a follow-up call assigned to its owner. Call or write to the person, then press "Mark contacted" in CoreD > Follow-ups (or tick the activity done on the lead): the lead moves to "Follow Up". Move it to Prospect, Negotiation, Won or Lost yourself as the deal progresses. Repeat enquiries from the same e-mail are added as notes to the same lead.', 'url' => '/'.config('app.admin_path').'/cored/follow-ups', 'url_label' => 'Open Follow-ups'],
        ['icon' => 'docs', 'title' => 'Activities: calls, meetings and notes', 'description' => 'An activity is a scheduled call, meeting or note linked to a lead or person. Follow-up calls are created automatically and are due in a few hours; appointments from the website create a meeting at the requested time. Overdue ones show in red in CoreD > Follow-ups and raise a bell alert and an e-mail.', 'url' => '/'.config('app.admin_path').'/activities', 'url_label' => 'Open Activities'],
        ['icon' => 'docs', 'title' => 'Persons and Organizations', 'description' => 'A Person is an individual contact; the website links every enquiry to the person with the same e-mail (never a duplicate). An Organization is the company: add it on the person so that all its contacts and deals sit together.', 'url' => '/'.config('app.admin_path').'/contacts/persons', 'url_label' => 'Open Persons'],
        ['icon' => 'docs', 'title' => 'Products', 'description' => 'Products are the services or packages you sell (name, SKU, price, quantity). Attach them to a lead to quote an amount. Fill the name and price, then press Save at the top right; on a narrow screen the Save button sits above the Price panel.', 'url' => '/'.config('app.admin_path').'/products', 'url_label' => 'Open Products'],
        ['icon' => 'docs', 'title' => 'CoreDhristi website', 'description' => 'Services, pricing and project work.', 'url' => 'https://coredhristi.com/', 'url_label' => 'coredhristi.com'],
        ['icon' => 'docs', 'title' => 'Privacy Policy', 'description' => 'How CoreDhristi handles personal data.', 'url' => 'https://coredhristi.com/privacyPolicy', 'url_label' => 'coredhristi.com/privacyPolicy'],
        ['icon' => 'docs', 'title' => 'Terms & Conditions', 'description' => 'The terms that apply to CoreDhristi services.', 'url' => 'https://coredhristi.com/termsCondition', 'url_label' => 'coredhristi.com/termsCondition'],
    ],
    'community' => [],
    'contact_url' => 'mailto:support@coredhristi.com',
];
