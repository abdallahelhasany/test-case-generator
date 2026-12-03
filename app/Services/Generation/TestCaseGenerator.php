<?php

declare(strict_types=1);

namespace App\Services\Generation;

interface TestCaseGenerator
{
    /**
     * Produce test cases for a schema definition.
     *
     * @return list<CaseSpec>
     *
     * @throws GenerationException when the generator cannot produce a usable result
     */
    public function generate(SchemaSpec $schema): array;
}
