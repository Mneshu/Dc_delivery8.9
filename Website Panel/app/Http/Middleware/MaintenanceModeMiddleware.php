<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Foundation\MaintenanceMode;
use Illuminate\Http\Request;

class MaintenanceModeMiddleware
{
    public function handle(Request $request, Closure $next)
    {
     $firestore = Firebase::firestore();
     $doc = $firestore-> collection('settings')->document('appConfig')->snapshot();

     if($doc->exists()&& $doc ->get('Maintenance_mode')){

        return response()-view('maintenance',['message'=> $doc-get('maintenance_message')]);
     }

        return $next($request);
    }
}
