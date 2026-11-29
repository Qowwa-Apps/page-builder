<?php

use Qowwa\PageBuilder\Tests\TestCase;

// Testbench rebuilds the in-memory database for every test (see TestCase::defineDatabaseMigrations).
uses(TestCase::class)->in('Feature');
