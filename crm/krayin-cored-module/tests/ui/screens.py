"""Inventory of every server-rendered CRM admin screen (Krayin 2.2.8 + CoreD), in redesign order.

Generated from `php artisan route:list` (GET routes whose controller returns a view). Each entry:
(group, key, label, path template). Path templates use {ids} filled from a local fixture (tests/ui/README.md).
"""

SCREENS = [
    # 1. Dashboard
    ('1 Dashboard', 'dashboard', 'Dashboard', '/admin/dashboard'),
    # 2. Requirements and Leads
    ('2 Requirements & Leads', 'requirements.index', 'Requirements list', '/admin/cored/requirements'),
    ('2 Requirements & Leads', 'requirements.view', 'Requirement detail', '/admin/cored/requirements/{req}'),
    ('2 Requirements & Leads', 'leads.kanban', 'Leads pipeline (kanban)', '/admin/leads'),
    ('2 Requirements & Leads', 'leads.table', 'Leads list (table)', '/admin/leads?view_type=table'),
    ('2 Requirements & Leads', 'leads.view', 'Lead detail + activity timeline', '/admin/leads/view/{lead}'),
    ('2 Requirements & Leads', 'leads.create', 'Create lead', '/admin/leads/create'),
    ('2 Requirements & Leads', 'leads.edit', 'Edit lead', '/admin/leads/edit/{lead}'),
    # 3. Quotes, Contacts, Products, Activities, Mail
    ('3 Sales & Workspace', 'quotes.index', 'Quotes list', '/admin/quotes'),
    ('3 Sales & Workspace', 'quotes.create', 'Create quote', '/admin/quotes/create'),
    ('3 Sales & Workspace', 'quotes.edit', 'Edit quote', '/admin/quotes/edit/{quote}'),
    ('3 Sales & Workspace', 'persons.index', 'Persons list', '/admin/contacts/persons'),
    ('3 Sales & Workspace', 'persons.view', 'Person detail', '/admin/contacts/persons/view/{person}'),
    ('3 Sales & Workspace', 'persons.create', 'Create person', '/admin/contacts/persons/create'),
    ('3 Sales & Workspace', 'persons.edit', 'Edit person', '/admin/contacts/persons/edit/{person}'),
    ('3 Sales & Workspace', 'organizations.index', 'Organizations list', '/admin/contacts/organizations'),
    ('3 Sales & Workspace', 'organizations.create', 'Create organization', '/admin/contacts/organizations/create'),
    ('3 Sales & Workspace', 'organizations.edit', 'Edit organization', '/admin/contacts/organizations/edit/{org}'),
    ('3 Sales & Workspace', 'products.index', 'Products list', '/admin/products'),
    ('3 Sales & Workspace', 'products.view', 'Product detail', '/admin/products/view/{product}'),
    ('3 Sales & Workspace', 'products.create', 'Create product', '/admin/products/create'),
    ('3 Sales & Workspace', 'products.edit', 'Edit product', '/admin/products/edit/{product}'),
    ('3 Sales & Workspace', 'activities.index', 'Activities list', '/admin/activities'),
    ('3 Sales & Workspace', 'activities.edit', 'Edit activity', '/admin/activities/edit/{activity}'),
    ('3 Sales & Workspace', 'mail.inbox', 'Mail inbox', '/admin/mail/inbox'),
    ('3 Sales & Workspace', 'mail.sent', 'Mail sent', '/admin/mail/sent'),
    ('3 Sales & Workspace', 'mail.view', 'Mail reading', '/admin/mail/inbox/{email}'),
    # 4. Admin
    ('4 Admin', 'settings.index', 'Settings home', '/admin/settings/settings'),
    ('4 Admin', 'settings.users', 'Users', '/admin/settings/users'),
    ('4 Admin', 'settings.groups', 'Groups', '/admin/settings/groups'),
    ('4 Admin', 'settings.roles', 'Roles', '/admin/settings/roles'),
    ('4 Admin', 'settings.roles.create', 'Create role', '/admin/settings/roles/create'),
    ('4 Admin', 'settings.roles.edit', 'Edit role', '/admin/settings/roles/edit/{role}'),
    ('4 Admin', 'settings.pipelines', 'Pipelines', '/admin/settings/pipelines'),
    ('4 Admin', 'settings.pipelines.create', 'Create pipeline', '/admin/settings/pipelines/create'),
    ('4 Admin', 'settings.pipelines.edit', 'Edit pipeline', '/admin/settings/pipelines/edit/{pipeline}'),
    ('4 Admin', 'settings.sources', 'Sources', '/admin/settings/sources'),
    ('4 Admin', 'settings.types', 'Types', '/admin/settings/types'),
    ('4 Admin', 'settings.attributes', 'Attributes', '/admin/settings/attributes'),
    ('4 Admin', 'settings.attributes.create', 'Create attribute', '/admin/settings/attributes/create'),
    ('4 Admin', 'settings.attributes.edit', 'Edit attribute', '/admin/settings/attributes/edit/{attribute}'),
    ('4 Admin', 'settings.warehouses', 'Warehouses', '/admin/settings/warehouses'),
    ('4 Admin', 'settings.warehouses.create', 'Create warehouse', '/admin/settings/warehouses/create'),
    ('4 Admin', 'settings.warehouses.view', 'Warehouse detail', '/admin/settings/warehouses/view/{warehouse}'),
    ('4 Admin', 'settings.warehouses.edit', 'Edit warehouse', '/admin/settings/warehouses/edit/{warehouse}'),
    ('4 Admin', 'settings.warehouses.products', 'Warehouse products', '/admin/settings/warehouses/{warehouse}/products'),
    ('4 Admin', 'settings.email_templates', 'Email templates', '/admin/settings/email-templates'),
    ('4 Admin', 'settings.email_templates.create', 'Create email template', '/admin/settings/email-templates/create'),
    ('4 Admin', 'settings.email_templates.edit', 'Edit email template', '/admin/settings/email-templates/edit/{template}'),
    ('4 Admin', 'settings.workflows', 'Workflows', '/admin/settings/workflows'),
    ('4 Admin', 'settings.workflows.create', 'Create workflow', '/admin/settings/workflows/create'),
    ('4 Admin', 'settings.workflows.edit', 'Edit workflow', '/admin/settings/workflows/edit/{workflow}'),
    ('4 Admin', 'settings.webhooks', 'Webhooks', '/admin/settings/webhooks'),
    ('4 Admin', 'settings.webhooks.create', 'Create webhook', '/admin/settings/webhooks/create'),
    ('4 Admin', 'settings.web_forms', 'Web forms', '/admin/settings/web-forms'),
    ('4 Admin', 'settings.web_forms.create', 'Create web form', '/admin/settings/web-forms/create'),
    ('4 Admin', 'settings.tags', 'Tags', '/admin/settings/tags'),
    ('4 Admin', 'settings.events', 'Marketing events', '/admin/settings/marketing/events'),
    ('4 Admin', 'settings.campaigns', 'Marketing campaigns', '/admin/settings/marketing/campaigns'),
    ('4 Admin', 'settings.imports', 'Data imports', '/admin/settings/data-transfer/imports'),
    ('4 Admin', 'settings.imports.create', 'Create import', '/admin/settings/data-transfer/imports/create'),
    ('4 Admin', 'settings.google_contacts', 'Google contacts', '/admin/settings/google-contacts'),
    ('4 Admin', 'configuration', 'Configuration', '/admin/configuration'),
    ('4 Admin', 'configuration.general', 'Configuration: general', '/admin/configuration/general/general'),
    ('4 Admin', 'security', 'Security', '/admin/cored/security'),
    ('4 Admin', 'cored.follow_ups', 'CoreD follow-ups', '/admin/cored/follow-ups'),
    ('4 Admin', 'cored.partners', 'CoreD cloud partners', '/admin/cored/partners'),
    ('4 Admin', 'cored.partners.create', 'Create cloud partner', '/admin/cored/partners/create'),
    ('4 Admin', 'cored.partners.edit', 'Edit cloud partner', '/admin/cored/partners/{partner}/edit'),
    ('4 Admin', 'help', 'Help & Resources', '/admin/help'),
    ('4 Admin', 'account', 'My account', '/admin/account'),
]

# Rendered without the admin frame (unauthenticated or print views): tracked but outside the navigation shell.
STANDALONE = [
    ('Auth', 'login', 'Sign in', '/admin/login'),
    ('Auth', 'forgot', 'Forgot password', '/admin/forget-password'),
    ('Print', 'quotes.print', 'Quote PDF', '/admin/quotes/print/{quote}'),
    ('Print', 'dashboard.pdf', 'Dashboard PDF export', '/admin/dashboard/export-pdf'),
]


def url(path, ids):
    return path.format(**ids)
