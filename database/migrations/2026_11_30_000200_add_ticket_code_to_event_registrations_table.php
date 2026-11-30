<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sign-up ID for check-in. One random ID per owner per event: every pet that owner signs up to the same event
 * carries the same ticket_code, so the owner shows one ID at the door.
 *
 * Sign-ups that already exist get an ID here (same owner + same event = same ID).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_registrations', function (Blueprint $table) {
            $table->string('ticket_code', 20)->nullable()->after('status');
            $table->index('ticket_code');
        });

        $codes = [];
        $used = [];

        $rows = DB::table('event_registrations as r')
            ->join('pets as p', 'p.pet_id', '=', 'r.pet_id')
            ->orderBy('r.registration_id')
            ->get(['r.registration_id', 'r.post_id', 'p.owner_id']);

        foreach ($rows as $row) {
            $key = $row->post_id . ':' . $row->owner_id;

            if (! isset($codes[$key])) {
                do {
                    $code = $this->makeCode();
                } while (isset($used[$code]));

                $used[$code] = true;
                $codes[$key] = $code;
            }

            DB::table('event_registrations')
                ->where('registration_id', $row->registration_id)
                ->update(['ticket_code' => $codes[$key]]);
        }
    }

    public function down(): void
    {
        Schema::table('event_registrations', function (Blueprint $table) {
            $table->dropIndex(['ticket_code']);
            $table->dropColumn('ticket_code');
        });
    }

    /** "EVT-K7M2-QX9P": 8 characters from an alphabet without I, O, 0 and 1 (easy to read out loud). */
    private function makeCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $raw = '';

        for ($i = 0; $i < 8; $i++) {
            $raw .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return 'EVT-' . substr($raw, 0, 4) . '-' . substr($raw, 4);
    }
};
