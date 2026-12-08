<?php

namespace App\CoreD\Console;

use App\CoreD\Services\AdminShell;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Webkul\User\Models\User;

/**
 * Read-only check of the CRM navigation shell, per user and role, through the real HTTP kernel.
 *
 * For each active user (or --user=ID): signs the user in for this process only (no password, no session written to
 * disk), builds the navigation the shell would show, then requests the key pages and every navigation link:
 *   - a page that is in the user's navigation must answer 200 and render the shell (CoreD header, no Krayin sidebar);
 *   - a page that is not in the user's navigation must be refused by Krayin's permission check (not 200);
 *   - every link in the navigation must answer 200 (or a redirect for Krayin's own redirecting index pages).
 * Output carries user ids and role names only.
 */
class ShellAuditCommand extends Command
{
    protected $signature = 'cored:shell-audit {--user=* : user ids (default: every active user)} {--links : also request every navigation link}';

    protected $description = 'Check the CRM top navigation per user and role (pages, links, permissions).';

    private int $failures = 0;

    public function handle(): int
    {
        $this->line('shell: '.(AdminShell::active() ? 'active' : 'inactive').' ('.AdminShell::reason().')');

        $root = AdminShell::upstreamRoot();

        foreach (AdminShell::OVERRIDES as $set => $files) {
            foreach ($files as $file => $md5) {
                $path = $root ? $root.'/'.$file : null;
                $actual = $path && is_file($path) ? md5_file($path) : 'missing';
                $this->check("[$set] upstream $file matches reviewed Krayin 2.2.8 copy", $actual === $md5, $actual);
            }

            $this->line("  set $set: ".(AdminShell::sets()[$set] ?? 'not evaluated'));
        }

        // Requests below never persist a session.
        config(['session.driver' => 'array']);

        // On shared hosting the web server serves assets from a web root (e.g. ../public_html) that index.php points
        // Laravel at; the console kernel still uses base_path('public'), so pages would fail on the Vite manifest.
        $this->usePublicPathOfWebRoot();

        $users = User::query()
            ->with('role')
            ->when($this->option('user'), fn ($q, $ids) => $q->whereIn('id', $ids), fn ($q) => $q->where('status', 1))
            ->orderBy('id')
            ->get();

        $pages = [
            'dashboard' => route('admin.dashboard.index'),
            'requirements' => route('admin.cored.requirements.index'),
            'leads' => route('admin.leads.index'),
            'mail' => route('admin.mail.index', ['route' => 'inbox']),
        ];

        foreach ($users as $user) {
            $this->line('');
            $this->line(sprintf('user #%d role="%s" permission_type=%s', $user->id, $user->role?->name ?? '-', $user->role?->permission_type ?? '-'));

            $this->signIn($user);

            $groups = AdminShell::groups();
            $navKeys = [];

            foreach ($groups as $group) {
                $keys = [];

                foreach ($group['links'] as $link) {
                    $navKeys[$link['key']] = $link['url'];
                    $keys[] = $link['key'].($link['children'] ? '('.implode(',', array_map(fn ($c) => substr(strrchr('.'.$c['key'], '.'), 1), $link['children'])).')' : '');
                }

                $this->line('  nav '.$group['label'].': '.implode(', ', $keys));
            }

            foreach ($pages as $key => $url) {
                [$status, $html] = $this->get($url, $user);
                $inNav = isset($navKeys[$key]);

                if ($inNav) {
                    $shell = str_contains($html, 'id="cd-header"') && str_contains($html, 'v-cored-nav-template');
                    $sidebar = str_contains($html, 'id="admin-sidebar"');
                    $current = (bool) preg_match('/data-cd-link="'.preg_quote($key, '/').'"[^>]*aria-current="page"/', $html);
                    $links = preg_match_all('/class="cd-mega-link /', $html);

                    $this->check("  page $key: 200, shell header, no sidebar, marked current", $status === 200 && $shell && ! $sidebar && $current,
                        "status=$status shell=".($shell ? 'yes' : 'no').' sidebar='.($sidebar ? 'yes' : 'no').' current='.($current ? 'yes' : 'no')." nav_links=$links");
                } else {
                    $this->check("  page $key: hidden from nav and refused", $status !== 200, "status=$status");
                }
            }

            if ($this->option('links')) {
                foreach ($groups as $group) {
                    foreach ($group['links'] as $link) {
                        foreach ([$link, ...$link['children']] as $target) {
                            [$status] = $this->get($target['url'], $user);
                            $this->check("  link {$target['key']}", in_array($status, [200, 302], true), "status=$status");
                        }
                    }
                }
            }
        }

        auth()->guard('user')->logout();

        $this->line('');
        $this->line($this->failures ? "SHELL AUDIT FAILED ({$this->failures})" : 'SHELL AUDIT PASSED');

        return $this->failures ? self::FAILURE : self::SUCCESS;
    }

    private function signIn(User $user): void
    {
        auth()->shouldUse('user');
        auth()->guard('user')->setUser($user);
    }

    private function usePublicPathOfWebRoot(): void
    {
        $manifest = 'admin/build/manifest.json';

        if (is_file(public_path($manifest))) {
            return;
        }

        foreach ([dirname(base_path()).'/public_html', base_path('public_html')] as $candidate) {
            if (is_file($candidate.'/'.$manifest)) {
                app()->usePublicPath($candidate);
                $this->line('  public path: '.basename($candidate).' (web root; '.$manifest.' is not under public/)');

                return;
            }
        }
    }

    /** @return array{0:int,1:string} */
    private function get(string $url, User $user): array
    {
        $this->signIn($user);

        $request = Request::create($url, 'GET', [], [], [], ['HTTP_ACCEPT' => 'text/html', 'REMOTE_ADDR' => '127.0.0.1']);
        $kernel = app(Kernel::class);

        try {
            $response = $kernel->handle($request);
            $kernel->terminate($request, $response);

            if ($response->getStatusCode() >= 500 && ($response->exception ?? null)) {
                $this->line('  error: '.class_basename($response->exception).': '.mb_strimwidth($response->exception->getMessage(), 0, 160, '…'));
            }

            return [$response->getStatusCode(), (string) $response->getContent()];
        } catch (\Throwable $e) {
            $this->line('  error: '.class_basename($e).': '.mb_strimwidth($e->getMessage(), 0, 160, '…'));

            return [500, $e->getMessage()];
        } finally {
            // The kernel resolves a fresh request per call; keep the user for the next one.
            $this->signIn($user);
        }
    }

    private function check(string $name, bool $ok, string $extra = ''): void
    {
        $this->line(($ok ? 'PASS ' : 'FAIL ').$name.($extra !== '' ? " ($extra)" : ''));
        $ok || $this->failures++;
    }
}
