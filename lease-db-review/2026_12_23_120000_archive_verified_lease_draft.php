<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    private const ID = 0; // Set only after confirming the draft is unwanted.
    private const NUMBER = 'LA-DRAFT-2026-0001';

    public function up(): void
    {
        $this->change(false);
    }

    public function down(): void
    {
        $this->change(true);
    }

    private function change(bool $restore): void
    {
        if (self::ID <= 0) {
            throw new RuntimeException('Confirm the draft ID first.');
        }
        $archive = 'ARCH-'.self::ID.'-'.self::NUMBER;
        $row = DB::table('lease_applications')->where('id', self::ID)
            ->where('status', 'draft')->where('application_no', $restore ? $archive : self::NUMBER);
        $restore ? $row->whereNotNull('deleted_at') : $row->whereNull('deleted_at');
        if ($row->update([
            'application_no' => $restore ? self::NUMBER : $archive,
            'deleted_at' => $restore ? null : now(),
            'updated_at' => now(),
        ]) !== 1) {
            throw new RuntimeException('Draft mismatch. No row changed.');
        }
    }
};
