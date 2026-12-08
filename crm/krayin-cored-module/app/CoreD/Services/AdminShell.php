<?php

namespace App\CoreD\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Webkul\Core\Menu\MenuItem;

/**
 * CoreDhristi CRM shell: replaces Krayin's admin page frame (white header + permanent left sidebar) with a black
 * top header, a module capsule, a grouped mega-menu and a mobile drawer.
 *
 * How it hooks in: Krayin's pages open with <x-admin::layouts>, which Blade resolves to the view
 * admin::components.layouts.index in the package's `admin` view namespace (loadViewsFrom). Laravel lets an app put its
 * own copy of a package view in front of the package's (the same mechanism as resources/views/vendor/admin). We
 * prepend small directories ("override sets", see OVERRIDES) to the `admin` namespace: the frame, plus one set per
 * redesigned screen. Every other admin view still resolves to Krayin's own file. No upstream file is edited. The
 * header reuses Krayin's own mega search (Ctrl+K), quick create, notifications and dropdown components unchanged.
 *
 * Safety: a set is only registered when the upstream files it replaces are byte-identical to the reviewed Krayin 2.2.8
 * copies. After a Krayin upgrade that changes one, that screen falls back to Krayin's own view by itself.
 */
class AdminShell
{
    /**
     * Override sets. Each set is a directory under Resources/views/shell/override/<set>/ laid out like Krayin's admin
     * views (packages/Webkul/Admin/src/Resources/views). A set is only applied when every upstream file it lists is
     * byte-identical to the Krayin 2.2.8 copy it was reviewed against (md5 below); otherwise that set is skipped and
     * Krayin's own view is used. "frame" is required: without it nothing is applied. Paths listed without an override
     * file are guards only (files the override depends on, e.g. the stock header the frame replaces).
     */
    public const OVERRIDES = [
        'frame' => [
            'components/layouts/index.blade.php' => '7c2dc11ea5e4c7c215bd5a862dc039c2',
            'components/layouts/header/index.blade.php' => '85d0fc5b39b6fbfe69182c27e776aca3',
        ],
        // Dashboard: KPI panel, leads-per-day chart, stage/source/type bars, ranked lists (same stats endpoints).
        'dashboard' => [
            'dashboard/index.blade.php' => '652a96323768ebce0e9f6d67c89237aa',
        ],
        // Bug fixes in Krayin views: inline phone/email values rendered unquoted (spaces blank the page).
        'fixes' => [
            'components/form/control-group/controls/inline/phone.blade.php' => '53357d25fffd5e0ca2437d4ff97de5bd',
            'components/form/control-group/controls/inline/email.blade.php' => 'e91e302615b4c711c1537c45195a2dda',
        ],
        // Contact person and product record pages: record header + main/side, same includes and events.
        'records' => [
            'contacts/persons/view.blade.php' => '15484355080e4c9d721df1568f6183f9',
            'products/view.blade.php' => 'e30511be14f316ac2f943227b38a8c04',
        ],
        // Mail reading view: subject as the title, keyboard-usable reply actions, titled linked-records panel.
        'mail' => ['mail/view.blade.php' => '18233ab032fa7c8edf84759a41be5707'],
        // Leads: record header (stage, owner, value, close date, next action, last touch), actions by the title.
        'leads' => [
            'leads/view.blade.php' => 'e7842c7e55f3b041dc90207ae9c03859',
        ],
    ];

    private static ?bool $active = null;

    private static string $reason = 'not registered';

    /** @var array<string, string> set => 'active' or the reason it was skipped */
    private static array $sets = [];

    /** Called once all providers have booted (Krayin's admin views must already be registered). */
    public static function register(): void
    {
        self::$active = false;
        self::$sets = [];

        if (! config('cored.shell.enabled', true)) {
            self::$reason = 'disabled by CORED_SHELL=false';

            return;
        }

        $root = self::upstreamRoot();

        if (! $root) {
            self::$reason = "Krayin's admin views are not registered";

            return;
        }

        $finder = View::getFinder();
        $base = dirname(__DIR__).'/Resources/views/shell/override';
        $apply = [];

        foreach (self::OVERRIDES as $set => $files) {
            self::$sets[$set] = 'active';

            foreach ($files as $file => $md5) {
                $path = $root.'/'.$file;

                if (! is_file($path) || md5_file($path) !== $md5) {
                    self::$sets[$set] = "upstream $file differs from the reviewed Krayin 2.2.8 copy";

                    break;
                }

                // Someone else already overrides this view (e.g. resources/views/vendor/admin/...): leave theirs.
                if (is_file("$base/$set/$file")) {
                    $view = 'admin::'.str_replace('/', '.', substr($file, 0, -strlen('.blade.php')));

                    if (realpath($finder->find($view)) !== realpath($path)) {
                        self::$sets[$set] = "$view is already overridden elsewhere";

                        break;
                    }
                }
            }

            if (self::$sets[$set] === 'active') {
                $apply[] = "$base/$set";
            } elseif ($set === 'frame') {
                self::$reason = self::$sets[$set];

                return;
            }
        }

        // prependNamespace puts each directory first, so add them in reverse to keep the declared order.
        foreach (array_reverse($apply) as $dir) {
            View::prependNamespace('admin', $dir);
        }

        $finder->flush();   // the lookups above are cached by the finder; forget them so ours are found

        self::$active = true;
        self::$reason = 'active';
    }

