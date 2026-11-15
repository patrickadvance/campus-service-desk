<?php

use App\Enums\RequestStatus;
use App\Models\ActivityLog;
use App\Models\RequestCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('administrators can add a request category', function () {
    $this->actingAs(User::factory()->administrator()->create())
        ->post(route('admin.categories.store'), ['name' => 'Security', 'description' => 'Locks and CCTV', 'is_active' => '1'])
        ->assertRedirect(route('admin.categories.index'));

    $this->assertDatabaseHas('request_categories', ['name' => 'Security', 'slug' => 'security', 'is_active' => true]);
});

test('category names must be unique', function () {
    RequestCategory::factory()->create(['name' => 'Plumbing']);

    $this->actingAs(User::factory()->administrator()->create())
        ->post(route('admin.categories.store'), ['name' => 'Plumbing', 'is_active' => '1'])
        ->assertSessionHasErrors('name');
});

test('categories that have requests cannot be deleted', function () {
    $category = RequestCategory::factory()->create();
    ServiceRequest::factory()->for($category, 'category')->create();

    $this->actingAs(User::factory()->administrator()->create())
        ->delete(route('admin.categories.destroy', $category))
        ->assertRedirect(route('admin.categories.index'));

    $this->assertModelExists($category);
});

test('unused categories can be deleted', function () {
    $category = RequestCategory::factory()->create();

    $this->actingAs(User::factory()->administrator()->create())
        ->delete(route('admin.categories.destroy', $category));

    $this->assertModelMissing($category);
});

test('the report summarises requests in the chosen period', function () {
    $officer = User::factory()->maintenanceOfficer()->create();
    ServiceRequest::factory()->assignedTo($officer, RequestStatus::Completed)->create([
        'created_at' => now()->subDays(2),
        'completed_at' => now()->subDays(1),
    ]);
    ServiceRequest::factory()->create(['created_at' => now()->subDays(3)]);
    ServiceRequest::factory()->create(['created_at' => now()->subDays(90)]);

    $this->actingAs(User::factory()->administrator()->create())
        ->get(route('reports.index', ['from' => now()->subDays(7)->toDateString(), 'to' => now()->toDateString()]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('reports/Index')
            ->where('report.totals.total', 2)
            ->where('report.totals.completion_rate', 50)
            ->where('report.totals.average_resolution_hours', 24)
            ->where('report.officerWorkload.0.completed_jobs', 1));
});

test('the report period must be valid', function () {
    $this->actingAs(User::factory()->administrator()->create())
        ->get(route('reports.index', ['from' => '2026-05-10', 'to' => '2026-05-01']))
        ->assertSessionHasErrors('to');
});

test('the report can be exported to csv', function () {
    ServiceRequest::factory()->count(2)->create();

    $response = $this->actingAs(User::factory()->administrator()->create())->get(route('reports.export'));

    $response->assertOk()->assertDownload();
    expect($response->streamedContent())
        ->toContain('Campus Service Desk Report')
        ->toContain('"Total requests",2');
});

test('the audit trail can be filtered by action', function () {
    $administrator = User::factory()->administrator()->create();
    ActivityLog::factory()->create(['action' => 'auth.login']);
    ActivityLog::factory()->create(['action' => 'service_request.created', 'description' => 'Submitted SR-1']);

    $this->actingAs($administrator)
        ->get(route('admin.activity.index', ['action' => 'service_request.created']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 1)
            ->where('logs.data.0.description', 'Submitted SR-1'));
});
