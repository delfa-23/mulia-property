<?php

use App\Models\Block;
use App\Models\CommonFacility;
use App\Models\Lot;
use App\Models\Property;
use Illuminate\Support\Facades\Storage;

test('siteplan property list returns 401 when no bearer token is provided', function () {
    config()->set('services.siteplan_feed.token', 'siteplan-test-token');

    $this->getJson(route('api.siteplans.index'))
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');
});

test('siteplan property list returns 401 when the bearer token is invalid', function () {
    config()->set('services.siteplan_feed.token', 'siteplan-test-token');

    $this->getJson(route('api.siteplans.index'), [
        'Authorization' => 'Bearer invalid-token',
    ])
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');
});

test('siteplan property list returns 503 when the feed token is not configured', function () {
    config()->set('services.siteplan_feed.token', null);

    $this->getJson(route('api.siteplans.index'))
        ->assertServiceUnavailable()
        ->assertJsonPath('message', 'Siteplan feed token is not configured.');
});

test('siteplan property list returns properties that have lots', function () {
    config()->set('services.siteplan_feed.token', 'siteplan-test-token');
    $property = Property::create(['name' => 'Mulia Residence']);
    $block = Block::create(['property_id' => $property->id, 'name' => 'Blok A']);
    Lot::create([
        'block_id' => $block->id,
        'lot_number' => 'A-01',
        'house_price' => 500000000,
        'status' => 'available',
    ]);

    $this->getJson(route('api.siteplans.index'), [
        'Authorization' => 'Bearer siteplan-test-token',
    ])
        ->assertOk()
        ->assertJsonPath('data.0.id', $property->id)
        ->assertJsonPath('data.0.name', 'Mulia Residence')
        ->assertJsonPath('data.0.starting_price', 500000000);
});

test('siteplan API updates lot details only for the matching property', function () {
    config()->set('services.siteplan_feed.token', 'siteplan-test-token');
    $property = Property::create(['name' => 'Mulia Residence']);
    $otherProperty = Property::create(['name' => 'Mulia Residence 2']);
    $block = Block::create(['property_id' => $property->id, 'name' => 'Blok A']);
    $otherBlock = Block::create(['property_id' => $otherProperty->id, 'name' => 'Blok B']);
    $lot = Lot::create([
        'block_id' => $block->id,
        'lot_number' => 'A-01',
        'house_price' => 500000000,
        'land_area' => 72,
        'building_area' => 45,
        'bedrooms' => 2,
        'bathrooms' => 1,
        'status' => 'available',
    ]);
    $otherLot = Lot::create([
        'block_id' => $otherBlock->id,
        'lot_number' => 'B-01',
        'house_price' => 600000000,
        'status' => 'available',
    ]);

    $this->putJson(route('api.siteplans.lots.update', [$property, $lot]), [
        'house_price' => 550000000,
        'land_area' => 80.5,
        'building_area' => 50,
        'bedrooms' => 3,
        'bathrooms' => 2,
    ])->assertUnauthorized();

    $this->assertDatabaseHas('lots', [
        'id' => $lot->id,
        'house_price' => 500000000,
        'land_area' => 72,
    ]);

    $this->putJson(route('api.siteplans.lots.update', [$property, $lot]), [
        'house_price' => 550000000,
        'land_area' => 80.5,
        'building_area' => 50,
        'bedrooms' => 3,
        'bathrooms' => 2,
        'status' => 'finish',
    ], [
        'Authorization' => 'Bearer siteplan-test-token',
    ])
        ->assertOk()
        ->assertJsonPath('data.id', $lot->id)
        ->assertJsonPath('data.house_price', 550000000)
        ->assertJsonPath('data.land_area', 80.5)
        ->assertJsonPath('data.bedrooms', 3);

    $this->assertDatabaseHas('lots', [
        'id' => $lot->id,
        'house_price' => 550000000,
        'land_area' => 80.5,
        'building_area' => 50,
        'bedrooms' => 3,
        'bathrooms' => 2,
        'status' => 'available',
    ]);

    $this->putJson(route('api.siteplans.lots.update', [$property, $otherLot]), [
        'house_price' => 1,
        'land_area' => 1,
        'building_area' => 1,
        'bedrooms' => 1,
        'bathrooms' => 1,
    ], [
        'Authorization' => 'Bearer siteplan-test-token',
    ])->assertNotFound();

    $this->putJson(route('api.siteplans.lots.update', [$property, $lot]), [
        'house_price' => -1,
        'land_area' => -1,
        'building_area' => 50,
        'bedrooms' => 3,
        'bathrooms' => 2,
    ], [
        'Authorization' => 'Bearer siteplan-test-token',
    ])->assertInvalid(['house_price', 'land_area']);

    $this->assertDatabaseHas('lots', [
        'id' => $lot->id,
        'house_price' => 550000000,
        'land_area' => 80.5,
    ]);
});

