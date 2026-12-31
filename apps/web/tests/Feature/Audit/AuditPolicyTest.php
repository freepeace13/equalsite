<?php

use App\Models\User;
use App\Policies\AuditPolicy;
use App\Value\Status;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a user can view their own audit', function () {
    $user = User::factory()->create();
    $audit = makeUserAudit($user, 'owned', 'acme.com', Status::Completed);

    expect((new AuditPolicy)->view($user, $audit))->toBeTrue();
});

test('a user cannot view another user\'s audit', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $audit = makeUserAudit($owner, 'owned', 'acme.com', Status::Completed);

    expect((new AuditPolicy)->view($other, $audit))->toBeFalse();
});

test('create is denied while a queued audit is already in flight', function () {
    $user = User::factory()->create();
    makeUserAudit($user, 'in-flight', 'acme.com', Status::Queued);

    expect((new AuditPolicy)->create($user))->toBeFalse();
});

test('create is denied while a started audit is already in flight', function () {
    $user = User::factory()->create();
    makeUserAudit($user, 'in-flight', 'acme.com', Status::Started);

    expect((new AuditPolicy)->create($user))->toBeFalse();
});

test('the in-flight check does not block on an audit that already finished', function () {
    $user = User::factory()->create();
    makeUserAudit($user, 'finished', 'acme.com', Status::Completed);

    expect((new AuditPolicy)->create($user))->toBeTrue();
});

test('a user is allowed to create their very first audit', function () {
    $user = User::factory()->create();

    expect((new AuditPolicy)->create($user))->toBeTrue();
});
