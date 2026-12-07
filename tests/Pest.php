<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Solo la integración necesita Laravel y una base temporal por caso.
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Integration');
