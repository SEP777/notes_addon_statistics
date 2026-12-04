<?php

declare(strict_types=1);

use App\Models\Folder;
use App\Models\Note;
use App\Models\User;
use Illuminate\Support\Facades\DB;

function statistikFile(User $user, Note $note, string $mime, int $size): void
{
    DB::table('attachments')->insert([
        'user_id' => $user->id, 'note_id' => $note->id, 'path' => 'x', 'name' => 'x',
        'mime' => $mime, 'size' => $size, 'created_at' => now(), 'updated_at' => now(),
    ]);
}

it('sums notes and data per folder including subfolders, only for the own account', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    useAddon('statistik', $user);

    $top = Folder::factory()->for($user)->create(['name' => 'Oben']);
    $sub = Folder::factory()->for($user)->create(['name' => 'Unten', 'parent_id' => $top->id]);
    $a = Note::factory()->for($user)->create(['folder_id' => $top->id, 'body' => '<p>ä</p>']);
    $b = Note::factory()->for($user)->create(['folder_id' => $sub->id, 'body' => '<p>b</p>']);
    Note::factory()->for($user)->create(['folder_id' => null]);
    statistikFile($user, $b, 'image/png', 1000);
    statistikFile($user, $a, 'application/pdf', 500);

    $foreignFolder = Folder::factory()->for($other)->create();
    $foreign = Note::factory()->for($other)->create(['folder_id' => $foreignFolder->id]);
    statistikFile($other, $foreign, 'image/png', 99999);

    $this->actingAs($user)->get('/statistik')->assertInertia(fn ($page) => $page
        ->component('statistik::Index', false)
        ->where('totals.notes', 3)
        ->where('totals.folders', 2)
        ->where('totals.files', 2)
        ->where('totals.fileSize', 1500)
        ->where('kinds.image', 1000)
        ->where('kinds.pdf', 500)
        ->where('root.notes', 1)
        ->has('folders', 2)
        ->where('folders.0.name', 'Oben')
        ->where('folders.0.own.notes', 1)
        ->where('folders.0.own.text', 9) // <p>ä</p> in Bytes
        ->where('folders.0.total.notes', 2)
        ->where('folders.0.total.fileSize', 1500)
        ->where('folders.1.total.fileSize', 1000));

    $this->actingAs($other)->get('/statistik')->assertNotFound();
});
