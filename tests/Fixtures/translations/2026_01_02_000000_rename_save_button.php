<?php

use Fronx\TranslationMigrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $this->updateMany([
            'en' => ['form.save' => 'Save changes'],
            'fr' => ['form.save' => 'Enregistrer les modifications'],
        ]);
    }

    public function down(): void
    {
        $this->updateMany([
            'en' => ['form.save' => 'Save'],
            'fr' => ['form.save' => 'Enregistrer'],
        ]);
    }
};
