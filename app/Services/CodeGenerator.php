<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class CodeGenerator
{
    public static function generate(int $clientId, string $type, string $prefix): string
    {
        [$next, $row] = DB::transaction(function () use ($clientId, $type, $prefix) {
            DB::table('code_sequences')->insertOrIgnore([
                'client_id' => $clientId,
                'type' => $type,
                'last_number' => 0,
                'pattern' => null,
                'prefix' => null,
                'pad_length' => 4,
                'reset_period' => 'never',
                'period_key' => null,
            ]);

            $row = DB::table('code_sequences')
                ->where('client_id', $clientId)
                ->where('type', $type)
                ->lockForUpdate()
                ->first();

            $resetPeriod = $row->reset_period ?? 'never';
            $currentPeriodKey = match ($resetPeriod) {
                'yearly' => now()->format('Y'),
                'monthly' => now()->format('Y-m'),
                default => null,
            };

            $baseNumber = (int) $row->last_number;
            if ($currentPeriodKey !== null && $row->period_key !== $currentPeriodKey) {
                $baseNumber = 0;
            }

            $next = $baseNumber + 1;

            DB::table('code_sequences')
                ->where('client_id', $clientId)
                ->where('type', $type)
                ->update([
                    'last_number' => $next,
                    'period_key' => $currentPeriodKey,
                ]);

            return [$next, $row];
        });

        $effectivePrefix = trim((string) ($row->prefix ?? '')) !== '' ? trim((string) $row->prefix) : $prefix;
        $pad = max(1, min(12, (int) ($row->pad_length ?? 4)));
        $pattern = trim((string) ($row->pattern ?? ''));

        if ($pattern === '') {
            return sprintf(
                '%s-%s-%s',
                $effectivePrefix,
                str_pad((string) $clientId, 2, '0', STR_PAD_LEFT),
                str_pad((string) $next, $pad, '0', STR_PAD_LEFT),
            );
        }

        return self::renderPattern($pattern, $effectivePrefix, $clientId, $next, $pad);
    }

    public static function renderPattern(
        string $pattern,
        string $prefix,
        int $clientId,
        int $number,
        int $defaultPad = 4,
    ): string {
        $now = now();

        $rendered = str_replace(
            ['{PREFIX}', '{CLIENT}', '{YEAR}', '{YY}', '{MONTH}', '{SEQ}'],
            [
                $prefix,
                str_pad((string) $clientId, 2, '0', STR_PAD_LEFT),
                $now->format('Y'),
                $now->format('y'),
                $now->format('m'),
                str_pad((string) $number, $defaultPad, '0', STR_PAD_LEFT),
            ],
            $pattern,
        );

        $rendered = preg_replace_callback('/\{CLIENT:(\d+)\}/', function ($m) use ($clientId) {
            return str_pad((string) $clientId, max(1, min(12, (int) $m[1])), '0', STR_PAD_LEFT);
        }, $rendered);

        $rendered = preg_replace_callback('/\{SEQ:(\d+)\}/', function ($m) use ($number) {
            return str_pad((string) $number, max(1, min(12, (int) $m[1])), '0', STR_PAD_LEFT);
        }, $rendered);

        return $rendered;
    } 
}
