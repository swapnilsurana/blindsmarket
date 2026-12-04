<?php

namespace App\Forms\Components;

use Filament\Forms\Components\Textarea;

class CkEditor extends Textarea
{
    protected function setUp(): void
    {
        parent::setUp();

        // Only static attributes here — SAFE
        $this->extraAttributes([
            'data-ck-editor' => 'true',
        ]);
    }
}
