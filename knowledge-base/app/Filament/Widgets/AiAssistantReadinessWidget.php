<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

class AiAssistantReadinessWidget extends StatsOverviewWidget
{
    private const LATENCY_WARNING_MS = 200;

    private const LATENCY_DEGRADED_MS = 1000;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '15s';

    protected function getStats(): array
    {
        $health = $this->fetchDependencyHealth();
        $dependencies = $health['dependencies'] ?? [];
        $healthUrl = $this->healthUrl();
        $overallStatus = (string) ($health['status'] ?? 'unknown');
        $checkedAt = isset($health['checked_at']) ? (string) $health['checked_at'] : null;

        return [
            Stat::make('AI Assistant', strtoupper($overallStatus))
                ->description($this->buildSummaryDescription($dependencies, $checkedAt))
                ->descriptionIcon($this->toIcon($overallStatus))
                ->icon('heroicon-m-heart')
                ->color($this->toColor($overallStatus))
                ->url($healthUrl, true),
            $this->dependencyStat('Database', $dependencies['database'] ?? [])->url($healthUrl, true),
            $this->dependencyStat('Qdrant', $dependencies['qdrant'] ?? [])->url($healthUrl, true),
            $this->dependencyStat('Ollama', $dependencies['ollama'] ?? [])->url($healthUrl, true),
            $this->dependencyStat('SMTP', $dependencies['smtp'] ?? [])->url($healthUrl, true),
        ];
    }

    /**
     * @return array{status?: string, dependencies?: array<string, array{status?: string, detail?: string, latency_ms?: int|null}>, checked_at?: string}
     */
    private function fetchDependencyHealth(): array
    {
        $baseUrl = rtrim((string) config('services.ai_assistant.base_url'), '/');

        if ($baseUrl === '') {
            return [
                'status' => 'unconfigured',
                'dependencies' => [],
                'checked_at' => now()->toIso8601String(),
            ];
        }

        try {
            $response = Http::timeout((int) config('services.ai_assistant.timeout', 20))
                ->get("{$baseUrl}/health/dependencies");

            if ($response->failed()) {
                return [
                    'status' => 'error',
                    'dependencies' => [],
                    'checked_at' => now()->toIso8601String(),
                ];
            }

            $data = $response->json();

            if (! is_array($data)) {
                return [
                    'status' => 'error',
                    'dependencies' => [],
                    'checked_at' => now()->toIso8601String(),
                ];
            }

            $data['checked_at'] = now()->toIso8601String();

            return $data;
        } catch (\Throwable) {
            return [
                'status' => 'error',
                'dependencies' => [],
                'checked_at' => now()->toIso8601String(),
            ];
        }
    }

    /**
     * @param array{status?: string, detail?: string, latency_ms?: int|null} $dependency
     */
    private function dependencyStat(string $label, array $dependency): Stat
    {
        $status = (string) ($dependency['status'] ?? 'unknown');
        $detail = trim((string) ($dependency['detail'] ?? ''));
        $latencyMs = isset($dependency['latency_ms']) ? (int) $dependency['latency_ms'] : null;
        $displayStatus = $this->displayStatus($status, $latencyMs);
        $description = $this->buildDependencyDescription($latencyMs, $detail);

        $stat = Stat::make($label, strtoupper($displayStatus))
            ->descriptionIcon($this->toIcon($displayStatus))
            ->color($this->toColor($displayStatus));

        if ($description !== '') {
            $stat->description(mb_strimwidth($description, 0, 80, '...'));
        }

        return $stat;
    }

    /**
     * @param array<string, array{status?: string}> $dependencies
     */
    private function buildSummaryDescription(array $dependencies, ?string $checkedAt = null): string
    {
        $checkedSuffix = $this->buildCheckedAtSuffix($checkedAt);

        if ($dependencies === []) {
            return 'Endpoint health belum tersedia.' . $checkedSuffix;
        }

        $okCount = 0;
        $slowCount = 0;
        foreach ($dependencies as $dependency) {
            $status = (string) ($dependency['status'] ?? 'unknown');
            $latencyMs = isset($dependency['latency_ms']) ? (int) $dependency['latency_ms'] : null;
            $displayStatus = $this->displayStatus($status, $latencyMs);

            if ($displayStatus === 'ok') {
                $okCount++;
            }

            if ($displayStatus === 'degraded' && $status === 'ok') {
                $slowCount++;
            }
        }

        $summary = "{$okCount}/" . count($dependencies) . ' dependencies healthy';

        if ($slowCount > 0) {
            $summary .= " | {$slowCount} slow";
        }

        return $summary . $checkedSuffix;
    }

    private function buildDependencyDescription(?int $latencyMs, string $detail): string
    {
        $parts = [];

        if ($latencyMs !== null && $latencyMs >= 0) {
            $parts[] = "{$latencyMs} ms";

            $latencyLabel = $this->latencyLabel($latencyMs);
            if ($latencyLabel !== null) {
                $parts[] = $latencyLabel;
            }
        }

        if ($detail !== '') {
            $parts[] = $detail;
        }

        return implode(' | ', $parts);
    }

    private function displayStatus(string $status, ?int $latencyMs): string
    {
        if ($status !== 'ok' || $latencyMs === null || $latencyMs < 0) {
            return $status;
        }

        if ($latencyMs >= self::LATENCY_WARNING_MS) {
            return 'degraded';
        }

        return $status;
    }

    private function latencyLabel(int $latencyMs): ?string
    {
        if ($latencyMs >= self::LATENCY_DEGRADED_MS) {
            return 'very slow';
        }

        if ($latencyMs >= self::LATENCY_WARNING_MS) {
            return 'slow';
        }

        return null;
    }

    private function buildCheckedAtSuffix(?string $checkedAt): string
    {
        if (! $checkedAt) {
            return '';
        }

        try {
            $formatted = Carbon::parse($checkedAt)
                ->setTimezone((string) config('app.timezone'))
                ->format('H:i:s');

            return " | checked {$formatted}";
        } catch (\Throwable) {
            return '';
        }
    }

    private function toColor(string $status): string
    {
        return match ($status) {
            'ok' => 'success',
            'degraded' => 'warning',
            'error' => 'danger',
            default => 'gray',
        };
    }

    private function toIcon(string $status): string
    {
        return match ($status) {
            'ok' => 'heroicon-m-check-circle',
            'degraded' => 'heroicon-m-exclamation-triangle',
            'error' => 'heroicon-m-x-circle',
            default => 'heroicon-m-question-mark-circle',
        };
    }

    private function healthUrl(): string
    {
        $baseUrl = rtrim((string) config('services.ai_assistant.base_url'), '/');

        return $baseUrl !== ''
            ? "{$baseUrl}/health/dependencies"
            : '#';
    }
}
