<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLE = 'conference_volunteer_applications';

    private const LEGACY_FIELDS = ['name', 'fellowship', 'skills', 'portfolio', 'attendance'];

    public function up(): void
    {
        if (! Schema::hasColumn(self::TABLE, 'payload')) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->json('payload')->nullable();
            });
        }

        $legacyFields = array_values(array_intersect(self::LEGACY_FIELDS, Schema::getColumnListing(self::TABLE)));
        if ($legacyFields === []) {
            return;
        }

        DB::table(self::TABLE)->whereNull('payload')->select('id', ...$legacyFields)
            ->chunkById(500, function ($applications) {
                foreach ($applications as $application) {
                    $payload = (array) $application;
                    unset($payload['id']);
                    $payload['skills'] = json_decode($payload['skills'], true, 512, JSON_THROW_ON_ERROR);

                    DB::table(self::TABLE)->where('id', $application->id)
                        ->update(['payload' => json_encode($payload, JSON_THROW_ON_ERROR)]);
                }
            });

        if (DB::getDriverName() === 'mysql') {
            // Make the conversion fail safely if a legacy write inserted a row during the backfill.
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->json('payload')->nullable(false)->change();
            });
        }

        Schema::table(self::TABLE, function (Blueprint $table) use ($legacyFields) {
            $table->dropColumn($legacyFields);
        });
    }

    public function down(): void
    {
        $applications = DB::table(self::TABLE);
        foreach ((clone $applications)->select('id', 'payload')->lazyById() as $application) {
            $payload = json_decode($application->payload, true, 512, JSON_THROW_ON_ERROR);
            if (array_diff(array_keys(array_filter($payload, fn ($value) => $value !== null)), self::LEGACY_FIELDS)) {
                throw new RuntimeException('The legacy schema cannot store all saved volunteer application fields.');
            }
        }

        Schema::table(self::TABLE, function (Blueprint $table) {
            $table->string('name', 120)->default('');
            $table->string('fellowship', 160)->default('');
            $table->json('skills')->nullable();
            $table->text('portfolio')->nullable();
            $table->string('attendance', 3)->default('');
        });

        foreach ((clone $applications)->select('id', 'payload')->lazyById() as $application) {
            $payload = json_decode($application->payload, true, 512, JSON_THROW_ON_ERROR);
            $fields = array_intersect_key($payload, array_flip(self::LEGACY_FIELDS));
            $fields['skills'] = json_encode($fields['skills'], JSON_THROW_ON_ERROR);

            (clone $applications)->where('id', $application->id)->update($fields);
        }

        Schema::table(self::TABLE, function (Blueprint $table) {
            $table->dropColumn('payload');
        });
    }
};
