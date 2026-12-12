<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Idea;
use Illuminate\Database\Seeder;

final class DashboardIdeasSeeder extends Seeder
{
    public function run(): void
    {
        $ideas = [

            [
                'title'       => 'Cross-domain correlations',
                'description' => 'Verbindingen leggen tussen gezondheid, muziek, gaming en finance. Bijv. "op dagen dat je weinig stappen zet, speel je meer PlayStation" of "je luistert naar intensere muziek tijdens lange game-sessies". Unieke inzichten die je nergens anders krijgt omdat alle data op één plek staat.',
                'module'      => 'dashboard',
                'priority'    => 'high',
                'status'      => 'idea',
            ],

            [
                'title'       => 'Yearly Wrapped',
                'description' => 'Cross-domain jaaroverzicht dat alle modules samenbrengt: stappen, luistertijd, game-uren, uitgaven, gereden kilometers. Één visuele pagina in de stijl van de bestaande Wrapped-pagina\'s. "Dit was 2026: 1,2M stappen · 847 uur muziek · 312 games gespeeld · €4.200 uitgegeven."',
                'module'      => 'dashboard',
                'priority'    => 'medium',
                'status'      => 'idea',
            ],

            [
                'title'       => 'Goals & streaks dashboard',
                'description' => 'Centrale plek voor persoonlijke doelen over alle modules heen. Stel zelf in: 10k stappen/dag, max €500/maand aan eten, 2 uur gaming per week. Visuele voortgang per week met streak-counter. Health heeft al een streak-concept — dit breidt dat uit naar alle domeinen.',
                'module'      => 'dashboard',
                'priority'    => 'medium',
                'status'      => 'idea',
            ],

            [
                'title'       => 'Time-of-day patterns',
                'description' => 'Combineer de time_context (work/free) van muziek met tijdstippen van gaming-sessies en Waze-ritten. Visualiseer je typische dag- en weekpatroon over alle modules: wanneer luister je, wanneer speel je, wanneer rij je? Heatmap per uur van de dag × dag van de week.',
                'module'      => 'dashboard',
                'priority'    => 'low',
                'status'      => 'idea',
            ],

        ];

        foreach ($ideas as $idea) {
            Idea::firstOrCreate(
                ['title' => $idea['title'], 'module' => $idea['module']],
                $idea,
            );
        }
    }
}
