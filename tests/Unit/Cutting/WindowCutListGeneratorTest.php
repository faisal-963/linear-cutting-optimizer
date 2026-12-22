<?php

namespace Tests\Unit\Cutting;

use App\Services\Cutting\CutItem;
use App\Services\Cutting\Exceptions\CuttingException;
use App\Services\Cutting\WindowCutListGenerator;
use PHPUnit\Framework\TestCase;

class WindowCutListGeneratorTest extends TestCase
{
    private WindowCutListGenerator $generator;

    protected function setUp(): void
    {
        // Rules are injected, so the test controls them instead of depending on config/cutting.php.
        $this->generator = new WindowCutListGenerator([
            'fixed' => [
                'label' => 'Fixed',
                'pieces' => [
                    ['profile' => 'Frame', 'name' => 'Frame horizontal', 'dimension' => 'width', 'quantity' => 2],
                    ['profile' => 'Frame', 'name' => 'Frame vertical', 'dimension' => 'height', 'quantity' => 2],
                    ['profile' => 'Glazing bead', 'name' => 'Bead horizontal', 'dimension' => 'width', 'deduct' => 120, 'quantity' => 2],
                ],
            ],
            'sliding' => [
                'label' => 'Sliding',
                'pieces' => [
                    ['profile' => 'Sash', 'name' => 'Sash horizontal', 'dimension' => 'width', 'deduct' => 100, 'divide' => 2, 'add' => 25, 'quantity' => 4],
                ],
            ],
        ]);
    }

    public function test_it_applies_deductions_per_dimension(): void
    {
        $items = $this->generator->generate('fixed', 1000, 1200);

        $this->assertSame([
            ['Frame', 'Frame horizontal', 1000, 2],
            ['Frame', 'Frame vertical', 1200, 2],
            ['Glazing bead', 'Bead horizontal', 880, 2],
        ], $this->flatten($items));
    }

    public function test_it_divides_between_sashes_and_rounds_to_whole_millimetres(): void
    {
        // (1501 - 100) / 2 + 25 = 725.5 -> 726
        $items = $this->generator->generate('sliding', 1501, 1200);

        $this->assertSame(726, $items[0]->length);
    }

    public function test_quantity_multiplies_pieces_and_reference_prefixes_labels(): void
    {
        $items = $this->generator->generate('fixed', 1000, 1200, quantity: 3, reference: 'W1');

        $this->assertSame('W1 Frame horizontal', $items[0]->label);
        $this->assertSame(6, $items[0]->quantity);
    }

    public function test_it_lists_the_available_types(): void
    {
        $this->assertSame(['fixed' => 'Fixed', 'sliding' => 'Sliding'], $this->generator->types());
    }

    public function test_unknown_type_is_rejected(): void
    {
        $this->expectException(CuttingException::class);

        $this->generator->generate('bay_window', 1000, 1000);
    }

    public function test_a_window_too_small_for_its_deductions_is_rejected(): void
    {
        $this->expectException(CuttingException::class);

        $this->generator->generate('fixed', 100, 1000);
    }

    /** @param  list<CutItem>  $items */
    private function flatten(array $items): array
    {
        return array_map(fn (CutItem $item) => [$item->profile, $item->label, $item->length, $item->quantity], $items);
    }
}
