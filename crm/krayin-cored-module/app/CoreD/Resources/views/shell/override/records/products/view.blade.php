{{--
    CoreD override of admin::products.view (Krayin 2.2.8, md5-guarded in AdminShell::OVERRIDES['records']).

    Same includes, components and render events as upstream. SKU, price and stock (in stock / allocated / on hand
    across warehouses) sit in the record header with the note and file actions; the activity tabs (including
    Inventories) are the main column and the editable attributes sit in a side column.
--}}
@php
    $cdInv = $product->inventories();
    $cdInStock = (int) (clone $cdInv)->sum('in_stock');
    $cdAllocated = (int) (clone $cdInv)->sum('allocated');
    $cdOnHand = $cdInStock - $cdAllocated;
    $cdWarehouses = (clone $cdInv)->distinct('warehouse_id')->count('warehouse_id');
@endphp

<x-admin::layouts>
    <x-slot:title>
        {{ strip_tags($product->name) }}
    </x-slot>

    {!! view_render_event('admin.products.view.left.before', ['product' => $product]) !!}

    <header class="cd-rec-head" aria-labelledby="cd-product-title">
        <div class="cd-rec-top">
            <div class="cd-rec-id">
                <x-admin::breadcrumbs name="products.view" :entity="$product" />

                {!! view_render_event('admin.products.view.left.title.before', ['product' => $product]) !!}

                <h1 class="cd-rec-title" id="cd-product-title">{{ $product->name }}</h1>

                {!! view_render_event('admin.products.view.left.title.after', ['product' => $product]) !!}
            </div>

            <div class="cd-rec-actions">
                {!! view_render_event('admin.products.view.left.activity_actions.before', ['product' => $product]) !!}
                {!! view_render_event('admin.products.view.left.activity_actions.note.before', ['product' => $product]) !!}

                <x-admin::activities.actions.note :entity="$product" entity-control-name="product_id" />

                {!! view_render_event('admin.products.view.left.activity_actions.note.after', ['product' => $product]) !!}
                {!! view_render_event('admin.products.view.left.activity_actions.file.before', ['product' => $product]) !!}

                <x-admin::activities.actions.file :entity="$product" entity-control-name="product_id" />

                {!! view_render_event('admin.products.view.left.activity_actions.file.after', ['product' => $product]) !!}
                {!! view_render_event('admin.products.view.left.activity_actions.after', ['product' => $product]) !!}

                @if (bouncer()->hasPermission('products.edit'))
                    <a href="{{ route('admin.products.edit', $product->id) }}" class="secondary-button cd-rec-edit">
                        <span class="icon-edit text-xl" aria-hidden="true"></span>
                        Edit product
                    </a>
                @endif
            </div>
        </div>

        <dl class="cd-facts cd-facts--flow" aria-label="Product summary">
            <div>
                {!! view_render_event('admin.products.view.left.sku.before', ['product' => $product]) !!}
                <dt>@lang('admin::app.products.view.sku')</dt>
                <dd class="cd-mono">{{ $product->sku }}</dd>
                {!! view_render_event('admin.products.view.left.sku.after', ['product' => $product]) !!}
            </div>
            <div>
                <dt>Price</dt>
                <dd class="cd-num">{{ $product->price !== null ? core()->formatBasePrice($product->price) : '—' }}</dd>
            </div>
            @if ($cdWarehouses === 0)
                <div>
                    <dt>Quantity</dt>
                    <dd>
                        <span class="cd-num">{{ number_format((int) $product->quantity) }}</span>
                        <span class="cd-muted-i">no warehouse stock</span>
                    </dd>
                </div>
            @else
                <div>
                    <dt>In stock</dt>
                    <dd class="cd-num">{{ number_format($cdInStock) }}</dd>
                </div>
                <div>
                    <dt>Allocated</dt>
                    <dd class="cd-num">{{ number_format($cdAllocated) }}</dd>
                </div>
                <div>
                    <dt>On hand</dt>
                    <dd>
                        <span class="cd-num">{{ number_format($cdOnHand) }}</span>
                        @if ($cdOnHand <= 0)
                            <span class="cd-badge is-err is-plain">Out of stock</span>
                        @endif
                    </dd>
                </div>
            @endif
            <div>
                <dt>Warehouses</dt>
                <dd class="cd-num">{{ $cdWarehouses }}</dd>
            </div>
        </dl>

        <div class="cd-rec-tags">
            {!! view_render_event('admin.products.view.left.tags.before', ['product' => $product]) !!}

            <x-admin::tags
                :attach-endpoint="route('admin.products.tags.attach', $product->id)"
                :detach-endpoint="route('admin.products.tags.detach', $product->id)"
                :added-tags="$product->tags"
            />

            {!! view_render_event('admin.products.view.left.tags.after', ['product' => $product]) !!}
        </div>
    </header>

    {!! view_render_event('admin.products.view.left.after', ['product' => $product]) !!}
    {!! view_render_event('admin.products.view.right.before', ['product' => $product]) !!}

    <div class="cd-rec-body">
        <div class="cd-rec-main">
            {!! view_render_event('admin.products.view.right.activities.before', ['product' => $product]) !!}

            <x-admin::activities
                :endpoint="route('admin.products.activities.index', $product->id)"
                :types="[
                    ['name' => 'all', 'label' => trans('admin::app.products.view.all')],
                    ['name' => 'note', 'label' => trans('admin::app.products.view.notes')],
                    ['name' => 'file', 'label' => trans('admin::app.products.view.files')],
                    ['name' => 'system', 'label' => trans('admin::app.products.view.change-logs')],
                ]"
                :extra-types="[
                    ['name' => 'inventory', 'label' => trans('admin::app.products.view.inventories')],
                ]"
            >
                <x-slot:inventory>
                    @include('admin::products.view.inventory')
                </x-slot>
            </x-admin::activities>

            {!! view_render_event('admin.products.view.right.activities.after', ['product' => $product]) !!}
        </div>

        <aside class="cd-rec-side" aria-label="Product details">
            @include ('admin::products.view.attributes')
        </aside>
    </div>

    {!! view_render_event('admin.products.view.right.after', ['product' => $product]) !!}
</x-admin::layouts>
