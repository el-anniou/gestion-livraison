<?php

namespace Tests\Feature;

use App\Services\ReferenceGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReferenceGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_les_references_sont_sequentielles_par_prefixe_et_par_annee(): void
    {
        $generateur = app(ReferenceGenerator::class);

        Carbon::setTestNow('2026-03-10 09:00:00');
        $this->assertSame('COL-2026-00001', $generateur->suivante('COL'));
        $this->assertSame('COL-2026-00002', $generateur->suivante('COL'));
        $this->assertSame('CMD-2026-00001', $generateur->suivante('CMD')); // compteur propre à CMD

        Carbon::setTestNow('2027-01-02 09:00:00');
        $this->assertSame('COL-2027-00001', $generateur->suivante('COL')); // repart à 1 en 2027

        Carbon::setTestNow();
    }
}