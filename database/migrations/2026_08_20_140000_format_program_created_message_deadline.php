<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const SETTING_KEY = 'n8n_text_program_created';

    private const NEW_TEMPLATE = "Sila kemaskini kehadiran {tajuk} diadakan pada {tarikh} ({hari}){masa}{lokasi}.\n\nTarikh akhir kemaskini kehadiran {tarikh_akhir}.";

    private const LEGACY_TEMPLATE = 'Sila kemaskini kehadiran {tajuk} diadakan pada {tarikh} ({hari}){masa}{lokasi}. Tarikh akhir kemaskini kehadiran {tarikh_akhir}.';

    public function up(): void
    {
        DB::table('system_settings')
            ->where('key', self::SETTING_KEY)
            ->where('value', self::LEGACY_TEMPLATE)
            ->update([
                'value' => self::NEW_TEMPLATE,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('system_settings')
            ->where('key', self::SETTING_KEY)
            ->where('value', self::NEW_TEMPLATE)
            ->update([
                'value' => self::LEGACY_TEMPLATE,
                'updated_at' => now(),
            ]);
    }
};
