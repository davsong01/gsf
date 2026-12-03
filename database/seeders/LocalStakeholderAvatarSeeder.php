<?php

namespace Database\Seeders;

use App\Models\Stakeholder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class LocalStakeholderAvatarSeeder extends Seeder
{
    public function run(): void
    {
        $connection = config('database.connections.'.config('database.default'));
        if (! app()->environment('local') || ! in_array($connection['host'] ?? '', ['localhost', '127.0.0.1', '::1'], true)) {
            throw new \RuntimeException('Dummy stakeholder avatars may only be installed on a local loopback database.');
        }

        $people = Stakeholder::query()->get(['id', 'avatar']);
        $directory = public_path('images/dummy-stakeholders');
        File::ensureDirectoryExists($directory);
        File::ensureDirectoryExists(storage_path('app/local-backups'));
        $backup = storage_path('app/local-backups/stakeholder-avatars-'.now()->format('Ymd-His').'.json');
        $snapshots = Schema::hasTable('nomination_offices')
            ? DB::table('nomination_offices')->whereIn('incumbent_id', $people->pluck('id'))->get(['id', 'incumbent_photo'])->all()
            : [];
        File::put($backup, json_encode(['stakeholders' => $people->toArray(), 'nomination_offices' => $snapshots], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

        foreach ($people as $person) {
            $id = (int) $person->id;
            $image = imagecreatetruecolor(240, 240);
            imageantialias($image, true);
            $color = fn (array $rgb) => imagecolorallocate($image, ...$rgb);
            $background = $color([215 + $id % 30, 220 + ($id * 7) % 25, 218 + ($id * 11) % 30]);
            imagefill($image, 0, 0, $background);
            $shirts = [[37, 83, 116], [46, 113, 101], [121, 71, 106], [166, 103, 51], [61, 79, 144], [126, 62, 70]];
            $skins = [[95, 58, 42], [132, 82, 55], [163, 109, 72], [187, 133, 90], [111, 69, 48]];
            $skin = $color($skins[$id % count($skins)]);
            $shirt = $color($shirts[($id * 7) % count($shirts)]);
            $hair = $color([24 + $id % 25, 22 + $id % 18, 24 + $id % 12]);
            $ink = $color([28, 32, 42]);
            imagefilledellipse($image, 120, 235, 190, 150, $shirt);
            imagefilledrectangle($image, 104, 136, 136, 176, $skin);
            imagefilledellipse($image, 120, 101, 100 + $id % 12, 125, $hair);
            imagefilledellipse($image, 120, 112, 86 + $id % 12, 109, $skin);
            imagefilledellipse($image, 120, 66, 88 + $id % 16, 35 + $id % 20, $hair);
            imagefilledellipse($image, 101, 109, 5, 6, $ink);
            imagefilledellipse($image, 139, 109, 5, 6, $ink);
            imagearc($image, 120, 128, 29, 18, 10, 170, $ink);
            if ($id % 3 === 0) {
                imageellipse($image, 101, 109, 27, 21, $ink);
                imageellipse($image, 139, 109, 27, 21, $ink);
                imageline($image, 115, 109, 125, 109, $ink);
            }
            imagestring($image, 3, 9, 219, 'DEMO '.$id, $ink);
            imagepng($image, $directory.'/'.$id.'.png');
            imagedestroy($image);
        }

        DB::transaction(function () use ($people) {
            foreach ($people as $person) {
                $path = 'images/dummy-stakeholders/'.$person->id.'.png';
                DB::table('stakeholders')->where('id', $person->id)->update(['avatar' => $path]);
                if (Schema::hasTable('nomination_offices')) {
                    DB::table('nomination_offices')->where('incumbent_id', $person->id)->update(['incumbent_photo' => $path]);
                }
            }
        });
        $this->command?->info('Assigned distinct dummy portraits to '.$people->count().' stakeholders. Backup: '.$backup);
    }
}
