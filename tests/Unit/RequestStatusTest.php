<?php

use App\Enums\RequestStatus;

test('officers follow the maintenance workflow', function (RequestStatus $from, array $allowed) {
    expect($from->officerTransitions())->toBe($allowed);
})->with([
    'assigned' => [RequestStatus::Assigned, [RequestStatus::InProgress, RequestStatus::OnHold]],
    'in progress' => [RequestStatus::InProgress, [RequestStatus::OnHold, RequestStatus::Completed]],
    'on hold' => [RequestStatus::OnHold, [RequestStatus::InProgress, RequestStatus::Completed]],
    'pending' => [RequestStatus::Pending, []],
    'completed' => [RequestStatus::Completed, []],
    'cancelled' => [RequestStatus::Cancelled, []],
]);

test('administrators may override the workflow except for assigning', function () {
    $transitions = RequestStatus::InProgress->administratorTransitions();

    expect($transitions)
        ->not->toContain(RequestStatus::InProgress)
        ->not->toContain(RequestStatus::Assigned)
        ->toContain(RequestStatus::Completed, RequestStatus::Cancelled, RequestStatus::Pending, RequestStatus::OnHold);
});

test('requesters may only cancel work that has not started', function (RequestStatus $status, bool $cancellable) {
    expect($status->isCancellableByRequester())->toBe($cancellable);
})->with([
    [RequestStatus::Pending, true],
    [RequestStatus::Assigned, true],
    [RequestStatus::InProgress, false],
    [RequestStatus::OnHold, false],
    [RequestStatus::Completed, false],
    [RequestStatus::Cancelled, false],
]);

test('completed and cancelled requests are closed', function () {
    $closed = array_filter(RequestStatus::cases(), fn (RequestStatus $status) => $status->isClosed());

    expect(array_values($closed))->toBe([RequestStatus::Completed, RequestStatus::Cancelled])
        ->and(RequestStatus::open())->toHaveCount(4);
});
