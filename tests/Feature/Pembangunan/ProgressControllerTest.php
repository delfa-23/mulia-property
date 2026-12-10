<?php

use App\Exports\ConstructionProgressByLotExport;
use App\Models\Block;
use App\Models\Booking;
use App\Models\Budget;
use App\Models\ConstructionProgress;
use App\Models\ConstructionProgressHistory;
use App\Models\ConstructionProgressPhoto;
use App\Models\ConstructionStage;
use App\Models\Customer;
use App\Models\Division;
use App\Models\Lot;
use App\Models\Property;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

test('construction staff can export filtered lot progress with office categories', function () {
    $division = Division::firstOrCreate(
        ['slug' => 'pembangunan'],
        ['name' => 'Pembangunan', 'is_active' => true]
    );
    $user = User::factory()->create([
        'role' => 'staff_pembangunan',
        'division_id' => $division->id,
    ]);
    $property = Property::create(['name' => 'Perumahan Progress Export']);
    $block = Block::create(['property_id' => $property->id, 'name' => 'A']);
    $lots = collect(['001', '002', '003'])->map(fn (string $lotNumber): Lot => Lot::create([
        'block_id' => $block->id,
        'lot_number' => $lotNumber,
        'house_price' => 350000000,
    ]));
    $stage = $property->constructionStages()->create([
        'name' => 'Pembangunan',
        'order' => 1,
        'min_progress' => 0,
        'max_progress' => 100,
    ]);
    $customer = Customer::create(['name' => 'Customer Kavling 001']);
    Booking::create([
        'lot_id' => $lots[0]->id,
        'customer_id' => $customer->id,
        'booking_date' => '2026-10-01',
        'status' => 'booking',
    ]);
    ConstructionProgress::create([
        'lot_id' => $lots[0]->id,
        'stage_id' => $stage->id,
        'progress' => 25,
        'updated_by' => $user->id,
        'notes' => 'Progress 25 persen.',
    ]);
    ConstructionProgress::create([
        'lot_id' => $lots[1]->id,
        'stage_id' => $stage->id,
        'progress' => 80,
        'updated_by' => $user->id,
        'notes' => 'Progress 80 persen.',
    ]);
    $otherProperty = Property::create(['name' => 'Perumahan Lain']);
    $otherBlock = Block::create(['property_id' => $otherProperty->id, 'name' => 'B']);
    Lot::create([
        'block_id' => $otherBlock->id,
        'lot_number' => '999',
        'house_price' => 350000000,
    ]);

    $response = $this->actingAs($user)
        ->get(route('pembangunan.progress.export', ['property_id' => $property->id]));

    $response->assertDownload();

    $filePath = $response->baseResponse->getFile()->getPathname();
    $spreadsheet = IOFactory::load($filePath);

    try {
        $sheet = $spreadsheet->getActiveSheet();

        expect($sheet->getTitle())->toBe('Progress Kavling')
            ->and($sheet->getHighestDataRow())->toBe(4)
            ->and($sheet->getAutoFilter()->getRange())->toBe('A1:H4')
            ->and($sheet->getCell('A1')->getValue())->toBe('Perumahan')
            ->and($sheet->getCell('C1')->getValue())->toBe('No. Kavling')
            ->and($sheet->getCell('D1')->getValue())->toBe('Konsumen')
            ->and($sheet->getCell('A2')->getValue())->toBe($property->name)
            ->and($sheet->getCell('C2')->getValue())->toBe('001')
            ->and($sheet->getCell('D2')->getValue())->toBe($customer->name)
            ->and($sheet->getCell('E2')->getValue())->toBe(25.0)
            ->and($sheet->getCell('F2')->getValue())->toBe('Progres 25-54%')
            ->and($sheet->getCell('H2')->getValue())->toBe('Progress 25 persen.')
            ->and($sheet->getCell('C3')->getValue())->toBe('002')
            ->and($sheet->getCell('D3')->getValue())->toBe('-')
            ->and($sheet->getCell('F3')->getValue())->toBe('Progres 80-100%')
            ->and($sheet->getCell('C4')->getValue())->toBe('003')
            ->and($sheet->getCell('F4')->getValue())->toBe('Belum dibangun')
            ->and($sheet->getCell('E2')->getStyle()->getFill()->getStartColor()->getRGB())->toBe('FFD966')
            ->and($sheet->getCell('F3')->getStyle()->getFill()->getStartColor()->getRGB())->toBe('70AD47')
            ->and($sheet->getCell('A5')->getValue())->toBeNull();
    } finally {
        $spreadsheet->disconnectWorksheets();

        if (is_file($filePath)) {
            unlink($filePath);
        }
    }
});

