<?php

namespace App\Providers;

use View;
use Cache;
use Exception;
use Illuminate\Support\Facades\Log;
use Modules\Page\App\Models\Footer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\ServiceProvider;
use Modules\Category\Entities\Category;
use Modules\Page\App\Models\CustomPage;
use Modules\Blog\App\Models\BlogCategory;
use Modules\Currency\App\Models\Currency;
use Modules\Ecommerce\Entities\Cart;
use Modules\Language\App\Models\Language;
use Modules\Wishlist\App\Models\Wishlist;
use Modules\GlobalSetting\App\Models\GlobalSetting;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(\App\Services\CompanyFacts::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        try {
            $setting = Cache::rememberForever('setting', function () {
                $setting_data = GlobalSetting::get();

                $setting = array();

                foreach ($setting_data as $data_item) {
                    $setting[$data_item->key] = $data_item->value;
                }

                $setting = (object) $setting;

                return $setting;
            });


            $timezone_setting = Cache::get('setting');

            config(['app.timezone' => $timezone_setting->timezone ?? 'UTC']);
            date_default_timezone_set($timezone_setting->timezone ?? 'UTC');

            // Shared layout data is computed once per request. The '*' composer
            // fires for every view and partial; querying here each time ran
            // the same queries hundreds of times per page.
            $sharedViewData = null;

            View::composer('*', function ($view) use (&$sharedViewData) {
                if ($sharedViewData !== null) {
                    $view->with($sharedViewData);
                    return;
                }

                $general_setting = Cache::get('setting');

                $language_list = Language::where('status', 1)->get();
                $currency_list = Currency::where('status', 'active')->get();
                $custom_pages = CustomPage::where('status', 1)->get();

                $menu_categories = Category::where('status', 'enable')->latest()->get();
                $footer_blog_categories = BlogCategory::where('status', 1)->latest()->take(7)->get();

                $footer = Footer::first();

                $wishlist_array = [];

                if (Auth::guard('web')->check()) {
                    $user_d = Auth::guard('web')->id();

                    $wishlist_arrays = Wishlist::where('user_id', $user_d)->pluck('item_id');

                    foreach ($wishlist_arrays as $wishlist_item) {
                        $wishlist_array[] = $wishlist_item;
                    }
                }

                $user = auth()->guard('web')->user();

                if ($user) {
                    $cartCount = Cart::with('product')->where('user_id', $user->id)->count();
                } else {
                    $cartCount = Cart::with('product')->where('session_id', session()->getId())->count();
                }

                $sharedViewData = [
                    'general_setting' => $general_setting,
                    'language_list' => $language_list,
                    'currency_list' => $currency_list,
                    'footer' => $footer,
                    'custom_pages' => $custom_pages,
                    'menu_categories' => $menu_categories,
                    'footer_blog_categories' => $footer_blog_categories,
                    'wishlist_array' => $wishlist_array,
                    'cartCount' => $cartCount ?? 0,
                ];

                $view->with($sharedViewData);

                // Long-running console processes (queue workers) must not keep
                // one user's cart/wishlist for later jobs.
                if (app()->runningInConsole()) {
                    $sharedViewData = null;
                }
            });

            // Share theme data with all views
            if (app()->bound('theme')) {
                $theme = app('theme');
                $currentTheme = $theme->current();

                view()->share('currentTheme', $currentTheme);
                view()->share('themeInfo', $theme->loadThemeInfo($currentTheme));

                // Also share theme assets
                if ($currentTheme && $theme->exists($currentTheme)) {
                    $themeAssets = $theme->getAssets();
                    view()->share('themeAssets', $themeAssets);
                }
            }
        } catch (Exception $ex) {
            Log::info('AppServiceProvider : ' . $ex->getMessage());

            Artisan::call('optimize:clear');
        }
    }
}
