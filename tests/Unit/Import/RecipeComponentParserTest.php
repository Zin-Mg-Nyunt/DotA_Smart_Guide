<?php

use App\Import\Importers\RecipeComponentParser;

$component = fn (string $name): array => ['name' => $name, 'item_id' => $name, 'qty' => 1];
$or = ['name' => null, 'item_id' => null, 'qty' => null];

it('groups the components on both sides of every "or"', function () use ($component, $or) {
    $components = (new RecipeComponentParser)->parse([
        $component('Boots'), $component('Band'), $or, $component('Robe'), $or, $component('Belt'),
    ]);

    expect(array_column($components, 'alt_group', 'name'))
        ->toBe(['Boots' => null, 'Band' => 1, 'Robe' => 1, 'Belt' => 1]);
});

it('keeps a named component that has no item id', function () {
    $components = (new RecipeComponentParser)->parse([['name' => 'Buckler', 'item_id' => null, 'qty' => 1]]);

    expect($components[0])->toMatchArray(['name' => 'Buckler', 'item_code' => null]);
});

it('reports an "or" without a component on one side', function (array $tokens) {
    $parser = new RecipeComponentParser;
    $parser->parse($tokens);

    expect($parser->problems)->toHaveCount(1);
})->with([
    'at the start' => [[$or, $component('Boots')]],
    'at the end' => [[$component('Boots'), $or]],
]);
