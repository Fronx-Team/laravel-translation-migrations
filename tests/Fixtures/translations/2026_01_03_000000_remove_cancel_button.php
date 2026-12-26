<?php

use Fronx\TranslationMigrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $this->removeMany(['form.cancel']);
    }

    public function down(): void
    {
        $this->addMany([
            'en' => ['form.cancel' => 'Cancel'],
            'fr' => ['form.cancel' => 'Annuler'],
        ]);
    }
};
