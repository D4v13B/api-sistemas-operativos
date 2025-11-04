<?php

namespace App\Providers;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Spatie\Prometheus\Facades\Prometheus;

class DatabaseMetricsServiceProvider extends ServiceProvider
{
    public function boot()
    {
        DB::listen(function (QueryExecuted $query) {
            $type = explode(' ', $query->sql)[0];
            
            // Incrementar contador de consultas
            Prometheus::getCounter('db_queries_total')
                ->label($query->connectionName, strtolower($type))
                ->inc();

            // Registrar duración de la consulta
            Prometheus::getHistogram('db_query_duration_seconds')
                ->label($query->connectionName)
                ->observe($query->time / 1000); // Convertir milisegundos a segundos
        });
    }
}