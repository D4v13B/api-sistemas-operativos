<?php

namespace App\Console\Commands;

use App\Models\Game;
use App\Models\LineScore;
use App\Models\PlayerGameStat;
use App\Models\SyncLog;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class ImportNbaGamesCommand extends Command
{
    protected $signature = 'nba:import {--page=1} {--pages=100}';
    protected $description = 'Importa juegos desde la API de NBA y los guarda en base de datos con logs.';

    public function handle()
    {
        $baseUrl = config('app.api_nba');

        $startPage = (int) $this->option('page');
        $totalPages = (int) $this->option('pages');

        $this->info("🏀 Iniciando importación de NBA desde la página {$startPage} hasta " . ($startPage + $totalPages - 1));

        Log::channel('daily')->info("Inicio de importación NBA desde página $startPage", [
            'command' => 'nba:import',
            'pages' => $totalPages,
        ]);

        $syncLogs = []; // Array para agrupar los SyncLogs

        $syncLogs[] = [
            'command' => 'nba:import',
            'page' => $startPage,
            'status' => 'iniciada',
            'message' => "Inicio de importación NBA desde página {$startPage}",
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $requests = [];
        for ($page = $startPage; $page < $startPage + $totalPages; $page++) {
            $url = "{$baseUrl}&page={$page}";
            $this->info("📄 Preparando petición para página {$page} -> {$url}");
            $requests[$page] = Http::timeout(30)->get($url);
        }

        $responses = Http::pool(fn ($pool) => collect($requests)->map(fn ($request, $page) => $pool->as($page)->send($request)));

        foreach ($responses as $page => $response) {
            SyncLog::create([
                'command' => 'nba:import',
                'page' => $page,
                'status' => 'procesando',
                'message' => "Procesando página {$page}",
            ]);

            try {
                if ($response->failed()) {
                    $this->error("❌ Error al consumir API (HTTP {$response->status()}) para página {$page}");
                    Log::channel('daily')->error("Error API NBA", ['page' => $page, 'url' => $requests[$page]->transferStats->getEffectiveUri(), 'status' => $response->status()]);

                    $syncLogs[] = [
                        'command' => 'nba:import',
                        'page' => $page,
                        'status' => 'error',
                        'message' => "Error al consumir API (HTTP {$response->status()}) para página {$page}",
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                    continue;
                }

                $data = $response->json();

                if (!isset($data['data']) || empty($data['data'])) {
                    $this->warn("⚠️ Página {$page} sin datos válidos.");
                    Log::channel('daily')->warning("Página {$page} sin datos válidos.", ['page' => $page, 'url' => $requests[$page]->transferStats->getEffectiveUri()]);

                    $syncLogs[] = [
                        'command' => 'nba:import',
                        'page' => $page,
                        'status' => 'advertencia',
                        'message' => "Página {$page} sin datos válidos.",
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                    continue;
                }

                $allLineScores = [];
                $allPlayerGameStats = [];

                foreach ($data['data'] as $gameData) {
                    $importResult = $this->importGame($gameData);
                    $allLineScores = array_merge($allLineScores, $importResult['lineScores']);
                    $allPlayerGameStats = array_merge($allPlayerGameStats, $importResult['playerGameStats']);
                }

                // Insertar Line Scores en bloque
                if (!empty($allLineScores)) {
                    LineScore::upsert(
                        $allLineScores,
                        ['game_id', 'team'],
                        ['q1', 'q2', 'q3', 'q4', 'ot1', 'ot2', 'ot3', 'total']
                    );
                }

                // Insertar Player Game Stats en bloque
                if (!empty($allPlayerGameStats)) {
                    PlayerGameStat::upsert(
                        $allPlayerGameStats,
                        ['game_id', 'player_id'],
                        ['player_name', 'team', 'status', 'mp', 'fg', 'fga', 'fg_percent', 'three_p', 'three_pa', 'three_p_percent', 'ft', 'fta', 'ft_percent', 'orb', 'drb', 'trb', 'ast', 'stl', 'blk', 'tov', 'pf', 'pts', 'gm_sc', 'plus_minus']
                    );
                }

                $this->info("✅ Página {$page} importada correctamente.");

                $syncLogs[] = [
                    'command' => 'nba:import',
                    'page' => $page,
                    'status' => 'completada',
                    'message' => "Página {$page} importada correctamente.",
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            } catch (Exception $e) {
                $this->error("💥 Error en página {$page}: " . $e->getMessage());
                Log::channel('daily')->error("Excepción en importación NBA", [
                    'page' => $page,
                    'error' => $e->getMessage(),
                    'url' => $requests[$page]->transferStats->getEffectiveUri() ?? 'N/A',
                ]);

                $syncLogs[] = [
                    'command' => 'nba:import',
                    'page' => $page,
                    'status' => 'error',
                    'message' => "Excepción en página {$page}: " . $e->getMessage(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        // Insertar todos los SyncLogs al final
        if (!empty($syncLogs)) {
            SyncLog::insert($syncLogs);
        }

        $this->info("🏁 Importación completada con éxito.");
        Log::channel('daily')->info("Importación NBA finalizada correctamente");
        SyncLog::create([
            'command' => 'nba:import',
            'page' => $startPage,
            'status' => 'finalizada',
            'message' => "Importación NBA finalizada correctamente",
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Inserta un juego y sus relaciones
     */
    private function importGame(array $gameData): array
    {
        $game = Game::updateOrCreate(
            ['game_id' => $gameData['gameId']],
            [
                'date' => Carbon::parse($gameData['date'])->format('Y-m-d H:i:s'),
                'is_playoff' => $gameData['isPlayoff'],
                'start_time_et' => $gameData['startTimeET'] ?? null,
                'arena' => $gameData['arena'] ?? null,
                'visitor_team' => $gameData['visitorTeam'],
                'visitor_pts' => $gameData['visitorPts'] ?? null,
                'home_team' => $gameData['homeTeam'],
                'home_pts' => $gameData['homePts'] ?? null,
                'game_duration' => $gameData['gameDuration'] ?? null,
            ]
        );

        $lineScores = [];
        if (!empty($gameData['lineScores'])) {
            foreach ($gameData['lineScores'] as $line) {
                $lineScores[] = [
                    'game_id' => $game->id,
                    'team' => $line['team'],
                    'q1' => $line['q1'],
                    'q2' => $line['q2'],
                    'q3' => $line['q3'],
                    'q4' => $line['q4'],
                    'ot1' => $line['ot1'] ?? 0,
                    'ot2' => $line['ot2'] ?? 0,
                    'ot3' => $line['ot3'] ?? 0,
                    'total' => $line['total'],
                ];
            }
        }

        $playerGameStats = [];
        if (!empty($gameData['playerGameBasicStats'])) {
            foreach ($gameData['playerGameBasicStats'] as $player) {
                $playerGameStats[] = [
                    'game_id' => $game->id,
                    'player_id' => $player['playerId'],
                    'player_name' => $player['playerName'],
                    'team' => $player['team'],
                    'status' => $player['status'],
                    'mp' => $player['mp'] ?? null,
                    'fg' => $player['fg'] ?? 0,
                    'fga' => $player['fga'] ?? 0,
                    'fg_percent' => $player['fgPercent'] ?? 0,
                    'three_p' => $player['threeP'] ?? 0,
                    'three_pa' => $player['threePa'] ?? 0,
                    'three_p_percent' => $player['threePPercent'] ?? 0,
                    'ft' => $player['ft'] ?? 0,
                    'fta' => $player['fta'] ?? 0,
                    'ft_percent' => $player['ftPercent'] ?? 0,
                    'orb' => $player['orb'] ?? 0,
                    'drb' => $player['drb'] ?? 0,
                    'trb' => $player['trb'] ?? 0,
                    'ast' => $player['ast'] ?? 0,
                    'stl' => $player['stl'] ?? 0,
                    'blk' => $player['blk'] ?? 0,
                    'tov' => $player['tov'] ?? 0,
                    'pf' => $player['pf'] ?? 0,
                    'pts' => $player['pts'] ?? 0,
                    'gm_sc' => $player['gmSc'] ?? 0,
                    'plus_minus' => $player['plusMinus'] ?? 0,
                ];
            }
        }

        Log::channel('daily')->info("Juego importado: {$game->game_id}", [
            'visitor' => $game->visitor_team,
            'home' => $game->home_team,
        ]);

        return [
            'lineScores' => $lineScores,
            'playerGameStats' => $playerGameStats,
        ];
    }
}
