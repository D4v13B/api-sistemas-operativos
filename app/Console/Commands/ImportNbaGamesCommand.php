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
        SyncLog::create([
            'command' => 'nba:import',
            'page' => $startPage,
            'status' => 'iniciada',
            'message' => "Inicio de importación NBA desde página {$startPage}",
        ]);

        for ($page = $startPage; $page < $startPage + $totalPages; $page++) {
            $url = "{$baseUrl}&page={$page}";
            $this->info("📄 Procesando página {$page} -> {$url}");

            SyncLog::create([
                'command' => 'nba:import',
                'page' => $page,
                'status' => 'procesando',
                'message' => "Procesando página {$page}",
            ]);

            try {
                $response = Http::timeout(30)->get($url);

                if ($response->failed()) {
                    $this->error("❌ Error al consumir API (HTTP {$response->status()})");
                    Log::channel('daily')->error("Error API NBA", ['page' => $page, 'url' => $url]);
                    SyncLog::create([
                        'command' => 'nba:import',
                        'page' => $page,
                        'status' => 'error',
                        'message' => "Error al consumir API (HTTP {$response->status()})",
                    ]);
                    continue;
                }

                $data = $response->json();

                if (!isset($data['data']) || empty($data['data'])) {
                    $this->warn("⚠️ Página {$page} sin datos válidos.");
                    Log::channel('daily')->warning("Página {$page} sin datos válidos.", ['page' => $page, 'url' => $url]);
                    SyncLog::create([
                        'command' => 'nba:import',
                        'page' => $page,
                        'status' => 'advertencia',
                        'message' => "Página {$page} sin datos válidos.",
                    ]);
                    continue;
                }

                foreach ($data['data'] as $gameData) {
                    $this->importGame($gameData);
                }

                $this->info("✅ Página {$page} importada correctamente.");
                SyncLog::create([
                    'command' => 'nba:import',
                    'page' => $page,
                    'status' => 'completada',
                    'message' => "Página {$page} importada correctamente.",
                ]);
            } catch (Exception $e) {
                $this->error("💥 Error en página {$page}: " . $e->getMessage());
                Log::channel('daily')->error("Excepción en importación NBA", [
                    'page' => $page,
                    'error' => $e->getMessage(),
                ]);
                SyncLog::create([
                    'command' => 'nba:import',
                    'page' => $page,
                    'status' => 'error',
                    'message' => "Excepción en página {$page}: " . $e->getMessage(),
                ]);
            }
        }

        $this->info("🏁 Importación completada con éxito.");
        Log::channel('daily')->info("Importación NBA finalizada correctamente");
        SyncLog::create([
            'command' => 'nba:import',
            'page' => $startPage,
            'status' => 'finalizada',
            'message' => "Importación NBA finalizada correctamente",
        ]);
    }

    /**
     * Inserta un juego y sus relaciones
     */
    private function importGame(array $gameData): void
    {
        $games = Game::updateOrCreate(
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

        // Line Scores
        if (!empty($gameData['lineScores'])) {
            foreach ($gameData['lineScores'] as $line) {
                LineScore::updateOrCreate(
                    ['game_id' => $games->id, 'team' => $line['team']],
                    [
                        'q1' => $line['q1'],
                        'q2' => $line['q2'],
                        'q3' => $line['q3'],
                        'q4' => $line['q4'],
                        'ot1' => $line['ot1'] ?? 0,
                        'ot2' => $line['ot2'] ?? 0,
                        'ot3' => $line['ot3'] ?? 0,
                        'total' => $line['total'],
                    ]
                );
            }
        }

        // Player Stats
        if (!empty($gameData['playerGameBasicStats'])) {
            foreach ($gameData['playerGameBasicStats'] as $player) {
                PlayerGameStat::updateOrCreate(
                    ['game_id' => $games->id, 'player_id' => $player['playerId']],
                    [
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
                    ]
                );
            }
        }

        Log::channel('daily')->info("Juego importado: {$games->game_id}", [
            'visitor' => $games->visitor_team,
            'home' => $games->home_team,
        ]);
    }
}
