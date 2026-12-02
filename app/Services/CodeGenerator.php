<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class CodeGenerator
{
    /** generate(1, 'customer', 'CUS') => CUS-01-0001 */
    public static function generate(int $clientId, string $type, string $prefix): string
    {
        $number = DB::transaction(function () use ($clientId, $type) {
            DB::table('code_sequences')->insertOrIgnore([
                'client_id'   => $clientId,
                'type'        => $type,
                'last_number' => 0,
            ]);

            $row = DB::table('code_sequences')
                ->where('client_id', $clientId)
                ->where('type', $type)
                ->lockForUpdate()
                ->first();

            $next = $row->last_number + 1;

            DB::table('code_sequences')
                ->where('client_id', $clientId)
                ->where('type', $type)
                ->update(['last_number' => $next]);

            return $next;
        });

        return sprintf(
            '%s-%s-%s',
            $prefix,
            str_pad((string) $clientId, 2, '0', STR_PAD_LEFT),
            str_pad((string) $number, 4, '0', STR_PAD_LEFT),
        );
    }
}
