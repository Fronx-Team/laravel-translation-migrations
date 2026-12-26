<?php

use Fronx\TranslationMigrations\Tests\TeamsTestCase;
use Fronx\TranslationMigrations\Tests\TestCase;

uses(TestCase::class)->in('Feature/WithoutTeams');
uses(TeamsTestCase::class)->in('Feature/WithTeams');
