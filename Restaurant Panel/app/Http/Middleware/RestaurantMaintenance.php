<?php

namespace App\Http\Middleware;

use Closure;
use Kreait\Firebase\Factory;
use Illuminate\Support\Facades\Log;

class RestaurantMaintenance
{
    public function handle($request, Closure $next)
    {
        // Routes that should ALWAYS be accessible even during maintenance
        $allowedRoutes = [
            'maintenance',
            'maintenance.page',
            'register',
            'signup',
            'login',
            'logout',
            'register.phone',
            'forgot-password',
            'password.reset',
            'password.email',
            'password.request',
            'password.update',
            'setToken',
            'newRegister',
            'checkEmail'
        ];
        
        $currentRoute = $request->route() ? $request->route()->getName() : '';
        $currentPath = $request->path();
        
        // Always allow maintenance page
        if ($currentPath === 'maintenance' || $currentRoute === 'maintenance.page') {
            return $next($request);
        }
        
        // Allow signup/register related routes
        foreach ($allowedRoutes as $route) {
            if ($currentRoute === $route || 
                $currentPath === $route || 
                strpos($currentPath, $route) !== false ||
                strpos($currentRoute, $route) !== false) {
                Log::info('Allowed route during maintenance check', ['route' => $currentRoute, 'path' => $currentPath]);
                return $next($request);
            }
        }

        // Check if maintenance mode is ON
        if ($this->isMaintenanceActive()) {
            return redirect('/maintenance');
        }

        return $next($request);
    }

    private function isMaintenanceActive()
    {
        try {
            $factory = (new Factory)
                ->withServiceAccount(base_path(env('FIREBASE_CREDENTIALS', 'firebase-credentials.json')));
            
            $firestore = $factory->createFirestore();
            $database = $firestore->database();
            
            $doc = $database->collection('settings')->document('appConfig')->snapshot();
            
            if (!$doc->exists()) {
                return false;
            }

            $data = $doc->data();
            
            // Check if maintenance mode is ON for restaurant web
            return (
                isset($data['maintenance_mode']) && $data['maintenance_mode'] === true &&
                isset($data['Restaurant_web']) && $data['Restaurant_web'] === true
            );
            
        } catch (\Exception $e) {
            Log::error('Maintenance check failed: ' . $e->getMessage());
            return false;
        }
    }
}