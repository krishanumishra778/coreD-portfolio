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
 * prepend one directory to the `admin` namespace that holds a single file, components/layouts/index.blade.php, so
 * that frame is ours and every other admin view still resolves to Krayin's own file.
 * No upstream file is edited. The header reuses Krayin's own mega search (Ctrl+K), quick create, notifications and
 * dropdown components unchanged.
 *
 * Safety: the override is only registered when the two upstream files it replaces are byte-identical to the reviewed
 * Krayin 2.2.8 copies. After a Krayin upgrade that changes them, the CRM falls back to the stock frame by itself.
 */
class AdminShell
{
    /** md5 of the Krayin 2.2.8 files (under Admin/src/Resources/views/components/layouts) that the shell replaces. */
    public const REVIEWED = [
        'index.blade.php' => '7c2dc11ea5e4c7c215bd5a862dc039c2',
        'header/index.blade.php' => '85d0fc5b39b6fbfe69182c27e776aca3',
    ];

    private static ?bool $active = null;

    private static string $reason = 'not registered';

    /** Called once all providers have booted (Krayin's component path must already exist). */
    public static function register(): void
    {
        self::$active = false;

        if (! config('cored.shell.enabled', true)) {
            self::$reason = 'disabled by CORED_SHELL=false';

            return;
        }

        $entry = collect(Blade::getAnonymousComponentPaths())->firstWhere('prefix', 'admin');

        if (! $entry) {
            self::$reason = "Krayin's admin component path is not registered";

            return;
        }

        foreach (self::REVIEWED as $file => $md5) {
            $path = $entry['path'].'/layouts/'.$file;

            if (! is_file($path) || md5_file($path) !== $md5) {
                self::$reason = "upstream layouts/$file differs from the reviewed Krayin 2.2.8 copy";

                return;
            }
        }

        // Someone already overrides the frame (e.g. resources/views/vendor/admin/...): leave theirs in place.
        $resolved = realpath(View::getFinder()->find('admin::components.layouts.index'));

        if ($resolved !== realpath($entry['path'].'/layouts/index.blade.php')) {
            self::$reason = 'admin::components.layouts.index is already overridden by '.basename(dirname($resolved, 3));

            return;
        }

        View::prependNamespace('admin', dirname(__DIR__).'/Resources/views/shell/override');
        View::getFinder()->flush();   // the lookup above is cached by the finder; forget it so ours is found

        self::$active = true;
        self::$reason = 'active';
    }

    public static function active(): bool
    {
        return self::$active === true;
    }

    public static function reason(): string
    {
        return self::$reason;
    }

    /** Upstream component directory (for the audit command). */
    public static function upstreamPath(): ?string
    {
        return collect(Blade::getAnonymousComponentPaths())->firstWhere('prefix', 'admin')['path'] ?? null;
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