test('construction staff can preview all filtered progress rows before exporting', function () {
    $division = Division::firstOrCreate(
        ['slug' => 'pembangunan'],
        ['name' => 'Pembangunan', 'is_active' => true]
    );
    $user = User::factory()->create([
        'role' => 'staff_pembangunan',
        'division_id' => $division->id,
    ]);
    $property = Property::create(['name' => 'Perumahan Preview Progress']);
    $block = Block::create(['property_id' => $property->id, 'name' => 'A']);

    foreach (range(1, 16) as $number) {
        Lot::create([
            'block_id' => $block->id,
            'lot_number' => str_pad((string) $number, 3, '0', STR_PAD_LEFT),
            'house_price' => 350000000,
        ]);
    }

    $otherProperty = Property::create(['name' => 'Perumahan Tidak Terpilih']);
    $otherBlock = Block::create(['property_id' => $otherProperty->id, 'name' => 'B']);
    Lot::create([
        'block_id' => $otherBlock->id,
        'lot_number' => '999',
        'house_price' => 350000000,
    ]);

    $this->actingAs($user)
        ->get(route('pembangunan.progress.preview', ['property_id' => $property->id]))
        ->assertSee('Preview Excel Progress Kavling')
        ->assertSee('16 data kavling akan diekspor')
        ->assertSee('Perumahan Preview Progress')
        ->assertSee('016')
        ->assertSee('Belum dibangun')
        ->assertDontSee('Perumahan Tidak Terpilih')
        ->assertSee(route('pembangunan.progress.export', ['property_id' => $property->id]), false);
});

test('lot progress export colors percentage bands like the office workbook', function () {
    $sheet = (new Spreadsheet)->getActiveSheet();
    $progressValues = [0, 24, 25, 54, 55, 79, 80, 100];

    foreach ($progressValues as $index => $progress) {
        $sheet->setCellValue('E'.($index + 2), $progress);
    }

    $export = new ConstructionProgressByLotExport(collect());
    $export->styles($sheet);

    $colors = collect(range(2, 9))
        ->map(fn (int $row): array => [
            $sheet->getStyle("E{$row}")->getFill()->getStartColor()->getRGB(),
            $sheet->getStyle("F{$row}")->getFill()->getStartColor()->getRGB(),
        ])
        ->all();

    expect($colors)->toBe([
        ['F8696B', 'F8696B'],
        ['F8696B', 'F8696B'],
        ['FFD966', 'FFD966'],
        ['FFD966', 'FFD966'],
        ['5B9BD5', '5B9BD5'],
        ['5B9BD5', '5B9BD5'],
        ['70AD47', '70AD47'],
        ['70AD47', '70AD47'],
    ]);
});

test('users from other divisions cannot export construction lot progress', function () {
    $division = Division::create([
        'name' => 'Marketing',
        'slug' => 'marketing',
        'is_active' => true,
    ]);
    $user = User::factory()->create([
        'role' => 'staff_marketing',
        'division_id' => $division->id,
    ]);

    $this->actingAs($user)
        ->get(route('pembangunan.progress.export'))
        ->assertForbidden();
});

test('construction staff can update progress without changing admin fields', function () {
    $division = Division::firstOrCreate(
        ['slug' => 'pembangunan'],
        ['name' => 'Pembangunan', 'is_active' => true]
    );
    $user = User::factory()->create([
        'role' => 'staff_pembangunan',
        'division_id' => $division->id,
    ]);
    $property = Property::create(['name' => 'Perumahan Progress']);
    $block = Block::create([
        'property_id' => $property->id,
        'name' => 'A',
    ]);
    $lot = Lot::create([
        'block_id' => $block->id,
        'lot_number' => '01',
        'house_price' => 350000000,
        'status' => 'process',
    ]);
    $stage = $property->constructionStages()->create([
        'name' => 'Pondasi',
        'order' => 1,
        'min_progress' => 1,
        'max_progress' => 30,
    ]);
    $item = $stage->items()->create([
        'name' => 'Pengecoran pondasi',
        'order' => 1,
        'weight' => 7.5,
    ]);
    $progress = ConstructionProgress::create([
        'lot_id' => $lot->id,
        'stage_id' => $stage->id,
        'progress' => 10,
        'realization' => 12500000,
        'updated_by' => $user->id,
        'notes' => 'Realisasi dan catatan admin.',
    ]);

    $this->actingAs($user)
        ->put(route('pembangunan.progress.records.update', [$property, $block, $lot, $progress]), [
            'stage_id' => $stage->id,
            'stage_item_ids' => [$item->id],
            'details_tracked' => 1,
        ])
        ->assertRedirect(route('pembangunan.progress.show', [$property, $block, $lot]))
        ->assertSessionHas('success', 'Progress pembangunan berhasil diperbarui.');

    $progress = ConstructionProgress::query()
        ->where('lot_id', $lot->id)
        ->where('stage_id', $stage->id)
        ->firstOrFail();

    $this->assertDatabaseHas('construction_progress', [
        'id' => $progress->id,
        'progress' => 25,
        'details_tracked' => 1,
        'realization' => '12500000.00',
        'notes' => 'Realisasi dan catatan admin.',
        'updated_by' => $user->id,
    ]);
    $this->assertDatabaseHas('construction_progress_histories', [
        'construction_progress_id' => $progress->id,
        'progress' => 25,
        'previous_progress' => 10,
        'realization' => '12500000.00',
        'previous_realization' => '12500000.00',
        'notes' => 'Realisasi dan catatan admin.',
        'updated_by' => $user->id,
    ]);
    $this->get(route('pembangunan.progress.show', [$property, $block, $lot]))
        ->assertSee('Realisasi dan catatan admin.')
        ->assertSee('Pengecoran pondasi')
        ->assertSee('name="stage_item_ids[]"', false)
        ->assertDontSee('name="progress"', false)
        ->assertSee('bg-orange-50', false)
        ->assertSee('bg-red-50', false)
        ->assertDontSee('name="realization"', false)
        ->assertDontSee('name="notes"', false)
        ->assertDontSee(route('pembangunan.progress.records.destroy', [$property, $block, $lot, $progress]), false);

    $this->put(route('pembangunan.progress.records.update', [$property, $block, $lot, $progress]), [
        'stage_id' => $stage->id,
        'stage_item_ids' => [$item->id],
        'details_tracked' => 1,
        'progress' => 30,
        'realization' => 1,
        'notes' => 'Tidak boleh diubah tim.',
    ])
        ->assertSessionHasErrors(['progress', 'realization', 'notes']);

    $this->assertDatabaseHas('construction_progress', [
        'id' => $progress->id,
        'progress' => 25,
        'realization' => '12500000.00',
        'notes' => 'Realisasi dan catatan admin.',
    ]);

    expect(ConstructionProgressHistory::query()->where('construction_progress_id', $progress->id)->count())->toBe(1);
});

