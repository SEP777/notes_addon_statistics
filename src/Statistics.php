<?php

namespace Addons\Statistik;

use App\Models\Attachment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Zahlen für die Statistik-Seite: ein paar gruppierte Abfragen, immer nur auf
 * den Nutzer begrenzt; Summen über Unterordner rechnet PHP aus dem Baum.
 */
class Statistics
{
    /** @return array<string, mixed> */
    public static function for(User $user): array
    {
        $bytes = DB::getDriverName() === 'pgsql' ? 'OCTET_LENGTH(body)' : 'LENGTH(CAST(body AS BLOB))';

        $notes = DB::table('notes')->where('user_id', $user->id)
            ->groupBy('folder_id')
            ->selectRaw("folder_id, COUNT(*) AS n, COALESCE(SUM($bytes), 0) AS text")
            ->get()->keyBy(fn ($row) => (int) $row->folder_id);

        $files = DB::table('attachments')->join('notes', 'notes.id', '=', 'attachments.note_id')
            ->where('attachments.user_id', $user->id)->where('notes.user_id', $user->id)
            ->groupBy('notes.folder_id')
            ->selectRaw('notes.folder_id, COUNT(*) AS n, COALESCE(SUM(attachments.size), 0) AS size')
            ->get()->keyBy(fn ($row) => (int) $row->folder_id);

        /** @var array<int, array<string, mixed>> $folders */
        $folders = [];
        foreach (DB::table('folders')->where('user_id', $user->id)->orderBy('name')->get(['id', 'parent_id', 'name', 'color']) as $f) {
            $folders[$f->id] = [
                'id' => $f->id, 'parent_id' => $f->parent_id, 'name' => $f->name, 'color' => $f->color,
                'own' => $own = self::counts($notes->get($f->id), $files->get($f->id)),
                'total' => $own,
            ];
        }

        // Summe je Ordner = eigene Zahlen + alle Unterordner; jeder Ordner wird einmal pro Vorfahr addiert.
        foreach ($folders as $id => $folder) {
            $seen = [$id => true];
            for ($p = $folder['parent_id']; $p !== null && isset($folders[$p]) && ! isset($seen[$p]); $p = $folders[$p]['parent_id']) {
                $seen[$p] = true;
                foreach ($folder['own'] as $key => $value) {
                    $folders[$p]['total'][$key] += $value;
                }
            }
        }

        $kinds = ['image' => 0, 'pdf' => 0, 'table' => 0, 'text' => 0, 'file' => 0];
        $all = DB::table('attachments')->where('user_id', $user->id)
            ->groupBy('mime')->selectRaw('mime, COALESCE(SUM(size), 0) AS size')->get();
        foreach ($all as $row) {
            $kinds[self::kind((string) $row->mime)] += (int) $row->size;
        }

        return [
            'root' => self::counts($notes->get(0), $files->get(0)),
            'folders' => array_values($folders),
            'totals' => [
                'notes' => (int) $notes->sum('n'),
                'folders' => count($folders),
                'text' => (int) $notes->sum('text'),
                'files' => (int) DB::table('attachments')->where('user_id', $user->id)->count(),
                'fileSize' => array_sum($kinds),
                'quota' => Attachment::QUOTA,
            ],
            'kinds' => $kinds,
        ];
    }

    /** @return array{notes: int, text: int, files: int, fileSize: int} */
    private static function counts(?object $notes, ?object $files): array
    {
        return [
            'notes' => (int) ($notes->n ?? 0),
            'text' => (int) ($notes->text ?? 0),
            'files' => (int) ($files->n ?? 0),
            'fileSize' => (int) ($files->size ?? 0),
        ];
    }

    /** Grob wie Attachment::KINDS, nur aus dem geprüften MIME-Typ. */
    private static function kind(string $mime): string
    {
        return match (true) {
            str_starts_with($mime, 'image/') => 'image',
            $mime === 'application/pdf' => 'pdf',
            $mime === 'text/csv' || str_contains($mime, 'spreadsheet') || str_contains($mime, 'excel') => 'table',
            str_starts_with($mime, 'text/') || str_contains($mime, 'word') || str_contains($mime, 'presentation') => 'text',
            default => 'file',
        };
    }
}
