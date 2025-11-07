<?php

namespace App\Console\Commands;

use App\Models\Doctor;
use App\Models\Practice;
use App\Models\Specialty;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class SyncBetterDoctorData extends Command
{
    protected $signature = 'betterdoctor:sync
        {--location= : Location string in lat,lon,radius format}
        {--name= : Optional doctor name filter}
        {--limit=50 : Number of records to fetch}
        {--skip=0 : Number of records to skip before fetching}';

    protected $description = 'Download doctor data from the BetterDoctor API and store it in the database.';

    public function handle(): int
    {
        $apiKey = config('services.betterdoctor.api_key');
        $baseUrl = rtrim(config('services.betterdoctor.base_url', ''), '/');

        if (empty($apiKey) || empty($baseUrl)) {
            $this->error('Missing BetterDoctor configuration. Ensure BETTER_DOCTOR_API_KEY is set.');
            return self::FAILURE;
        }

        $params = [
            'user_key' => $apiKey,
            'skip' => (int) $this->option('skip'),
            'limit' => (int) $this->option('limit'),
        ];

        if ($name = $this->option('name')) {
            $params['name'] = $name;
        }

        if ($location = $this->option('location')) {
            $params['location'] = $location;
        }

        $response = Http::retry(3, 500, throw: false)
            ->baseUrl($baseUrl)
            ->acceptJson()
            ->get('doctors', $params);

        if ($response->failed()) {
            $this->error('Failed to fetch doctors from BetterDoctor.');
            $this->line($response->body());
            return self::FAILURE;
        }

        $payload = $response->json();
        $doctors = $payload['data'] ?? [];

        if (empty($doctors)) {
            $this->info('No doctor records returned by the API.');
            return self::SUCCESS;
        }

        foreach ($doctors as $doctorData) {
            DB::transaction(function () use ($doctorData) {
                $doctor = Doctor::query()->updateOrCreate(
                    ['uid' => $doctorData['uid']],
                    [
                        'npi' => $doctorData['npi'] ?? null,
                        'first_name' => data_get($doctorData, 'profile.first_name'),
                        'last_name' => data_get($doctorData, 'profile.last_name'),
                        'middle_name' => data_get($doctorData, 'profile.middle_name'),
                        'title' => data_get($doctorData, 'profile.title'),
                        'gender' => data_get($doctorData, 'profile.gender'),
                        'slug' => data_get($doctorData, 'profile.slug'),
                        'image_url' => data_get($doctorData, 'profile.image_url'),
                        'bio' => data_get($doctorData, 'profile.bio'),
                        'languages' => collect(data_get($doctorData, 'profile.languages', []))
                            ->pluck('name')
                            ->filter()
                            ->values()
                            ->all(),
                        'licensures' => collect($doctorData['licenses'] ?? [])
                            ->map(fn (array $license) => Arr::only($license, ['state', 'number', 'expires']))
                            ->values()
                            ->all(),
                    ]
                );

                $specialtyIds = collect($doctorData['specialties'] ?? [])
                    ->map(function (array $specialtyData) {
                        $specialty = Specialty::query()->updateOrCreate(
                            ['uid' => $specialtyData['uid']],
                            [
                                'name' => $specialtyData['name'] ?? null,
                                'category' => $specialtyData['category'] ?? null,
                                'subcategory' => $specialtyData['subcategory'] ?? null,
                                'description' => $specialtyData['description'] ?? null,
                            ]
                        );

                        return $specialty->id;
                    })
                    ->filter()
                    ->all();

                if (! empty($specialtyIds)) {
                    $doctor->specialties()->sync($specialtyIds);
                } else {
                    $doctor->specialties()->detach();
                }

                $practicePivotData = collect($doctorData['practices'] ?? [])
                    ->mapWithKeys(function (array $practiceData) {
                        $practice = Practice::query()->updateOrCreate(
                            ['uid' => $practiceData['uid']],
                            [
                                'name' => $practiceData['name'] ?? 'Unknown Practice',
                                'accepts_new_patients' => (bool) ($practiceData['accepts_new_patients'] ?? false),
                                'phone' => data_get($practiceData, 'phones.0.number'),
                                'website' => $practiceData['website'] ?? null,
                                'street' => data_get($practiceData, 'visit_address.street')
                                    ?? data_get($practiceData, 'visit_address.street1'),
                                'street2' => data_get($practiceData, 'visit_address.street2'),
                                'city' => data_get($practiceData, 'visit_address.city'),
                                'state' => data_get($practiceData, 'visit_address.state'),
                                'zip' => data_get($practiceData, 'visit_address.zip'),
                                'latitude' => data_get($practiceData, 'visit_address.lat'),
                                'longitude' => data_get($practiceData, 'visit_address.lon'),
                            ]
                        );

                        return [
                            $practice->id => [
                                'is_primary' => (bool) ($practiceData['is_primary'] ?? false),
                            ],
                        ];
                    })
                    ->all();

                if (! empty($practicePivotData)) {
                    $doctor->practices()->sync($practicePivotData);
                } else {
                    $doctor->practices()->detach();
                }
            });
        }

        $this->info(sprintf('Synced %d doctor record(s).', count($doctors)));

        return self::SUCCESS;
    }
}

