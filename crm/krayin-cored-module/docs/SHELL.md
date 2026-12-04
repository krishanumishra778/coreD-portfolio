# CRM navigation shell

The CoreD module replaces Krayin's admin page frame (white header with a permanent left sidebar) with:

- **Desktop, closed:** a sticky black 60px header with the CoreDhristi logo (links to Dashboard), a floating module capsule in the centre (Overview · Sales · Workspace · Admin), and the CRM utilities on the right: Search (Ctrl/⌘ K), Quick Create, notifications, theme switch and account menu. Pages use the full width.
- **Desktop, expanded:** a wide grouped mega-menu under the capsule, one column per group. It opens on click, ArrowDown or ArrowUp. Arrow keys move between links and columns, and Home/End also work. It closes on Escape (focus goes back to the capsule button), on an outside click, when focus leaves it, or when Ctrl+K is pressed.
- **Below 1024px:** the logo, search, Quick Create, notifications and a menu button. The menu button opens a grouped drawer (`role="dialog"`, `aria-modal`) with search, every section, the theme switch, My Account and Sign Out. Inside the drawer, Tab is trapped and Escape closes it. Closing it returns focus to the menu button. The page behind does not scroll and there is no horizontal overflow.

## How it hooks in (no Krayin file is edited)

Krayin pages open with `<x-admin::layouts>`, which resolves to the view `admin::components.layouts.index`. `App\CoreD\Services\AdminShell::register()` runs after every provider has booted and prepends `Resources/views/shell/override` to Laravel's `admin` view namespace. This is the same mechanism as `resources/views/vendor/admin`. That directory holds one file, `components/layouts/index.blade.php`, so only the frame is replaced. The header partial `cored::shell.header` reuses Krayin's own components unchanged:

- mega search (its Ctrl/⌘ K modal)
- quick creation
- notifications
- dropdown

The override is only registered when:

- `CORED_SHELL` is not `false`
- Krayin's `layouts/index.blade.php` and `layouts/header/index.blade.php` are byte-identical to the reviewed Krayin 2.2.8 copies (md5 in `AdminShell::REVIEWED`)
- nobody else already overrides the frame

Otherwise the stock Krayin frame is used.

## Menu contents and permissions

- **Groups** come from `config('cored.shell.groups')`. Items are Krayin's own admin menu (`menu()->getItems('admin')`), which is already filtered by the user's role. Labels, URLs and the active state therefore match the CRM.
- **Hidden links.** A link is also hidden when Krayin's route guard would refuse it for this user (`acl()->getRoles()` + `bouncer()->hasPermission`).
- **Other items.** Items not placed in a group go to a "More" group. Groups with no visible item are dropped.

Krayin 2.2.8 maps `admin.mail.index` to the `mail.trash` permission (the last of the mail folder permissions sharing that route). A role without **Mail → Trash** therefore cannot open any mail folder, and the shell hides Mail for it. To give a role Mail, tick Mail → Trash in Settings → Roles.

## Checks

- `php artisan cored:shell-audit [--user=ID] [--links]` is read-only and runs on the server. It reports:
  - whether the shell is active and the upstream md5s still match
  - the navigation of each active user
  - Dashboard, Requirements, Leads and Mail: each must render the shell with the page marked current, or be refused when it is not in the user's menu
  - with `--links`: every menu link must open
- `tests/shell_nav_test.py`: browser checks on a local install (see its docstring).

## Rollback

Set `CORED_SHELL=false` in `.env`, then run `php artisan config:clear`. The stock Krayin header and sidebar come back, and nothing else changes.
