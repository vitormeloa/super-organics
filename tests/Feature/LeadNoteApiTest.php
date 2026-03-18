<?php

use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('an authenticated user can create a note for a lead', function () {
    $user = User::query()->create([
        'name' => 'Sales Rep',
        'email' => 'rep@example.com',
        'password' => 'password',
    ]);

    $lead = Lead::query()->create([
        'name' => 'Green Earth Market',
        'assigned_user_id' => $user->id,
    ]);

    $response = $this->actingAs($user)->postJson("/api/leads/{$lead->id}/notes", [
        'note' => 'Buyer wants to review wholesale pricing.',
    ]);

    $response
        ->assertCreated()
        ->assertJsonPath('lead_id', $lead->id)
        ->assertJsonPath('user_id', $user->id)
        ->assertJsonPath('note', 'Buyer wants to review wholesale pricing.')
        ->assertJsonPath('lead.name', 'Green Earth Market')
        ->assertJsonPath('user.email', $user->email);

    $this->assertDatabaseHas('lead_notes', [
        'lead_id' => $lead->id,
        'user_id' => $user->id,
        'note' => 'Buyer wants to review wholesale pricing.',
    ]);
});

test('note is required', function () {
    $user = User::query()->create([
        'name' => 'Sales Rep',
        'email' => 'rep@example.com',
        'password' => 'password',
    ]);

    $lead = Lead::query()->create([
        'name' => 'Green Earth Market',
        'assigned_user_id' => $user->id,
    ]);

    $response = $this->actingAs($user)->postJson("/api/leads/{$lead->id}/notes", [
        'note' => '',
    ]);

    $response
        ->assertUnprocessable()
        ->assertJsonValidationErrors('note');
});

test('guest requests are rejected', function () {
    $lead = Lead::query()->create([
        'name' => 'Green Earth Market',
    ]);

    $response = $this->postJson("/api/leads/{$lead->id}/notes", [
        'note' => 'Buyer wants to review wholesale pricing.',
    ]);

    $response
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');
});
