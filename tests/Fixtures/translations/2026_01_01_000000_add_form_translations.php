<?php

use Fronx\TranslationMigrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $this->addMany([
            'en' => [
                'form.save' => 'Save',
                'form.cancel' => 'Cancel',
            ],
            'fr' => [
                'form.save' => 'Enregistrer',
                'form.cancel' => 'Annuler',
            ],
        ]);
    }

    public function down(): void
    {
        $this->removeMany(['form.save', 'form.cancel']);
    }
};
