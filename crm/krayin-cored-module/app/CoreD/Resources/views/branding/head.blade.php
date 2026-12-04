@php
    $brandName = config('cored.brand.name', 'CoreDhristi');
    $brandDir = app_path('CoreD/Resources/brand').'/';
    $v = substr(md5((string) @md5_file($brandDir.'cored-crm.css').(string) @md5_file($brandDir.'mark.svg')), 0, 8);
@endphp
<link rel="stylesheet" href="{{ url('cored/brand/cored-crm.css') }}?v={{ $v }}">
@if (\App\CoreD\Services\AdminShell::active())
    <link rel="stylesheet" href="{{ url('cored/brand/cored-shell.css') }}?v={{ substr((string) @md5_file($brandDir.'cored-shell.css'), 0, 8) }}">
    <link rel="stylesheet" href="{{ url('cored/brand/cored-ui.css') }}?v={{ substr((string) @md5_file($brandDir.'cored-ui.css'), 0, 8) }}">
    {{-- Datagrid: mark lists whose first data column is the ID so cored-ui.css can keep that column narrow. --}}
    <script>
        (() => {
            let queued = 0;
            const mark = () => {
                queued = 0;
                document.querySelectorAll('.table-responsive').forEach((t) => {
                    const head = t.querySelector('.row.grid');
                    const cells = head ? head.children : [];
                    const isId = cells.length > 2 && cells[0].querySelector('label') && /^\s*id\s*$/i.test(cells[1].textContent || '');
                    t.classList.toggle('cd-has-id', !! isId);
                });
            };
            // Header: Krayin's quick-create button has no accessible name and the bell is a bare <span>;
            // name them and make the bell reachable and operable from the keyboard.
            const a11y = () => {
                const q = document.querySelector('.cd-quick button:not([aria-label])');
                if (q) { q.setAttribute('aria-label', 'Quick create'); }
                const bell = document.querySelector('.cd-bell .icon-notification:not([data-cd-a11y])');
                if (bell) {
                    bell.setAttribute('data-cd-a11y', '1'); bell.setAttribute('role', 'button'); bell.setAttribute('tabindex', '0');
                    bell.setAttribute('aria-label', 'Notifications');
                    bell.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); bell.click(); } });
                }
            };
            const run = () => { mark(); a11y(); };
            new MutationObserver(() => { if (! queued) { queued = requestAnimationFrame(run); } })
                .observe(document.documentElement, { childList: true, subtree: true });
        })();
    </script>
@endif
<link rel="icon" type="image/svg+xml" href="{{ url('cored/brand/favicon.svg') }}?v={{ $v }}">
<link rel="icon" type="image/png" sizes="32x32" href="{{ url('cored/brand/favicon-32.png') }}?v={{ $v }}">
<link rel="shortcut icon" href="{{ url('cored/brand/favicon.ico') }}?v={{ $v }}">
<script>
    (function () {
        var name = @json($brandName);
        try {
            document.querySelectorAll('link[rel~="icon"], link[rel="shortcut icon"]').forEach(function (l) {
                if ((l.getAttribute('href') || '').indexOf('/cored/brand/') === -1) { l.parentNode.removeChild(l); }
            });
            var t = document.title || '';
            if (t.indexOf(name) === -1) { document.title = t ? t + ' | ' + name : name; }
        } catch (e) { /* branding is cosmetic; never block the page */ }
    })();
</script>
