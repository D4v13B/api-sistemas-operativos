<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Spatie\Prometheus\Facades\Prometheus;

class PrometheusMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $start = microtime(true);
        
        $response = $next($request);
        
        $duration = microtime(true) - $start;
        $route = $request->route() ? $request->route()->getName() ?? $request->path() : 'unknown';
        $method = $request->method();
        $statusCode = $response->getStatusCode();

        // Incrementar contador de solicitudes
        Prometheus::getCounter('http_requests_total')
            ->label($method, $route, $statusCode)
            ->inc();

        // Registrar tiempo de respuesta
        Prometheus::getHistogram('http_request_duration_seconds')
            ->label($method, $route)
            ->observe($duration);

        return $response;
    }
}