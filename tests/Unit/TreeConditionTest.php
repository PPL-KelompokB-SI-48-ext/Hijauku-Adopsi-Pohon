<?php

namespace Tests\Unit;

use App\Enums\TreeCondition;
use PHPUnit\Framework\TestCase;

class TreeConditionTest extends TestCase
{
    public function test_enum_has_all_expected_cases_and_values(): void
    {
        $cases = TreeCondition::cases();

        $this->assertCount(4, $cases);
        $this->assertSame('sangat_baik', TreeCondition::SangatBaik->value);
        $this->assertSame('baik', TreeCondition::Baik->value);
        $this->assertSame('cukup', TreeCondition::Cukup->value);
        $this->assertSame('kurang_baik', TreeCondition::KurangBaik->value);
    }

    public function test_enum_returns_correct_labels(): void
    {
        $this->assertSame('Sangat Baik', TreeCondition::SangatBaik->getLabel());
        $this->assertSame('Baik', TreeCondition::Baik->getLabel());
        $this->assertSame('Cukup', TreeCondition::Cukup->getLabel());
        $this->assertSame('Kurang Baik', TreeCondition::KurangBaik->getLabel());
    }
}