test('siteplan API updates common facility details only for the matching property', function () {
    config()->set('services.siteplan_feed.token', 'siteplan-test-token');
    $property = Property::create(['name' => 'Mulia Residence']);
    $otherProperty = Property::create(['name' => 'Mulia Residence 2']);
    $facility = CommonFacility::create([
        'property_id' => $property->id,
        'name' => 'Taman',
        'description' => 'Area taman',
        'budget' => 10000000,
        'realization' => 2000000,
        'status' => 'in_progress',
    ]);
    $otherFacility = CommonFacility::create([
        'property_id' => $otherProperty->id,
        'name' => 'Gerbang',
        'budget' => 50000000,
    ]);

    $this->putJson(route('api.siteplans.facilities.update', [$property, $facility]), [
        'name' => 'Taman Utama',
        'description' => 'Taman bermain keluarga',
        'budget' => 15000000,
        'status' => 'completed',
    ], [
        'Authorization' => 'Bearer siteplan-test-token',
    ])
        ->assertOk()
        ->assertJsonPath('data.id', $facility->id)
        ->assertJsonPath('data.name', 'Taman Utama')
        ->assertJsonPath('data.budget', 15000000);

    $this->assertDatabaseHas('common_facilities', [
        'id' => $facility->id,
        'property_id' => $property->id,
        'name' => 'Taman Utama',
        'description' => 'Taman bermain keluarga',
        'budget' => 15000000,
        'status' => 'in_progress',
    ]);

    $this->putJson(route('api.siteplans.facilities.update', [$property, $otherFacility]), [
        'name' => 'Bukan Properti Ini',
        'description' => null,
        'budget' => 1,
    ], [
        'Authorization' => 'Bearer siteplan-test-token',
    ])->assertNotFound();

    $this->putJson(route('api.siteplans.facilities.update', [$property, $facility]), [
        'name' => '',
        'description' => 'Invalid',
        'budget' => -1,
    ], [
        'Authorization' => 'Bearer siteplan-test-token',
    ])->assertInvalid(['name', 'budget']);

    $this->assertDatabaseHas('common_facilities', [
        'id' => $facility->id,
        'name' => 'Taman Utama',
        'budget' => 15000000,
        'status' => 'in_progress',
    ]);
});

test('siteplan feed returns multiple images with their mapped lot positions', function () {
    config()->set('services.siteplan_feed.token', 'siteplan-test-token');
    Storage::fake('site-plans');
    Storage::disk('site-plans')->put('site-plans/primary.png', 'primary');
    Storage::disk('site-plans')->put('site-plans/secondary.png', 'secondary');
    $property = Property::create([
        'name' => 'Mulia Residence',
        'site_plan_path' => 'site-plans/primary.png',
        'site_plan_images' => [
            'site-plans/primary.png',
            'site-plans/secondary.png',
        ],
    ]);
    $block = Block::create(['property_id' => $property->id, 'name' => 'Blok A']);
    $facility = CommonFacility::create([
        'property_id' => $property->id,
        'name' => 'Taman',
        'description' => 'Taman kawasan',
        'budget' => 10000000,
        'realization' => 5000000,
        'status' => 'in_progress',
    ]);
    Lot::create([
        'block_id' => $block->id,
        'lot_number' => 'A-01',
        'house_price' => 500000000,
        'land_area' => 72.5,
        'building_area' => 45,
        'bedrooms' => 2,
        'bathrooms' => 1,
        'status' => 'available',
        'site_plan_positions' => [
            'site-plans/primary.png' => ['x' => 10, 'y' => 20, 'width' => 5, 'height' => 6],
            'site-plans/secondary.png' => ['x' => 30, 'y' => 40, 'width' => 7, 'height' => 8],
        ],
    ]);
    Lot::create([
        'block_id' => $block->id,
        'lot_number' => 'A-02',
        'house_price' => 525000000,
        'status' => 'booked',
    ]);

    $this->getJson(route('api.siteplans.show', $property), [
        'Authorization' => 'Bearer siteplan-test-token',
    ])
        ->assertOk()
        ->assertJsonPath('data.property_id', $property->id)
        ->assertJsonPath('data.property_name', 'Mulia Residence')
        ->assertJsonPath('data.blocks.0.id', $block->id)
        ->assertJsonPath('data.facilities.0.id', $facility->id)
        ->assertJsonPath('data.facilities.0.description', 'Taman kawasan')
        ->assertJsonPath('data.facilities.0.progress', 50)
        ->assertJsonPath('data.blocks.0.lots.0.lot_number', 'A-01')
        ->assertJsonPath('data.blocks.0.lots.0.price', 500000000)
        ->assertJsonPath('data.blocks.0.lots.0.land_area', 72.5)
        ->assertJsonPath('data.blocks.0.lots.0.building_area', 45)
        ->assertJsonPath('data.blocks.0.lots.0.bedrooms', 2)
        ->assertJsonPath('data.blocks.0.lots.0.bathrooms', 1)
        ->assertJsonPath('data.blocks.0.lots.1.lot_number', 'A-02')
        ->assertJsonPath('data.siteplans.0.label', 'Siteplan 1')
        ->assertJsonPath('data.siteplans.0.url', Storage::disk('site-plans')->url('site-plans/primary.png'))
        ->assertJsonPath('data.siteplans.0.markers.0.lot_id', $property->lots()->where('lot_number', 'A-01')->value('lots.id'))
        ->assertJsonPath('data.siteplans.0.markers.0.block_name', 'Blok A')
        ->assertJsonPath('data.siteplans.0.markers.0.lot_number', 'A-01')
        ->assertJsonPath('data.siteplans.0.markers.0.x', 10)
        ->assertJsonPath('data.siteplans.1.markers.0.x', 30)
        ->assertJsonPath('data.siteplans.1.markers.0.width', 7);
});
