<?php

namespace App\Services\Connectors;

use App\Enums\ApplicationStage;
use App\Models\AuditLog;
use App\Models\CandidateProfile;
use App\Models\JobApplication;
use App\Models\JobOpportunity;
use App\Models\JobPlatform;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class JobPlatformConnectorManager
{
    /**
     * Sync open, official public APIs/feeds (Remotive, Arbeitnow, RemoteOK) respecting platform ToS.
     *
     * @return array{fetched: int, created: int, errors: array<int, string>}
     */
    public function syncEnabledPublicFeeds(User $user, CandidateProfile $profile, int $limitPerSource = 6): array
    {
        $keywords = array_values(array_filter(array_merge(
            (array) $profile->target_roles,
            array_slice((array) $profile->technical_skills, 0, 4)
        )));
        $searchTerm = $keywords[0] ?? 'software';

        $fetched = 0;
        $created = 0;
        $errors = [];

        $sources = [
            'remotive' => fn () => $this->fetchRemotive($searchTerm, $limitPerSource),
            'arbeitnow' => fn () => $this->fetchArbeitnow($keywords, $limitPerSource),
        ];

        foreach ($sources as $slug => $fetcher) {
            $platform = JobPlatform::where('slug', $slug)->where('is_active', true)->first();
            if (! $platform) {
                continue;
            }

            try {
                $items = $fetcher();
                $fetched += count($items);

                foreach ($items as $item) {
                    $createdOpp = $this->upsertOpportunity($user, $platform, $item);
                    if ($createdOpp->wasRecentlyCreated) {
                        $created++;
                    }
                }

                $platform->update(['last_synced_at' => now()]);
            } catch (Throwable $e) {
                $errors[] = "{$platform->name}: {$e->getMessage()}";
                Log::info('Job feed sync skipped/failed', ['platform' => $slug, 'error' => $e->getMessage()]);
            }
        }

        if ($created > 0) {
            AuditLog::record(
                userId: $user->id,
                actor: 'agent',
                action: 'jobs.synced',
                description: "Sincronização de APIs públicas importou {$created} nova(s) vaga(s).",
                context: ['fetched' => $fetched, 'created' => $created, 'errors' => $errors]
            );
        }

        return ['fetched' => $fetched, 'created' => $created, 'errors' => $errors];
    }

    /**
     * Import a job opportunity from a public URL using JSON-LD JobPosting or HTML metadata.
     */
    public function importFromUrl(User $user, string $url, ?int $platformId = null): JobOpportunity
    {
        $platform = $platformId
            ? JobPlatform::find($platformId)
            : $this->detectPlatformFromUrl($url);

        $title = 'Vaga importada por URL';
        $company = parse_url($url, PHP_URL_HOST) ?: 'Empresa';
        $description = "Vaga importada a partir de {$url}. Revise os detalhes antes de candidatar-se.";
        $location = 'Remoto / Brasil';
        $workModel = 'remoto';
        $contractType = 'CLT';
        $requirements = [];

        try {
            $response = Http::timeout(10)
                ->withHeaders(['User-Agent' => 'JobPilotBot/1.0 (+local-personal-assistant)'])
                ->get($url);

            if ($response->successful()) {
                $html = $response->body();

                // 1. Prefer standard schema.org JobPosting JSON-LD
                if (preg_match_all('/<script[^>]+type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $matches)) {
                    foreach ($matches[1] as $jsonRaw) {
                        $ld = json_decode(trim($jsonRaw), true);
                        $posting = $this->findJobPostingNode($ld);
                        if ($posting) {
                            $title = (string) ($posting['title'] ?? $title);
                            $company = (string) data_get($posting, 'hiringOrganization.name', $company);
                            $description = trim(strip_tags((string) ($posting['description'] ?? $description)));
                            $locCity = data_get($posting, 'jobLocation.0.address.addressLocality')
                                ?? data_get($posting, 'jobLocation.address.addressLocality');
                            if ($locCity) {
                                $location = (string) $locCity;
                            }
                            if (str_contains(mb_strtolower((string) ($posting['jobLocationType'] ?? '')), 'telecommute')) {
                                $workModel = 'remoto';
                            }
                            break;
                        }
                    }
                }

                // 2. Fallback to OpenGraph / <title>
                if ($title === 'Vaga importada por URL' && preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $m)) {
                    $cleanTitle = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    if ($cleanTitle !== '') {
                        $title = mb_substr($cleanTitle, 0, 160);
                    }
                }
                if (str_starts_with($description, 'Vaga importada a partir de') && preg_match('/<meta[^>]+name=["\']description["\'][^>]+content=["\'](.*?)["\']/is', $html, $m)) {
                    $metaDesc = trim(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    if ($metaDesc !== '') {
                        $description = $metaDesc;
                    }
                }
            }
        } catch (Throwable $e) {
            Log::info('URL import fallback used', ['url' => $url, 'error' => $e->getMessage()]);
        }

        $opportunity = $this->upsertOpportunity($user, $platform, [
            'title' => $title,
            'company' => $company,
            'location' => $location,
            'work_model' => $workModel,
            'contract_type' => $contractType,
            'url' => $url,
            'description' => $description,
            'requirements' => $requirements,
            'posted_at' => now(),
        ]);

        AuditLog::record(
            userId: $user->id,
            actor: 'user',
            action: 'job.imported_url',
            description: "Vaga \"{$opportunity->title}\" ({$opportunity->company}) importada via URL.",
            entityType: JobOpportunity::class,
            entityId: $opportunity->id,
            context: ['url' => $url]
        );

        return $opportunity;
    }

    public function upsertOpportunity(User $user, ?JobPlatform $platform, array $data): JobOpportunity
    {
        $fingerprint = JobOpportunity::makeFingerprint(
            (string) $data['company'],
            (string) $data['title'],
            $data['url'] ?? null
        );

        $opportunity = JobOpportunity::firstOrCreate(
            [
                'user_id' => $user->id,
                'fingerprint' => $fingerprint,
            ],
            [
                'job_platform_id' => $platform?->id,
                'external_id' => $data['external_id'] ?? null,
                'title' => $data['title'],
                'company' => $data['company'],
                'location' => $data['location'] ?? 'Remoto',
                'work_model' => $data['work_model'] ?? 'remoto',
                'contract_type' => $data['contract_type'] ?? 'CLT',
                'salary_min' => $data['salary_min'] ?? null,
                'salary_max' => $data['salary_max'] ?? null,
                'salary_currency' => $data['salary_currency'] ?? 'BRL',
                'url' => $data['url'] ?? null,
                'description' => $data['description'] ?? '',
                'requirements' => $data['requirements'] ?? [],
                'posted_at' => $data['posted_at'] ?? now(),
            ]
        );

        // Ensure an application tracker row starts at stage 1 (Vaga identificada)
        $application = $opportunity->application()->first();
        if (! $application) {
            $application = JobApplication::create([
                'user_id' => $user->id,
                'job_opportunity_id' => $opportunity->id,
                'stage' => ApplicationStage::VagaIdentificada,
                'submission_mode' => 'assistido',
                'last_activity_at' => now(),
            ]);

            $application->stageHistories()->create([
                'from_stage' => null,
                'to_stage' => ApplicationStage::VagaIdentificada->value,
                'actor' => 'agent',
                'reason' => 'Oportunidade identificada'.($platform ? " em {$platform->name}" : ''),
                'created_at' => now(),
            ]);
        }

        $opportunity->setRelation('application', $application);

        return $opportunity;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchRemotive(string $search, int $limit): array
    {
        $response = Http::timeout(8)->get('https://remotive.com/api/remote-jobs', [
            'search' => $search,
            'limit' => $limit,
        ]);

        if (! $response->successful()) {
            return [];
        }

        $jobs = (array) data_get($response->json(), 'jobs', []);

        return array_map(fn (array $job) => [
            'external_id' => (string) ($job['id'] ?? ''),
            'title' => (string) ($job['title'] ?? 'Vaga Remota'),
            'company' => (string) ($job['company_name'] ?? 'Empresa'),
            'location' => (string) ($job['candidate_required_location'] ?? 'Remoto'),
            'work_model' => 'remoto',
            'contract_type' => str_contains(mb_strtolower((string) ($job['job_type'] ?? '')), 'contract') ? 'PJ' : 'CLT',
            'url' => (string) ($job['url'] ?? ''),
            'description' => trim(strip_tags((string) ($job['description'] ?? ''))),
            'requirements' => array_slice((array) ($job['tags'] ?? []), 0, 10),
            'posted_at' => isset($job['publication_date']) ? Carbon::parse($job['publication_date']) : now(),
        ], array_slice($jobs, 0, $limit));
    }

    /**
     * @param  array<int, string>  $keywords
     * @return array<int, array<string, mixed>>
     */
    private function fetchArbeitnow(array $keywords, int $limit): array
    {
        $response = Http::timeout(8)->get('https://www.arbeitnow.com/api/job-board-api');
        if (! $response->successful()) {
            return [];
        }

        $jobs = (array) data_get($response->json(), 'data', []);
        $lowerKeywords = array_map('mb_strtolower', $keywords);

        $filtered = array_filter($jobs, function (array $job) use ($lowerKeywords) {
            if ($lowerKeywords === []) {
                return true;
            }
            $haystack = mb_strtolower(($job['title'] ?? '').' '.implode(' ', (array) ($job['tags'] ?? [])));
            foreach ($lowerKeywords as $kw) {
                if ($kw !== '' && str_contains($haystack, $kw)) {
                    return true;
                }
            }

            return false;
        });

        $selected = array_slice(array_values($filtered ?: $jobs), 0, $limit);

        return array_map(fn (array $job) => [
            'external_id' => (string) ($job['slug'] ?? ''),
            'title' => (string) ($job['title'] ?? 'Vaga'),
            'company' => (string) ($job['company_name'] ?? 'Empresa'),
            'location' => (string) ($job['location'] ?? 'Remoto'),
            'work_model' => ! empty($job['remote']) ? 'remoto' : 'hibrido',
            'contract_type' => 'CLT',
            'url' => (string) ($job['url'] ?? ''),
            'description' => trim(strip_tags((string) ($job['description'] ?? ''))),
            'requirements' => array_slice((array) ($job['tags'] ?? []), 0, 10),
            'posted_at' => isset($job['created_at']) ? Carbon::createFromTimestamp((int) $job['created_at']) : now(),
        ], $selected);
    }

    private function detectPlatformFromUrl(string $url): ?JobPlatform
    {
        $host = mb_strtolower((string) parse_url($url, PHP_URL_HOST));
        $map = [
            'linkedin' => 'linkedin',
            'gupy' => 'gupy',
            'indeed' => 'indeed',
            'infojobs' => 'infojobs',
            'glassdoor' => 'glassdoor',
            'catho' => 'catho',
            'trabalhabrasil' => 'trabalha-brasil',
            'remotive' => 'remotive',
            'arbeitnow' => 'arbeitnow',
            'remoteok' => 'remoteok',
        ];

        foreach ($map as $needle => $slug) {
            if (str_contains($host, $needle)) {
                return JobPlatform::where('slug', $slug)->first();
            }
        }

        return JobPlatform::where('slug', 'company-careers')->first();
    }

    private function findJobPostingNode(mixed $node): ?array
    {
        if (! is_array($node)) {
            return null;
        }

        if (($node['@type'] ?? null) === 'JobPosting') {
            return $node;
        }

        foreach ($node as $value) {
            if (is_array($value)) {
                $found = $this->findJobPostingNode($value);
                if ($found) {
                    return $found;
                }
            }
        }

        return null;
    }
}
