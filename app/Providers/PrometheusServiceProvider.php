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
        $prometheus = app(Prometheus::class);

        // Contador de solicitudes HTTP por ruta
        $prometheus->getOrRegisterCounter(
            'http_requests_total',
            'Total de solicitudes HTTP',
            ['method', 'route', 'status_code']
        );

        // Histograma para tiempos de respuesta
        $prometheus->getOrRegisterHistogram(
            'http_request_duration_seconds',
            'Tiempo de respuesta HTTP en segundos',
            ['method', 'route'],
            [0.1, 0.3, 0.5, 0.7, 1, 2, 3, 5, 7, 10]
        );

        // Contador de consultas a la base de datos
        $prometheus->getOrRegisterCounter(
            'db_queries_total',
            'Total de consultas a la base de datos',
            ['connection', 'type']
        );

        // Histograma de tiempo de consultas a la base de datos
        $prometheus->getOrRegisterHistogram(
            'db_query_duration_seconds',
            'Tiempo de ejecución de consultas a la base de datos',
            ['connection'],
            [0.01, 0.05, 0.1, 0.5, 1, 2]
        );

        // Gauge de memoria
        $prometheus->getOrRegisterGauge(
            'memory_usage_bytes',
            'Uso de memoria en bytes',
            [],
            function() {
                return memory_get_usage(true);
            }
        );

        // Estado de la aplicación
        $prometheus->getOrRegisterGauge(
            'application_status',
            'Estado de la aplicación (1 = activa, 0 = inactiva)',
            [],
            function() {
                return 1;
            }
        );

        $this->registerQueueCollectors(['default']);
    }

    public function registerHorizonCollectors(): self
    {
        app(Prometheus::class)->registerCollectorClasses([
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
        app(Prometheus::class)->registerCollectorClasses([
            QueueSizeCollector::class,
            QueuePendingJobsCollector::class,
            QueueDelayedJobsCollector::class,
            QueueReservedJobsCollector::class,
            QueueOldestPendingJobCollector::class,
        ], compact('connection', 'queues'));

        return $this;
    }
}
