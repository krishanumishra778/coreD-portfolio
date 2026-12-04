<x-admin::layouts>
    <x-slot:title>Cloud Partners</x-slot>

    <div class="cd-page">
        <header class="cd-page-head">
            <div>
                <p class="cd-eyebrow">Website content</p>
                <h1 class="cd-h1">Cloud partners</h1>
                <p class="cd-sub">Partners shown on the CoreDhristi website. Demo partners are for previews only and never appear publicly.</p>
            </div>
            <a href="{{ route('admin.cored.partners.create') }}" class="primary-button">Add partner</a>
        </header>

        @if (session('success'))<div class="cd-alert cd-alert-ok" role="status">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="cd-alert cd-alert-err" role="alert">{{ $errors->first() }}</div>@endif

        <section aria-label="Partners">
            @if ($partners->isEmpty())
                <div class="cd-blank cd-table-wrap">
                    <strong>No partners yet</strong>
                    <p>Add a partner to create its website page. It stays a draft until you publish it.</p>
                </div>
            @else
                <div class="cd-table-wrap" role="region" aria-label="Partners" tabindex="0">
                    <table class="cd-table cd-table-stack">
                        <thead><tr><th scope="col">Name</th><th scope="col">Page slug</th><th scope="col">Status</th><th scope="col">Data</th><th scope="col"><span class="cd-sr">Actions</span></th></tr></thead>
                        <tbody>
                            @foreach ($partners as $p)
                                <tr>
                                    <td data-label="Name">
                                        <span class="cd-partner">
                                            @if ($p->logo_path)
                                                <img class="cd-partner-logo" src="{{ route('admin.cored.partners.logo', $p->id) }}" alt="" width="48" height="32" loading="lazy">
                                            @endif
                                            <strong>{{ $p->name }}</strong>
                                        </span>
                                    </td>
                                    <td data-label="Page slug" class="cd-mono">{{ $p->slug }}</td>
                                    <td data-label="Status"><span class="cd-badge {{ $p->status === 'published' ? 'is-ok' : 'is-plain' }}">{{ ucfirst($p->status) }}</span></td>
                                    <td data-label="Data">@if ($p->is_demo)<span class="cd-badge is-new">Demo</span> <span class="cd-muted-i">preview only</span>@else Real @endif</td>
                                    <td class="cd-td-action">
                                        <div class="cd-row-actions">
                                            <a class="secondary-button" href="{{ route('admin.cored.partners.edit', $p->id) }}">Edit</a>
                                            <form method="POST" action="{{ route('admin.cored.partners.publish', $p->id) }}">@csrf
                                                <button class="secondary-button" type="submit">{{ $p->status === 'published' ? 'Unpublish' : 'Publish' }}</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.cored.partners.destroy', $p->id) }}" onsubmit="return confirm(@js('Delete '.$p->name.' permanently? This cannot be undone.'));">@csrf @method('DELETE')
                                                <button class="cd-btn-danger" type="submit" @disabled($p->status === 'published') title="{{ $p->status === 'published' ? 'Unpublish before deleting' : 'Delete permanently' }}">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-admin::layouts>
