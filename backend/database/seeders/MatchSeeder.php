<?php

namespace Database\Seeders;

use App\Models\Competition;
use App\Models\FootballMatch;
use App\Models\Round;
use App\Models\Team;
use App\Enums\MatchStatus;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class MatchSeeder extends Seeder
{
    public function run(): void
    {
        $premierLeague = Competition::where('short_name', 'EPL')->first();
        if (!$premierLeague) return;

        $season = $premierLeague->seasons()->where('is_current', true)->first();
        if (!$season) return;

        $teams = Team::where('country', 'England')->get();
        if ($teams->count() < 2) return;

        // Generate sample matches for first 5 rounds
        $rounds = Round::where('season_id', $season->id)
            ->orderBy('round_number')
            ->limit(5)
            ->get();

        $teamIds = $teams->pluck('id')->toArray();
        shuffle($teamIds);

        foreach ($rounds as $round) {
            $matchDate = Carbon::parse($round->start_date);
            $usedTeams = [];

            // Create 10 matches per round (20 teams)
            for ($i = 0; $i < min(10, floor(count($teamIds) / 2)); $i++) {
                $availableTeams = array_diff($teamIds, $usedTeams);
                if (count($availableTeams) < 2) break;

                $matchTeams = array_slice(array_values($availableTeams), 0, 2);
                $usedTeams = array_merge($usedTeams, $matchTeams);

                $isInPast = $round->round_number <= 2;
                $status = $isInPast ? MatchStatus::FINISHED : MatchStatus::SCHEDULED;

                FootballMatch::create([
                    'round_id' => $round->id,
                    'home_team_id' => $matchTeams[0],
                    'away_team_id' => $matchTeams[1],
                    'match_date' => $matchDate->copy()->addHours(rand(12, 21)),
                    'venue' => Team::find($matchTeams[0])->stadium,
                    'status' => $status,
                    'home_score' => $isInPast ? rand(0, 4) : null,
                    'away_score' => $isInPast ? rand(0, 3) : null,
                ]);

                $matchDate->addHours(3);
            }

            shuffle($teamIds);
        }

        // V.League matches
        $vleague = Competition::where('short_name', 'VL1')->first();
        if (!$vleague) return;

        $vleagueSeason = $vleague->seasons()->where('is_current', true)->first();
        if (!$vleagueSeason) return;

        $vteams = Team::where('country', 'Vietnam')->get();
        $vteamIds = $vteams->pluck('id')->toArray();

        $vleagueRounds = Round::where('season_id', $vleagueSeason->id)
            ->orderBy('round_number')
            ->limit(3)
            ->get();

        foreach ($vleagueRounds as $round) {
            $matchDate = Carbon::parse($round->start_date);
            shuffle($vteamIds);
            $usedTeams = [];

            for ($i = 0; $i < min(7, floor(count($vteamIds) / 2)); $i++) {
                $availableTeams = array_diff($vteamIds, $usedTeams);
                if (count($availableTeams) < 2) break;

                $matchTeams = array_slice(array_values($availableTeams), 0, 2);
                $usedTeams = array_merge($usedTeams, $matchTeams);

                FootballMatch::create([
                    'round_id' => $round->id,
                    'home_team_id' => $matchTeams[0],
                    'away_team_id' => $matchTeams[1],
                    'match_date' => $matchDate->copy()->addHours(rand(17, 19)),
                    'venue' => Team::find($matchTeams[0])->stadium ?? 'TBD',
                    'status' => MatchStatus::SCHEDULED,
                ]);

                $matchDate->addDay();
            }
        }
    }
}
