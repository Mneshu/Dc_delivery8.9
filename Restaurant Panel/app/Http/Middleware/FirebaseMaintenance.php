<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use App\Helpers\FirestoreHelper;

class FirebaseMaintenance
{
    public function handle(Request $request, Closure $next)
    {
        // Locale handling (keep)
        $locale = Session::get('locale', config('app.locale'));
        App::setLocale($locale);

        // ✅ NEW SINGLE SOURCE OF TRUTH
        $config = FirestoreHelper::getDocument('settings/appConfig');

        if (!empty($config)) {

            // Restaurant Web
            if (
                isset($config['maintenance_restaurant']) &&
                $config['maintenance_restaurant'] === true
            ) {
                return response()->view('maintenance', [], 503);
            }

            // (later) Driver / Customer handled same way
        }

        return $next($request);
    }
}
