<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BangladeshPublicHolidays2027Seeder extends Seeder
{
    private const HOLIDAYS = [
        ['name' => 'Shaheed Day and International Mother Language Day', 'dates' => ['2027-02-21'], 'category' => 'National', 'schedule' => 'General holiday'],
        ['name' => 'Jumat-ul-Wida', 'dates' => ['2027-03-05'], 'category' => 'Religious', 'schedule' => 'General holiday'],
        ['name' => 'Eid-ul-Fitr', 'dates' => ['2027-03-10'], 'category' => 'Religious', 'schedule' => 'General holiday', 'moon_sighting_dependent' => true],
        ['name' => 'Independence and National Day', 'dates' => ['2027-03-26'], 'category' => 'National', 'schedule' => 'General holiday'],
        ['name' => 'Chaitra Sankranti', 'dates' => ['2027-04-13'], 'category' => 'Regional', 'schedule' => 'General holiday', 'regions' => ['Rangamati', 'Khagrachhari', 'Bandarban']],
        ['name' => 'May Day', 'dates' => ['2027-05-01'], 'category' => 'National', 'schedule' => 'General holiday'],
        ['name' => 'Eid-ul-Azha', 'dates' => ['2027-05-17'], 'category' => 'Religious', 'schedule' => 'General holiday', 'moon_sighting_dependent' => true],
        ['name' => 'Buddha Purnima', 'dates' => ['2027-05-20'], 'category' => 'Religious', 'schedule' => 'General holiday'],
        ['name' => 'July Mass Uprising Day', 'dates' => ['2027-08-05'], 'category' => 'National', 'schedule' => 'General holiday'],
        ['name' => 'Eid-e-Milad-un-Nabi', 'dates' => ['2027-08-15'], 'category' => 'Religious', 'schedule' => 'General holiday', 'moon_sighting_dependent' => true],
        ['name' => 'Janmashtami', 'dates' => ['2027-08-25'], 'category' => 'Religious', 'schedule' => 'General holiday'],
        ['name' => 'Durga Puja (Bijoya Dashami)', 'dates' => ['2027-10-10'], 'category' => 'Religious', 'schedule' => 'General holiday'],
        ['name' => 'National Revolution and Solidarity Day', 'dates' => ['2027-11-07'], 'category' => 'National', 'schedule' => 'General holiday'],
        ['name' => 'Victory Day', 'dates' => ['2027-12-16'], 'category' => 'National', 'schedule' => 'General holiday'],
        ['name' => 'Christmas Day', 'dates' => ['2027-12-25'], 'category' => 'Religious', 'schedule' => 'General holiday'],
        ['name' => 'Shab-e-Barat', 'dates' => ['2027-01-24'], 'category' => 'Religious', 'schedule' => 'Executive-order holiday', 'moon_sighting_dependent' => true],
        ['name' => 'Shab-e-Qadr', 'dates' => ['2027-03-07'], 'category' => 'Religious', 'schedule' => 'Executive-order holiday', 'moon_sighting_dependent' => true],
        ['name' => 'Eid-ul-Fitr Holiday', 'dates' => ['2027-03-08', '2027-03-09', '2027-03-11', '2027-03-12'], 'category' => 'Religious', 'schedule' => 'Executive-order holiday', 'moon_sighting_dependent' => true],
        ['name' => "Bengali New Year's Day (Pohela Boishakh)", 'dates' => ['2027-04-14'], 'category' => 'National', 'schedule' => 'Executive-order holiday'],
        ['name' => 'Eid-ul-Azha Holiday', 'dates' => ['2027-05-15', '2027-05-16', '2027-05-18', '2027-05-19', '2027-05-20'], 'category' => 'Religious', 'schedule' => 'Executive-order holiday', 'moon_sighting_dependent' => true],
        ['name' => 'Ashura', 'dates' => ['2027-06-16'], 'category' => 'Religious', 'schedule' => 'Executive-order holiday', 'moon_sighting_dependent' => true],
        ['name' => 'Durga Puja (Mahanabami)', 'dates' => ['2027-10-09'], 'category' => 'Religious', 'schedule' => 'Executive-order holiday'],
    ];

    public function run(): void
    {
        $branches = DB::table('branches')
            ->where('status', 1)
            ->get(['id', 'branch_name', 'city', 'state', 'address']);
        $allBranchIds = $branches->pluck('id')->map(fn ($id) => (string) $id)->all();

        DB::transaction(function () use ($branches, $allBranchIds) {
            foreach (self::HOLIDAYS as $holiday) {
                $regions = $holiday['regions'] ?? [];
                $branchIds = $regions
                    ? $branches->filter(fn ($branch) => $this->branchMatchesRegions($branch, $regions))
                        ->pluck('id')
                        ->map(fn ($id) => (string) $id)
                        ->values()
                        ->all()
                    : $allBranchIds;

                foreach ($holiday['dates'] as $date) {
                    $description = "{$holiday['schedule']} in Bangladesh (2027).";
                    if (! empty($holiday['moon_sighting_dependent'])) {
                        $description .= ' Date is subject to moon sighting.';
                    }
                    if ($regions) {
                        $description .= ' Applies only to '.implode(', ', $regions).' under the general holiday schedule.';
                    }

                    DB::table('holidays')->updateOrInsert(
                        ['name' => $holiday['name'], 'holiday_date' => $date],
                        [
                            'code' => null,
                            'holiday_date' => $date,
                            'start_date' => $date,
                            'end_date' => null,
                            'category' => $holiday['category'],
                            'description' => $description,
                            'branch_id' => $branchIds[0] ?? null,
                            'branch_ids' => json_encode($branchIds),
                            'status' => 1,
                            'is_recurring' => false,
                            'is_paid' => false,
                            'updated_at' => now(),
                            'created_at' => now(),
                        ]
                    );
                }
            }
        });
    }

    private function branchMatchesRegions(object $branch, array $regions): bool
    {
        $location = strtolower(implode(' ', array_filter([
            $branch->branch_name,
            $branch->city,
            $branch->state,
            $branch->address,
        ])));

        foreach ($regions as $region) {
            if (str_contains($location, strtolower($region))) {
                return true;
            }
        }

        return false;
    }
}