test('construction staff retain legacy progress until they select a detail', function () {
    $division = Division::firstOrCreate(
        ['slug' => 'pembangunan'],
        ['name' => 'Pembangunan', 'is_active' => true]
    );
    $user = User::factory()->create([
        'role' => 'staff_pembangunan',
        'division_id' => $division->id,
    ]);
    $property = Property::create(['name' => 'Perumahan Progress Lama']);
    $block = Block::create(['property_id' => $property->id, 'name' => 'A']);
    $lot = Lot::create([
        'block_id' => $block->id,
        'lot_number' => '04',
        'house_price' => 350000000,
    ]);
    $stage = $property->constructionStages()->create([
        'name' => 'Pondasi',
        'order' => 1,
        'max_progress' => 30,
    ]);
    $progress = ConstructionProgress::create([
        'lot_id' => $lot->id,
        'stage_id' => $stage->id,
        'progress' => 25,
        'updated_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->put(route('pembangunan.progress.records.update', [$property, $block, $lot, $progress]), [
            'stage_id' => $stage->id,
            'details_tracked' => 0,
        ])
        ->assertRedirect(route('pembangunan.progress.show', [$property, $block, $lot]));

    $this->assertDatabaseHas('construction_progress', [
        'id' => $progress->id,
        'progress' => 25,
        'details_tracked' => 0,
    ]);
});

test('admins can create progress with a valid realization history', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $property = Property::create(['name' => 'Perumahan Progress Admin']);
    $block = Block::create([
        'property_id' => $property->id,
        'name' => 'A',
    ]);
    $lot = Lot::create([
        'block_id' => $block->id,
        'lot_number' => '03',
        'house_price' => 350000000,
    ]);
    $stage = ConstructionStage::create([
        'property_id' => $property->id,
        'name' => 'Pondasi',
        'order' => 1,
        'min_progress' => 0,
        'max_progress' => 30,
        'is_active' => true,
    ]);
    $firstItem = $stage->items()->create([
        'name' => 'Pembersihan area',
        'order' => 1,
        'weight' => 1.5,
    ]);
    $secondItem = $stage->items()->create([
        'name' => 'Pengukuran lahan',
        'order' => 2,
        'weight' => 1.5,
    ]);

    $this->actingAs($admin)
        ->post(route('pembangunan.progress.store', [$property, $block, $lot]), [
            'stage_id' => $stage->id,
            'stage_item_ids' => [$firstItem->id, $secondItem->id],
            'details_tracked' => 1,
            'notes' => 'Progress awal.',
        ])
        ->assertRedirect(route('pembangunan.progress.show', [$property, $block, $lot]))
        ->assertSessionHas('success', 'Progress pembangunan berhasil ditambahkan.');

    $progress = ConstructionProgress::query()
        ->where('lot_id', $lot->id)
        ->where('stage_id', $stage->id)
        ->firstOrFail();

    $this->assertDatabaseHas('construction_progress', [
        'id' => $progress->id,
        'progress' => 10,
        'realization' => '0.00',
        'notes' => 'Progress awal.',
        'details_tracked' => 1,
    ]);
    $this->assertDatabaseHas('construction_progress_histories', [
        'construction_progress_id' => $progress->id,
        'progress' => 10,
        'realization' => '0.00',
        'previous_realization' => null,
    ]);
    $this->assertDatabaseHas('construction_progress_stage_items', [
        'construction_progress_id' => $progress->id,
        'construction_stage_item_id' => $firstItem->id,
    ]);
    $this->assertDatabaseHas('construction_progress_stage_items', [
        'construction_progress_id' => $progress->id,
        'construction_stage_item_id' => $secondItem->id,
    ]);
});