    /** @return array<string, string> */
    public static function sets(): array
    {
        return self::$sets;
    }

    /** Krayin's own admin views directory (packages/Webkul/Admin/src/Resources/views). */
    public static function upstreamRoot(): ?string
    {
        $entry = collect(Blade::getAnonymousComponentPaths())->firstWhere('prefix', 'admin');

        return $entry ? realpath(dirname($entry['path'])) ?: null : null;
    }

    public static function active(): bool
    {
        return self::$active === true;
    }

    public static function reason(): string
    {
        return self::$reason;
    }


    /**
     * Navigation groups for the signed-in user. Items come from Krayin's admin menu, which is already filtered by the
     * user's role permissions (Webkul\Core\Menu::getItems), so links, labels (incl. renames made in Configuration)
     * and active state match the CRM's own routes. On top of that, a link is only shown when Krayin's route guard
     * (Webkul\Admin\Http\Middleware\Bouncer) would let this user open it, so the menu never offers a page that
     * answers "unauthorized". Groups without a visible item are dropped.
     *
     * @return array<int, array{key:string,label:string,active:bool,links:array}>
     */
    public static function groups(): array
    {
        $items = menu()->getItems('admin')->keyBy(fn (MenuItem $item) => $item->getKey());

        $hints = (array) config('cored.shell.hints', []);
        $flat = (array) config('cored.shell.flat', []);

        $groups = [];
        $placed = [];

        foreach ((array) config('cored.shell.groups', []) as $key => $group) {
            $links = [];

            foreach ($group['items'] ?? [] as $itemKey) {
                if ($items->has($itemKey)) {
                    $placed[$itemKey] = true;

                    if ($link = self::link($items->get($itemKey), $hints, $flat)) {
                        $links[] = $link;
                    }
                }
            }

            if ($links) {
                $groups[] = self::group((string) $key, (string) ($group['label'] ?? ucfirst((string) $key)), $links);
            }
        }

        $rest = $items->reject(fn ($item, $itemKey) => isset($placed[$itemKey]));

        if ($rest->isNotEmpty()) {
            $links = $rest->map(fn (MenuItem $item) => self::link($item, $hints, $flat))->filter()->values()->all();

            if ($links) {
                $groups[] = self::group('more', 'More', $links);
            }
        }

        return $groups;
    }

    /** The link for the current page, if it is in the menu (shown in the capsule and the drawer header). */
    public static function current(array $groups): ?array
    {
        foreach ($groups as $group) {
            foreach ($group['links'] as $link) {
                if ($link['active']) {
                    return $link + ['group' => $group['label']];
                }
            }
        }

        return null;
    }

    private static function group(string $key, string $label, array $links): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'active' => collect($links)->contains('active', true),
            'links' => $links,
        ];
    }

    /**
     * Whether Krayin's route guard would admit the signed-in user to $url. Mirrors the exact-mapping branch of
     * Webkul\Admin\Http\Middleware\Bouncer::checkIfAuthorized (acl()->getRoles() maps a route to the permission it
     * needs; when several permissions share a route, the last one wins). Routes without an exact mapping are left to
     * the menu's own filtering.
     */
    private static function reachable(string $url): bool
    {
        static $roles = null;
        $roles ??= acl()->getRoles();

        try {
            $route = app('router')->getRoutes()->match(Request::create($url, 'GET'));
        } catch (\Throwable) {
            return true;
        }

        $name = $route->getName();

        return ! $name || ! isset($roles[$name]) || bouncer()->hasPermission($roles[$name]);
    }

    private static function link(MenuItem $item, array $hints, array $flat): ?array
    {
        $key = $item->getKey();

        $children = in_array($key, $flat, true)
            ? []
            : $item->getChildren()
                ->filter(fn (MenuItem $child) => self::reachable($child->getUrl()))
                ->map(fn (MenuItem $child) => [
                    'key' => $child->getKey(),
                    'name' => $child->getName(),
                    'url' => $child->getUrl(),
                    'active' => $child->isActive(),
                ])
                ->values()
                ->all();

        // A section whose own page is refused: point it at its first reachable sub-page, or hide it.
        $url = $item->getUrl();

        if (! self::reachable($url)) {
            if (! $children) {
                return null;
            }

            $url = $children[0]['url'];
        }

        return [
            'key' => $key,
            'name' => $item->getName(),
            'url' => $url,
            'icon' => $item->getIcon(),
            'hint' => (string) ($hints[$key] ?? ''),
            'active' => $item->isActive(),
            'children' => $children,
        ];
    }
}
