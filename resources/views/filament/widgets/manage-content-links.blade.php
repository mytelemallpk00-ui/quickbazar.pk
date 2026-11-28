@php
    use App\Models\User;
    use App\Support\AdminPermissions;

    /** @var User|null $adminUser */
    $adminUser = auth()->user();
    $can = fn (string $permission): bool => $adminUser instanceof User && $adminUser->canAccessAdminModule($permission);
@endphp
<x-filament-widgets::widget class="beautage-dashboard-mgmt-widget col-span-full">
    <div class="beautage-dash-panel">
        <header class="beautage-dash-panel-head">
            <div>
                <h3 class="beautage-dash-panel-title">Store tasks</h3>
                <p class="beautage-dash-panel-desc">The same pieces customers see on the shop.</p>
            </div>
        </header>

        <div class="beautage-dash-mgmt-grid">
            @if($can(AdminPermissions::CATALOG) || $can(AdminPermissions::CATEGORIES) || $can(AdminPermissions::BUNDLES))
            <div class="beautage-dash-link-group beautage-dash-link-group--cell">
                <h4 class="beautage-dash-link-group-title">
                    <x-filament::icon icon="heroicon-o-shopping-bag" class="h-4 w-4" />
                    Catalog
                </h4>
                <div class="beautage-admin-quicklinks">
                    @if($can(AdminPermissions::CATALOG))
                    <a href="{{ route('filament.admin.resources.products.index') }}" class="beautage-admin-quicklink">
                        <x-filament::icon icon="heroicon-o-shopping-bag" class="beautage-admin-quicklink-icon" />
                        <span class="beautage-admin-quicklink-title">Products</span>
                        <span class="beautage-admin-quicklink-desc">Price, photos, stock</span>
                    </a>
                    @endif
                    @if($can(AdminPermissions::CATEGORIES))
                    <a href="{{ route('filament.admin.resources.categories.index') }}" class="beautage-admin-quicklink">
                        <x-filament::icon icon="heroicon-o-tag" class="beautage-admin-quicklink-icon" />
                        <span class="beautage-admin-quicklink-title">Categories</span>
                        <span class="beautage-admin-quicklink-desc">Shop collections</span>
                    </a>
                    <a href="{{ route('filament.admin.pages.header-navigation') }}" class="beautage-admin-quicklink">
                        <x-filament::icon icon="heroicon-o-bars-3" class="beautage-admin-quicklink-icon" />
                        <span class="beautage-admin-quicklink-title">Header menu</span>
                        <span class="beautage-admin-quicklink-desc">Top navigation</span>
                    </a>
                    @endif
                    @if($can(AdminPermissions::BUNDLES))
                    <a href="{{ route('filament.admin.resources.product-bundles.index') }}" class="beautage-admin-quicklink">
                        <x-filament::icon icon="heroicon-o-squares-plus" class="beautage-admin-quicklink-icon" />
                        <span class="beautage-admin-quicklink-title">Bundle deals</span>
                        <span class="beautage-admin-quicklink-desc">Frequently bought together</span>
                    </a>
                    @endif
                </div>
            </div>
            @endif

            @if($can(AdminPermissions::ORDERS) || $can(AdminPermissions::REVIEWS) || $can(AdminPermissions::CONTENT))
            <div class="beautage-dash-link-group beautage-dash-link-group--cell">
                <h4 class="beautage-dash-link-group-title">
                    <x-filament::icon icon="heroicon-o-shopping-cart" class="h-4 w-4" />
                    Shop
                </h4>
                <div class="beautage-admin-quicklinks">
                    @if($can(AdminPermissions::ORDERS))
                    <a href="{{ route('filament.admin.resources.orders.index') }}" class="beautage-admin-quicklink">
                        <x-filament::icon icon="heroicon-o-shopping-cart" class="beautage-admin-quicklink-icon" />
                        <span class="beautage-admin-quicklink-title">Orders</span>
                        <span class="beautage-admin-quicklink-desc">Cash on delivery</span>
                    </a>
                    @endif
                    @if($can(AdminPermissions::REVIEWS))
                    <a href="{{ route('filament.admin.resources.product-reviews.index') }}" class="beautage-admin-quicklink">
                        <x-filament::icon icon="heroicon-o-star" class="beautage-admin-quicklink-icon" />
                        <span class="beautage-admin-quicklink-title">Reviews</span>
                        <span class="beautage-admin-quicklink-desc">Product ratings</span>
                    </a>
                    @endif
                    @if($can(AdminPermissions::CONTENT))
                    <a href="{{ route('filament.admin.resources.blog-posts.index') }}" class="beautage-admin-quicklink">
                        <x-filament::icon icon="heroicon-o-newspaper" class="beautage-admin-quicklink-icon" />
                        <span class="beautage-admin-quicklink-title">Blog</span>
                        <span class="beautage-admin-quicklink-desc">Journal on the homepage</span>
                    </a>
                    @endif
                </div>
            </div>
            @endif

            @if($can(AdminPermissions::SETTINGS))
            <div class="beautage-dash-link-group beautage-dash-link-group--cell">
                <h4 class="beautage-dash-link-group-title">
                    <x-filament::icon icon="heroicon-o-cog-6-tooth" class="h-4 w-4" />
                    Site
                </h4>
                <div class="beautage-admin-quicklinks">
                    <a href="{{ route('filament.admin.pages.homepage-settings') }}" class="beautage-admin-quicklink">
                        <x-filament::icon icon="heroicon-o-photo" class="beautage-admin-quicklink-icon" />
                        <span class="beautage-admin-quicklink-title">Homepage banners</span>
                        <span class="beautage-admin-quicklink-desc">1600 × 560 px slider</span>
                    </a>
                    <a href="{{ route('filament.admin.pages.theme-settings') }}" class="beautage-admin-quicklink">
                        <x-filament::icon icon="heroicon-o-paint-brush" class="beautage-admin-quicklink-icon" />
                        <span class="beautage-admin-quicklink-title">Theme &amp; site</span>
                        <span class="beautage-admin-quicklink-desc">Logo, colors, contact</span>
                    </a>
                    <a href="{{ route('filament.admin.pages.checkout-settings') }}" class="beautage-admin-quicklink">
                        <x-filament::icon icon="heroicon-o-truck" class="beautage-admin-quicklink-icon" />
                        <span class="beautage-admin-quicklink-title">Checkout</span>
                        <span class="beautage-admin-quicklink-desc">Delivery charges</span>
                    </a>
                </div>
            </div>
            @endif
        </div>
    </div>
</x-filament-widgets::widget>
