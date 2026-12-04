<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use RobinsonRyan\Pact\Console\Support\Compilation;
use RobinsonRyan\Pact\Facades\Pact;
use RobinsonRyan\Pact\Support\RelationKind;
use RobinsonRyan\Vendor\Models\Vendor;

/*
 * The vendor shape is handed to Pact by this package's own provider, so the
 * gate compiles it the way an application with Pact would: with hey-you's
 * party shape registered beside it. A shape that drifts from the model, or
 * names a field or shape that no longer exists, fails here rather than in
 * the first application that boots it.
 */

it('compiles the vendor shape with no errors or warnings', function (): void {
    $result = app(Compilation::class)->fresh();

    expect($result->errors)->toBe([])
        ->and($result->warnings)->toBe([])
        ->and($result->set?->names())->toContain('vendor::vendor', 'hey-you::party');
});

it('passes pact:check', function (): void {
    $this->artisan('pact:check')->assertSuccessful();
});

it('declares only fields the vendor table or its tags actually hold', function (): void {
    $columns = Schema::getColumnListing((new Vendor)->getTable());
    // `type` and `status` are taxon tag attributes, not columns.
    $tagAttributes = ['type', 'status'];

    foreach (array_keys(Pact::shape('vendor::vendor')->fields) as $field) {
        expect(in_array($field, [...$columns, ...$tagAttributes], true))
            ->toBeTrue("the vendor shape declares [{$field}], which the vendor table does not hold");
    }
});

it('carries contact and address through the vendor\'s hey-you party', function (): void {
    $party = Pact::shape('vendor::vendor')->relations['party'];

    expect($party->kind)->toBe(RelationKind::HasOne)
        ->and($party->shape)->toBe('hey-you::party');

    $read = Pact::jsonSchema('vendor::vendor', 'read');

    expect($read['properties'])->toHaveKey('party')
        ->not->toHaveKey('contact_email')
        ->not->toHaveKey('address_line_1');
});