test('construction staff cannot apply a detail from another stage', function () {
    $division = Division::firstOrCreate(
        ['slug' => 'pembangunan'],
        ['name' => 'Pembangunan', 'is_active' => true]
    );
    $user = User::factory()->create([
        'role' => 'staff_pembangunan',
        'division_id' => $division->id,
    ]);
    $property = Property::create(['name' => 'Perumahan Detail Terbatas']);
    $block = Block::create(['property_id' => $property->id, 'name' => 'A']);
    $lot = Lot::create([
        'block_id' => $block->id,
        'lot_number' => '05',
        'house_price' => 350000000,
    ]);
    $firstStage = $property->constructionStages()->create([
        'name' => 'Tahap Pertama',
        'order' => 1,
        'max_progress' => 10,
    ]);
    $secondStage = $property->constructionStages()->create([
        'name' => 'Tahap Kedua',
        'order' => 2,
        'max_progress' => 10,
    ]);
    $foreignItem = $secondStage->items()->create([
        'name' => 'Rincian tahap kedua',
        'order' => 1,
        'weight' => 10,
    ]);

    $this->actingAs($user)
        ->post(route('pembangunan.progress.store', [$property, $block, $lot]), [
            'stage_id' => $firstStage->id,
            'stage_item_ids' => [$foreignItem->id],
            'details_tracked' => 1,
        ])
        ->assertSessionHasErrors(['stage_item_ids.0']);

    expect(ConstructionProgress::query()->where('lot_id', $lot->id)->exists())->toBeFalse();
});

test('construction staff can create progress for an admin-defined stage', function () {
    $division = Division::firstOrCreate(
        ['slug' => 'pembangunan'],
        ['name' => 'Pembangunan', 'is_active' => true]
    );
    $user = User::factory()->create([
        'role' => 'staff_pembangunan',
        'division_id' => $division->id,
    ]);
    $property = Property::create(['name' => 'Perumahan Progress Baru']);
    $block = Block::create([
        'property_id' => $property->id,
        'name' => 'A',
    ]);
    $lot = Lot::create([
        'block_id' => $block->id,
        'lot_number' => '02',
        'house_price' => 350000000,
    ]);
    $stage = ConstructionStage::create([
        'property_id' => $property->id,
        'name' => 'Struktur',
        'order' => 1,
        'min_progress' => 20,
        'max_progress' => 60,
        'max_progress' => 4,
        'is_active' => true,
    ]);
    $firstItem = $stage->items()->create([
        'name' => 'Pemasangan rangka',
        'order' => 1,
        'weight' => 1.4,
    ]);
    $secondItem = $stage->items()->create([
        'name' => 'Pemasangan atap',
        'order' => 2,
        'weight' => 2,
    ]);

    $this->actingAs($user)
        ->post(route('pembangunan.progress.store', [$property, $block, $lot]), [
            'stage_id' => $stage->id,
            'stage_item_ids' => [$firstItem->id],
            'details_tracked' => 1,
        ])
        ->assertRedirect(route('pembangunan.progress.show', [$property, $block, $lot]))
        ->assertSessionHas('success', 'Progress pembangunan berhasil ditambahkan.');

    $progress = ConstructionProgress::query()
        ->where('lot_id', $lot->id)
        ->where('stage_id', $stage->id)
        ->firstOrFail();
    $this->assertDatabaseHas('construction_progress', [
        'id' => $progress->id,
        'progress' => 35,
        'details_tracked' => 1,
        'realization' => '0.00',
        'updated_by' => $user->id,
    ]);
    $this->assertDatabaseHas('construction_progress_histories', [
        'construction_progress_id' => $progress->id,
        'lot_id' => $lot->id,
        'stage_id' => $stage->id,
        'progress' => 35,
        'previous_progress' => null,
    ]);

    $this->actingAs($user)
        ->put(route('pembangunan.progress.records.update', [$property, $block, $lot, $progress]), [
            'stage_id' => $stage->id,
            'stage_item_ids' => [$secondItem->id],
            'details_tracked' => 1,
        ])
        ->assertRedirect(route('pembangunan.progress.show', [$property, $block, $lot]))
        ->assertSessionHas('success', 'Progress pembangunan berhasil diperbarui.');

    $this->assertDatabaseHas('construction_progress', [
        'id' => $progress->id,
        'progress' => 50,
        'details_tracked' => 1,
        'realization' => '0.00',
        'notes' => null,
    ]);
    $this->get(route('pembangunan.progress.show', [$property, $block, $lot]))
        ->assertSee('2.00%');
    expect(ConstructionProgressHistory::query()->where('construction_progress_id', $progress->id)->count())->toBe(2);

    $this->put(route('pembangunan.progress.records.update', [$property, $block, $lot, $progress]), [
        'stage_id' => $stage->id,
        'details_tracked' => 1,
    ])
        ->assertRedirect(route('pembangunan.progress.show', [$property, $block, $lot]));

    $this->assertDatabaseHas('construction_progress', [
        'id' => $progress->id,
        'progress' => 0,
        'details_tracked' => 1,
    ]);
    $this->assertDatabaseMissing('construction_progress_stage_items', [
        'construction_progress_id' => $progress->id,
        'construction_stage_item_id' => $secondItem->id,
    ]);
    expect(ConstructionProgressHistory::query()->where('construction_progress_id', $progress->id)->count())->toBe(3);
});

