<?php

use App\Models\User;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/profile');

    $response->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    $this->assertSame('Test User', $user->name);
    $this->assertSame('test@example.com', $user->email);
    $this->assertNull($user->email_verified_at);
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $this->assertNotNull($user->refresh()->email_verified_at);
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete('/profile', [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
    $this->assertNull($user->fresh());
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->delete('/profile', [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrorsIn('userDeletion', 'password')
        ->assertRedirect('/profile');

    $this->assertNotNull($user->fresh());
});

test('vendor can update operational details, phone number and bank account', function () {
    $user = User::factory()->create([
        'role' => 'vendor',
    ]);

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->patch('/profile/detail', [
            'nama_katering' => 'Katering Barokah Mantap',
            'kontak_pic' => '081298765432',
            'alamat' => 'Jl. Pendidikan No. 45',
            'bank_name' => 'BCA',
            'bank_account' => '8880192837',
            'bank_account_name' => 'KATERING BAROKAH',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    expect($user->bank_name)->toBe('BCA');
    expect($user->bank_account)->toBe('8880192837');
    expect($user->bank_account_name)->toBe('KATERING BAROKAH');

    expect($user->vendor)->not->toBeNull();
    expect($user->vendor->nama_katering)->toBe('Katering Barokah Mantap');
    expect($user->vendor->kontak_pic)->toBe('081298765432');
    expect($user->vendor->alamat)->toBe('Jl. Pendidikan No. 45');
});

test('driver can update operational details, phone number and bank account', function () {
    $user = User::factory()->create([
        'role' => 'driver',
    ]);

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->patch('/profile/detail', [
            'no_telepon' => '085712345678',
            'nomor_sim' => 'SIM-1234567890',
            'plat_nomor' => 'B 1234 ABC',
            'jenis_kendaraan' => 'Toyota Avanza',
            'kapasitas_kursi' => 7,
            'kontak_darurat' => '081200001111',
            'bank_name' => 'Bank Mandiri',
            'bank_account' => '1370001234567',
            'bank_account_name' => 'BRYAN DRIVER',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    expect($user->bank_name)->toBe('Bank Mandiri');
    expect($user->bank_account)->toBe('1370001234567');
    expect($user->bank_account_name)->toBe('BRYAN DRIVER');

    expect($user->driver)->not->toBeNull();
    expect($user->driver->no_telepon)->toBe('085712345678');
    expect($user->driver->plat_nomor)->toBe('B 1234 ABC');
    expect($user->driver->jenis_kendaraan)->toBe('Toyota Avanza');
});
