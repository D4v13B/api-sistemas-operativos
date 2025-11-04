<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Spatie\Prometheus\Collectors\Horizon\CurrentMasterSupervisorCollector;
use Spatie\Prometheus\Collectors\Horizon\CurrentProcessesPerQueueCollector;
use Spatie\Prometheus\Collectors\Horizon\CurrentWorkloadCollector;
use Spatie\Prometheus\Collectors\Horizon\FailedJobsPerHourCollector;
use Spatie\Prometheus\Collectors\Horizon\HorizonStatusCollector;
use Spatie\Prometheus\Collectors\Horizon\JobsPerMinuteCollector;
use Spatie\Prometheus\Collectors\Horizon\RecentJobsCollector;
use Spatie\Prometheus\Collectors\Queue\QueueDelayedJobsCollector;
use Spatie\Prometheus\Collectors\Queue\QueueOldestPendingJobCollector;
use Spatie\Prometheus\Collectors\Queue\QueuePendingJobsCollector;
use Spatie\Prometheus\Collectors\Queue\QueueReservedJobsCollector;
use Spatie\Prometheus\Collectors\Queue\QueueSizeCollector;
use Spatie\Prometheus\Facades\Prometheus;

class PrometheusServiceProvider extends ServiceProvider
{
    public function register()
    {
        // Contador de solicitudes HTTP por ruta
        Prometheus::addCounter('http_requests_total')
            ->helpText('Total de solicitudes HTTP')
            ->labels(['method', 'route', 'status_code']);

        // Histograma para tiempos de respuesta
        Prometheus::addHistogram('http_request_duration_seconds')
            ->helpText('Tiempo de respuesta HTTP en segundos')
            ->labels(['method', 'route'])
            ->buckets([0.1, 0.3, 0.5, 0.7, 1, 2, 3, 5, 7, 10]);

        // Contador de consultas a la base de datos
        Prometheus::addCounter('db_queries_total')
            ->helpText('Total de consultas a la base de datos')
            ->labels(['connection', 'type']);

        // Medidor de tiempo de consultas a la base de datos
        Prometheus::addHistogram('db_query_duration_seconds')
            ->helpText('Tiempo de ejecución de consultas a la base de datos')
            ->labels(['connection'])
            ->buckets([0.01, 0.05, 0.1, 0.5, 1, 2]);

        // Medidor de uso de memoria
        Prometheus::addGauge('memory_usage_bytes')
            ->helpText('Uso de memoria en bytes')
            ->value(function() {
                return memory_get_usage(true);
            });

        // Estado de la aplicación
        Prometheus::addGauge('application_status')
            ->helpText('Estado de la aplicación (1 = activa, 0 = inactiva)')
            ->value(function() {
                return 1;
            });

        // Registrar colectores de colas si se usan
        $this->registerQueueCollectors(['default']);
    }

    public function registerHorizonCollectors(): self
    {
        Prometheus::registerCollectorClasses([
            CurrentMasterSupervisorCollector::class,
            CurrentProcessesPerQueueCollector::class,
            CurrentWorkloadCollector::class,
            FailedJobsPerHourCollector::class,
            HorizonStatusCollector::class,
            JobsPerMinuteCollector::class,
            RecentJobsCollector::class,
        ]);

        return $this;
    }

    public function registerQueueCollectors(array $queues = [], ?string $connection = null): self
    {
        Prometheus::registerCollectorClasses([
            QueueSizeCollector::class,
            QueuePendingJobsCollector::class,
            QueueDelayedJobsCollector::class,
            QueueReservedJobsCollector::class,
            QueueOldestPendingJobCollector::class,
        ], compact('connection', 'queues'));

        return $this;
    }
}
