<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

/**
 * Tracks which service reports an admin has opened (no new DB table).
 */
final class AdminReportViewsStore
{
    public const PATH = 'admin_report_views.json';

    private const MAX_IDS = 5000;

    /**
     * @return array<int, true>
     */
    public function viewedMap(): array
    {
        $map = [];
        foreach ($this->ids() as $id) {
            $map[$id] = true;
        }

        return $map;
    }

    public function hasViewed(int $reportId): bool
    {
        return isset($this->viewedMap()[$reportId]);
    }

    public function markViewed(int $reportId): void
    {
        if ($reportId < 1) {
            return;
        }

        $ids = $this->ids();
        if (in_array($reportId, $ids, true)) {
            return;
        }

        $ids[] = $reportId;
        if (count($ids) > self::MAX_IDS) {
            $ids = array_slice($ids, -self::MAX_IDS);
        }

        Storage::disk('local')->put(
            self::PATH,
            Crypt::encryptString(json_encode(['viewed' => array_values($ids)], JSON_THROW_ON_ERROR)),
        );
    }

    /**
     * @return list<int>
     */
    private function ids(): array
    {
        if (! Storage::disk('local')->exists(self::PATH)) {
            return [];
        }

        try {
            $decoded = json_decode(Crypt::decryptString(Storage::disk('local')->get(self::PATH)), true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException) {
            return [];
        }

        if (! is_array($decoded) || ! isset($decoded['viewed']) || ! is_array($decoded['viewed'])) {
            return [];
        }

        $ids = [];
        foreach ($decoded['viewed'] as $id) {
            if (is_int($id) || (is_string($id) && ctype_digit($id))) {
                $ids[] = (int) $id;
            }
        }

        return array_values(array_unique($ids));
    }
}
