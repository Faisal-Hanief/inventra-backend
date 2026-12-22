<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /** Beranda publik bisa dibuka tanpa login. */
    public function test_beranda_publik_bisa_dibuka_tanpa_login(): void
    {
        $this->withoutVite()->get('/')->assertOk()->assertSee('INVENTRA');
    }
}
