<?php

namespace Addons\Statistik;

use App\Actions\Help\LoadHandbook;
use App\Addons\Addon;

class StatistikAddon extends Addon
{
    public function boot(): void
    {
        $this->slot('sidebar', ['label' => 'Statistik', 'href' => '/statistik']);
        $this->slot('palette', ['label' => 'Statistik öffnen', 'href' => '/statistik']);
        $this->voice('statistik', '/statistik', 'Statistik');
        $this->feature('Statistik', 'Diagramme zur Auslastung der Ordner und zum belegten Speicher.');
        LoadHandbook::register('statistik', 'Statistik', 'Ordner-Auslastung und Datenmengen', $this->manifest->path.'/resources/handbook/statistik.md');
    }
}
