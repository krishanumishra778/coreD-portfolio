<x-admin::layouts>
    <x-slot:title>{{ $partner->exists ? 'Edit' : 'Add' }} partner</x-slot>

    <div class="cd-page">
        <header class="cd-page-head">
            <div>
                <p class="cd-eyebrow"><a class="cd-link" href="{{ route('admin.cored.partners.index') }}">Cloud partners</a></p>
                <h1 class="cd-h1">{{ $partner->exists ? 'Edit '.$partner->name : 'Add partner' }}</h1>
                <p class="cd-sub">{{ $partner->exists ? 'Changes to a published partner show on the website straight away.' : 'New partners are saved as drafts. Publish from the partner list.' }}</p>
            </div>
        </header>

        @if ($errors->any())
            <div class="cd-alert cd-alert-err" role="alert"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif

        <form method="POST" enctype="multipart/form-data" class="cd-card cd-form"
              action="{{ $partner->exists ? route('admin.cored.partners.update', $partner->id) : route('admin.cored.partners.store') }}">
            @csrf
            @if ($partner->exists) @method('PUT') @endif
            @php $f = fn ($k, $d = "") => old($k, $partner->{$k} ?? $d); @endphp
            <label>Cloud provider name <input class="cd-input" name="name" value="{{ $f('name') }}" required maxlength="120"></label>
            <label>Page URL slug <input class="cd-input" name="slug" value="{{ $f('slug') }}" maxlength="80" placeholder="Generated from the provider name"></label>
            <fieldset class="cd-fieldset">
                <legend class="px-1">Provider logo</legend>
                @if ($partner->logo_path)
                    <img class="cd-partner-logo cd-partner-logo-lg" src="{{ route('admin.cored.partners.logo', $partner->id) }}" alt="Current logo for {{ $partner->name }}" width="144" height="56">
                    <label class="cd-check"><input type="checkbox" name="remove_logo" value="1" @checked(old('remove_logo'))> Remove current logo</label>
                @endif
                <label for="partner-logo">{{ $partner->logo_path ? 'Upload a replacement' : 'Upload logo' }}</label>
                <input class="cd-input" type="file" id="partner-logo" name="logo" accept="image/png,image/jpeg,image/webp" aria-describedby="partner-logo-help">
                <p id="partner-logo-help" class="cd-muted">PNG, JPG or WebP, up to 2 MB and 2400 × 2400 pixels.</p>
            </fieldset>
            <label>Tagline <input class="cd-input" name="tagline" value="{{ $f('tagline') }}" maxlength="255"></label>
            <label>Provider description <textarea class="cd-input" name="summary" rows="4" maxlength="4000" placeholder="Describe the provider and the workloads it suits.">{{ $f('summary') }}</textarea></label>
            <label>Website URL (https) <input class="cd-input" name="website_url" value="{{ $f('website_url') }}"></label>
            <label>Affiliate URL (https; leave empty until confirmed) <input class="cd-input" name="affiliate_url" value="{{ $f('affiliate_url') }}"></label>
            <label>Tags (comma separated) <input class="cd-input" name="tags" value="{{ old('tags', implode(', ', $partner->tags ?? [])) }}"></label>
            <label>Sort order <input class="cd-input" name="sort_order" type="number" value="{{ $f('sort_order', 100) }}"></label>
            @php
                $d = $partner->details ?? [];
                $lineText = fn ($key) => old($key, implode("\n", $d[$key] ?? []));
                $reviewText = old('reviews', collect($d['reviews'] ?? [])->map(fn ($r) => implode(' | ', [$r['author'] ?? '', $r['role'] ?? '', $r['rating'] ?? '', $r['text'] ?? '']))->implode("\n"));
                $advanced = collect($d)->except(['pros', 'cons', 'reviews'])->all();
            @endphp
            <label>Pros <small>(one per line, max 12)</small>
                <textarea class="cd-input" name="pros" rows="5" placeholder="Predictable pricing&#10;Strong GPU availability">{{ $lineText('pros') }}</textarea></label>
            <label>Cons <small>(one per line, max 12)</small>
                <textarea class="cd-input" name="cons" rows="5" placeholder="Smaller support team&#10;Fewer regions">{{ $lineText('cons') }}</textarea></label>
            <label>Reviews <small>(one per line, max 10: Name | Role or company | Rating 1-5 (optional) | Review text). Add only real reviews you can attribute.</small>
                <textarea class="cd-input" name="reviews" rows="6" placeholder="Asha Rao | CTO, Acme | 5 | Moved our inference workloads here and cut costs.">{{ $reviewText }}</textarea></label>
            <label>Advanced details JSON <small>(optional: best_for, highlights[3 short bullets], capabilities[{title,body}], steps, metrics[{label,value,verified}], offer{title,body,code,cta,verified}, evidence{title,body,source_url,checked_on,verified}. Offer, evidence and metrics appear on the website only when verified is true.)</small>
                <textarea class="cd-input cd-mono" name="details_json" rows="8">{{ old('details_json', $advanced ? json_encode($advanced, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '') }}</textarea></label>
            <label class="cd-check"><input type="hidden" name="is_demo" value="0"><input type="checkbox" name="is_demo" value="1" @checked($f('is_demo'))> Demo data <small>(preview only: never shown on the public website)</small></label>
            <div class="cd-form-actions"><button class="primary-button" type="submit">{{ $partner->exists ? 'Save changes' : 'Save draft' }}</button>
                <a class="secondary-button" href="{{ route('admin.cored.partners.index') }}">Cancel</a></div>
        </form>
    </div>
</x-admin::layouts>