test('construction staff can replace the current lot photo and see its captured progress in the archive', function () {
    Storage::fake('local');
    Storage::fake(ConstructionProgressPhoto::PUBLIC_PHOTO_DISK);
    $division = Division::firstOrCreate(
        ['slug' => 'pembangunan'],
        ['name' => 'Pembangunan', 'is_active' => true]
    );
    $user = User::factory()->create([
        'role' => 'staff_pembangunan',
        'division_id' => $division->id,
    ]);
    $property = Property::create(['name' => 'Perumahan Foto Progress']);
    $block = Block::create(['property_id' => $property->id, 'name' => 'A']);
    $lot = Lot::create([
        'block_id' => $block->id,
        'lot_number' => '01',
        'house_price' => 350000000,
    ]);
    $otherLot = Lot::create([
        'block_id' => $block->id,
        'lot_number' => '02',
        'house_price' => 350000000,
    ]);
    $stage = $property->constructionStages()->create([
        'name' => 'Pondasi',
        'order' => 1,
        'max_progress' => 60,
    ]);
    ConstructionProgress::create([
        'lot_id' => $lot->id,
        'stage_id' => $stage->id,
        'progress' => 50,
        'updated_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->post(route('pembangunan.progress.photos.store', [$property, $block, $lot]))
        ->assertSessionHasErrors('photo');

    expect(ConstructionProgressPhoto::query()->count())->toBe(0);

    $this->travelTo('2026-11-25 10:30:00');
    $this->post(route('pembangunan.progress.photos.store', [$property, $block, $lot]), [
        'photo' => UploadedFile::fake()->image('pondasi-awal.jpg'),
    ])->assertRedirect(route('pembangunan.progress.show', [$property, $block, $lot]));

    $firstPhoto = ConstructionProgressPhoto::query()->firstOrFail();
    $this->assertDatabaseHas('construction_progress_photos', [
        'id' => $firstPhoto->id,
        'lot_id' => $lot->id,
        'progress_percentage' => '30.00',
        'captured_by' => $user->id,
        'captured_at' => '2026-11-25 10:30:00',
        'archived_at' => null,
    ]);
    expect($firstPhoto->photo_path)
        ->toStartWith(ConstructionProgressPhoto::PUBLIC_PHOTO_DIRECTORY.'/');
    Storage::disk(ConstructionProgressPhoto::PUBLIC_PHOTO_DISK)->assertExists($firstPhoto->photo_path);

    $this->travelTo('2026-11-25 11:45:00');
    ConstructionProgress::query()
        ->where('lot_id', $lot->id)
        ->where('stage_id', $stage->id)
        ->update(['progress' => 80]);

    $this->post(route('pembangunan.progress.photos.store', [$property, $block, $lot]), [
        'photo' => UploadedFile::fake()->image('pondasi-lanjut.jpg'),
    ])->assertRedirect(route('pembangunan.progress.show', [$property, $block, $lot]));

    $latestPhoto = ConstructionProgressPhoto::query()
        ->whereNull('archived_at')
        ->firstOrFail();
    $this->assertDatabaseHas('construction_progress_photos', [
        'id' => $firstPhoto->id,
        'progress_percentage' => '30.00',
        'archived_at' => '2026-11-25 11:45:00',
    ]);
    $this->assertDatabaseHas('construction_progress_photos', [
        'id' => $latestPhoto->id,
        'progress_percentage' => '48.00',
        'captured_at' => '2026-11-25 11:45:00',
        'archived_at' => null,
    ]);

    $this->get(route('pembangunan.progress.show', [$property, $block, $lot]))
        ->assertSee('Foto progress terbaru · 48.00%')
        ->assertSee(asset($latestPhoto->photo_path), false)
        ->assertSee(route('pembangunan.progress.photos.destroy', [$property, $block, $lot, $latestPhoto]), false)
        ->assertDontSee(route('pembangunan.progress.photos.show', [$property, $block, $lot, $firstPhoto]), false);

    $this->get(route('pembangunan.progress.photos.archive', [$property, $block, $lot]))
        ->assertSee('30.00%')
        ->assertSee('25/11/2026 10:30')
        ->assertSee(asset($firstPhoto->photo_path), false)
        ->assertSee(route('pembangunan.progress.photos.destroy', [$property, $block, $lot, $firstPhoto]), false)
        ->assertDontSee('48.00%');

    $this->get(route('pembangunan.progress.photos.show', [$property, $block, $lot, $firstPhoto]))
        ->assertRedirect(asset($firstPhoto->photo_path));

    $this->get(route('pembangunan.progress.photos.show', [$property, $block, $otherLot, $firstPhoto]))
        ->assertNotFound();
});

test('legacy private lot photos are copied to the public photo directory when opened', function () {
    Storage::fake('local');
    Storage::fake(ConstructionProgressPhoto::PUBLIC_PHOTO_DISK);
    $division = Division::firstOrCreate(
        ['slug' => 'pembangunan'],
        ['name' => 'Pembangunan', 'is_active' => true]
    );
    $user = User::factory()->create([
        'role' => 'staff_pembangunan',
        'division_id' => $division->id,
    ]);
    $property = Property::create(['name' => 'Perumahan Foto Legacy']);
    $block = Block::create(['property_id' => $property->id, 'name' => 'A']);
    $lot = Lot::create([
        'block_id' => $block->id,
        'lot_number' => '01',
        'house_price' => 350000000,
    ]);
    $legacyPath = 'construction-progress-photos/legacy.jpg';
    $legacyContents = 'legacy-photo-content';
    Storage::disk('local')->put($legacyPath, $legacyContents);
    $photo = ConstructionProgressPhoto::create([
        'lot_id' => $lot->id,
        'photo_path' => $legacyPath,
        'progress_percentage' => 25,
        'captured_at' => now(),
        'captured_by' => $user->id,
    ]);

    $publicPath = ConstructionProgressPhoto::PUBLIC_PHOTO_DIRECTORY.'/legacy.jpg';

    $this->actingAs($user)
        ->get(route('pembangunan.progress.photos.show', [$property, $block, $lot, $photo]))
        ->assertRedirect(asset($publicPath));

    expect($photo->fresh()->photo_path)->toBe($publicPath);
    expect(Storage::disk(ConstructionProgressPhoto::PUBLIC_PHOTO_DISK)->get($publicPath))
        ->toBe($legacyContents);
});

test('construction staff can delete archived photos from the archive and current photos from the progress preview', function () {
    Storage::fake(ConstructionProgressPhoto::PUBLIC_PHOTO_DISK);
    Storage::fake('local');
    $division = Division::firstOrCreate(
        ['slug' => 'pembangunan'],
        ['name' => 'Pembangunan', 'is_active' => true]
    );
    $user = User::factory()->create([
        'role' => 'staff_pembangunan',
        'division_id' => $division->id,
    ]);
    $property = Property::create(['name' => 'Perumahan Hapus Foto']);
    $block = Block::create(['property_id' => $property->id, 'name' => 'A']);
    $lot = Lot::create([
        'block_id' => $block->id,
        'lot_number' => '01',
        'house_price' => 350000000,
    ]);
    $archivedPath = ConstructionProgressPhoto::PUBLIC_PHOTO_DIRECTORY.'/archived.jpg';
    $currentPath = ConstructionProgressPhoto::PUBLIC_PHOTO_DIRECTORY.'/current.jpg';
    $legacyPath = 'construction-progress-photos/legacy.jpg';
    Storage::disk(ConstructionProgressPhoto::PUBLIC_PHOTO_DISK)->put($archivedPath, 'archived photo');
    Storage::disk(ConstructionProgressPhoto::PUBLIC_PHOTO_DISK)->put($currentPath, 'current photo');
    Storage::disk('local')->put($legacyPath, 'legacy photo');
    $archivedPhoto = ConstructionProgressPhoto::create([
        'lot_id' => $lot->id,
        'photo_path' => $archivedPath,
        'progress_percentage' => 20,
        'captured_at' => '2026-11-25 10:00:00',
        'captured_by' => $user->id,
        'archived_at' => '2026-11-25 11:00:00',
    ]);
    $currentPhoto = ConstructionProgressPhoto::create([
        'lot_id' => $lot->id,
        'photo_path' => $currentPath,
        'progress_percentage' => 30,
        'captured_at' => '2026-11-25 11:00:00',
        'captured_by' => $user->id,
    ]);
    $legacyPhoto = ConstructionProgressPhoto::create([
        'lot_id' => $lot->id,
        'photo_path' => $legacyPath,
        'progress_percentage' => 15,
        'captured_at' => '2026-11-24 10:00:00',
        'captured_by' => $user->id,
        'archived_at' => '2026-11-25 09:00:00',
    ]);

    $this->actingAs($user)
        ->delete(route('pembangunan.progress.photos.destroy', [$property, $block, $lot, $archivedPhoto]))
        ->assertRedirect(route('pembangunan.progress.photos.archive', [$property, $block, $lot]))
        ->assertSessionHas('success', 'Foto progress berhasil dihapus.');

    $this->assertDatabaseMissing('construction_progress_photos', ['id' => $archivedPhoto->id]);
    Storage::disk(ConstructionProgressPhoto::PUBLIC_PHOTO_DISK)->assertMissing($archivedPath);

    $this->delete(route('pembangunan.progress.photos.destroy', [$property, $block, $lot, $currentPhoto]))
        ->assertRedirect(route('pembangunan.progress.show', [$property, $block, $lot]));

    $this->assertDatabaseMissing('construction_progress_photos', ['id' => $currentPhoto->id]);
    Storage::disk(ConstructionProgressPhoto::PUBLIC_PHOTO_DISK)->assertMissing($currentPath);

    $this->delete(route('pembangunan.progress.photos.destroy', [$property, $block, $lot, $legacyPhoto]))
        ->assertRedirect(route('pembangunan.progress.photos.archive', [$property, $block, $lot]));

    $this->assertDatabaseMissing('construction_progress_photos', ['id' => $legacyPhoto->id]);
    Storage::disk('local')->assertMissing($legacyPath);
});

test('construction staff cannot delete a photo belonging to another lot and receives 404', function () {
    Storage::fake(ConstructionProgressPhoto::PUBLIC_PHOTO_DISK);
    $division = Division::firstOrCreate(
        ['slug' => 'pembangunan'],
        ['name' => 'Pembangunan', 'is_active' => true]
    );
    $user = User::factory()->create([
        'role' => 'staff_pembangunan',
        'division_id' => $division->id,
    ]);
    $property = Property::create(['name' => 'Perumahan Scope Foto']);
    $block = Block::create(['property_id' => $property->id, 'name' => 'A']);
    $lot = Lot::create([
        'block_id' => $block->id,
        'lot_number' => '01',
        'house_price' => 350000000,
    ]);
    $otherLot = Lot::create([
        'block_id' => $block->id,
        'lot_number' => '02',
        'house_price' => 350000000,
    ]);
    $photoPath = ConstructionProgressPhoto::PUBLIC_PHOTO_DIRECTORY.'/other-lot.jpg';
    Storage::disk(ConstructionProgressPhoto::PUBLIC_PHOTO_DISK)->put($photoPath, 'photo');
    $photo = ConstructionProgressPhoto::create([
        'lot_id' => $otherLot->id,
        'photo_path' => $photoPath,
        'progress_percentage' => 25,
        'captured_at' => now(),
        'captured_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->delete(route('pembangunan.progress.photos.destroy', [$property, $block, $lot, $photo]))
        ->assertNotFound();

    $this->assertDatabaseHas('construction_progress_photos', ['id' => $photo->id]);
    Storage::disk(ConstructionProgressPhoto::PUBLIC_PHOTO_DISK)->assertExists($photoPath);
});

test('construction staff can report zero percent on a later stage before earlier work is complete', function () {
    $division = Division::firstOrCreate(
        ['slug' => 'pembangunan'],
        ['name' => 'Pembangunan', 'is_active' => true]
    );
    $user = User::factory()->create([
        'role' => 'staff_pembangunan',
        'division_id' => $division->id,
    ]);
    $property = Property::create(['name' => 'Perumahan Progress Tidak Berurutan']);
    $block = Block::create(['property_id' => $property->id, 'name' => 'A']);
    $lot = Lot::create([
        'block_id' => $block->id,
        'lot_number' => '05',
        'house_price' => 350000000,
    ]);
    $property->constructionStages()->create([
        'name' => 'Tahap Awal',
        'order' => 1,
        'max_progress' => 40,
    ]);
    $laterStage = $property->constructionStages()->create([
        'name' => 'Tahap Lanjutan',
        'order' => 2,
        'min_progress' => 50,
        'max_progress' => 100,
        'max_progress' => 60,
    ]);
    $laterStage->items()->create([
        'name' => 'Pekerjaan belum dimulai',
        'order' => 1,
        'weight' => 60,
    ]);

    $this->actingAs($user)
        ->post(route('pembangunan.progress.store', [$property, $block, $lot]), [
            'stage_id' => $laterStage->id,
            'details_tracked' => 1,
        ])
        ->assertRedirect(route('pembangunan.progress.show', [$property, $block, $lot]))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('construction_progress', [
        'lot_id' => $lot->id,
        'stage_id' => $laterStage->id,
        'progress' => 0,
    ]);
    $this->get(route('pembangunan.progress.show', [$property, $block, $lot]))
        ->assertSee('Persen Progress')
        ->assertSee('0.00%');
});

test('deleting current lot progress preserves its history', function () {
    $division = Division::firstOrCreate(
        ['slug' => 'pembangunan'],
        ['name' => 'Pembangunan', 'is_active' => true]
    );
    $user = User::factory()->create([
        'role' => 'staff_pembangunan',
        'division_id' => $division->id,
    ]);
    $property = Property::create(['name' => 'Perumahan Hapus Progress']);
    $block = Block::create([
        'property_id' => $property->id,
        'name' => 'A',
    ]);
    $lot = Lot::create([
        'block_id' => $block->id,
        'lot_number' => '03',
        'house_price' => 350000000,
    ]);
    $stage = ConstructionStage::create([
        'property_id' => $property->id,
        'name' => 'Pondasi',
        'order' => 1,
        'min_progress' => 1,
        'max_progress' => 30,
        'is_active' => true,
    ]);
    $progress = ConstructionProgress::create([
        'lot_id' => $lot->id,
        'stage_id' => $stage->id,
        'progress' => 25,
        'realization' => 12500000,
        'updated_by' => $user->id,
        'notes' => 'Progress awal.',
    ]);
    ConstructionProgressHistory::create([
        'construction_progress_id' => $progress->id,
        'lot_id' => $lot->id,
        'stage_id' => $stage->id,
        'progress' => 25,
        'previous_progress' => null,
        'realization' => 12500000,
        'previous_realization' => null,
        'updated_by' => $user->id,
        'notes' => 'Riwayat yang harus tetap ada.',
    ]);

    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($user)
        ->delete(route('pembangunan.progress.records.destroy', [$property, $block, $lot, $progress]))
        ->assertForbidden();

    $this->assertDatabaseHas('construction_progress', ['id' => $progress->id]);

    $this->actingAs($admin)
        ->delete(route('pembangunan.progress.records.destroy', [$property, $block, $lot, $progress]))
        ->assertRedirect(route('pembangunan.progress.show', [$property, $block, $lot]))
        ->assertSessionHas('success', 'Progress pembangunan dihapus. Riwayat perubahan tetap tersimpan.');

    $this->assertDatabaseMissing('construction_progress', [
        'id' => $progress->id,
    ]);
    $this->assertDatabaseHas('construction_progress_histories', [
        'construction_progress_id' => null,
        'lot_id' => $lot->id,
        'stage_id' => $stage->id,
        'notes' => 'Riwayat yang harus tetap ada.',
    ]);
    $this->assertDatabaseHas('activity_logs', [
        'action' => 'construction_progress.deleted',
        'subject_type' => ConstructionProgress::class,
        'subject_id' => $progress->id,
    ]);
    $this->get(route('pembangunan.progress.show', [$property, $block, $lot]))
        ->assertSee('Riwayat yang harus tetap ada.')
        ->assertSee('Pondasi');
});

test('lot progress screens calculate the progress value from weighted progress and the lot budget', function () {
    $division = Division::firstOrCreate(
        ['slug' => 'pembangunan'],
        ['name' => 'Pembangunan', 'is_active' => true]
    );
    $user = User::factory()->create([
        'role' => 'staff_pembangunan',
        'division_id' => $division->id,
    ]);
    $property = Property::create(['name' => 'Perumahan Total Realisasi']);
    $block = Block::create([
        'property_id' => $property->id,
        'name' => 'A',
    ]);
    $lot = Lot::create([
        'block_id' => $block->id,
        'lot_number' => '04',
        'house_price' => 350000000,
        'construction_realization' => 60000000,
    ]);
    Budget::create([
        'property_id' => $property->id,
        'lot_id' => $lot->id,
        'purpose' => 'pembangunan',
        'name' => 'RAB Kavling',
        'category' => 'Struktur',
        'amount' => 200000000,
    ]);
    $firstStage = $property->constructionStages()->create([
        'name' => 'Pondasi',
        'order' => 1,
        'min_progress' => 1,
        'max_progress' => 50,
    ]);
    $secondStage = $property->constructionStages()->create([
        'name' => 'Struktur',
        'order' => 2,
        'min_progress' => 51,
        'max_progress' => 50,
    ]);

    ConstructionProgress::create([
        'lot_id' => $lot->id,
        'stage_id' => $firstStage->id,
        'progress' => 30,
        'realization' => 20000000,
        'updated_by' => $user->id,
    ]);
    ConstructionProgress::create([
        'lot_id' => $lot->id,
        'stage_id' => $secondStage->id,
        'progress' => 70,
        'realization' => 40000000,
        'updated_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('pembangunan.progress.index'))
        ->assertSee('Persen Progress')
        ->assertSee('Nilai Progress')
        ->assertSee('50.00%')
        ->assertSee('Rp 100.000.000')
        ->assertDontSee('Rp 60.000.000');

    $this->get(route('pembangunan.progress.show', [$property, $block, $lot]))
        ->assertSee('Persen Progress')
        ->assertSee('Nilai Progress')
        ->assertSee('50.00%')
        ->assertSee('Rp 100.000.000')
        ->assertDontSee('name="construction_realization"', false);
});

test('admins cannot manually edit the calculated lot progress value', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $property = Property::create(['name' => 'Perumahan Realisasi Total']);
    $block = Block::create([
        'property_id' => $property->id,
        'name' => 'A',
    ]);
    $lot = Lot::create([
        'block_id' => $block->id,
        'lot_number' => '05',
        'house_price' => 350000000,
        'construction_realization' => 10000000,
    ]);
    Budget::create([
        'property_id' => $property->id,
        'lot_id' => $lot->id,
        'purpose' => 'pembangunan',
        'name' => 'RAB Kavling',
        'category' => 'Struktur',
        'amount' => 100000000,
    ]);
    $stage = $property->constructionStages()->create([
        'name' => 'Pondasi',
        'order' => 1,
        'min_progress' => 0,
        'max_progress' => 100,
    ]);
    ConstructionProgress::create([
        'lot_id' => $lot->id,
        'stage_id' => $stage->id,
        'progress' => 25,
        'realization' => 10000000,
        'updated_by' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->get(route('pembangunan.progress.show', [$property, $block, $lot]))
        ->assertSee('Nilai Progress')
        ->assertSee('Rp 25.000.000')
        ->assertDontSee('name="construction_realization"', false);
});
