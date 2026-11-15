<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RequestCategoryRequest;
use App\Http\Resources\RequestCategoryResource;
use App\Models\ActivityLog;
use App\Models\RequestCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class RequestCategoryController extends Controller
{
    /**
     * List the request categories.
     */
    public function index(): Response
    {
        return Inertia::render('admin/categories/Index', [
            'categories' => RequestCategoryResource::collection(
                RequestCategory::query()->withCount('serviceRequests')->orderBy('name')->get(),
            )->resolve(),
        ]);
    }

    /**
     * Create a request category.
     */
    public function store(RequestCategoryRequest $request): RedirectResponse
    {
        $category = RequestCategory::create([
            ...$request->validated(),
            'slug' => Str::slug($request->validated('name')),
        ]);

        ActivityLog::record('category.created', "Created the {$category->name} category.", $category);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Category {$category->name} created."]);

        return to_route('admin.categories.index');
    }

    /**
     * Update a request category.
     */
    public function update(RequestCategoryRequest $request, RequestCategory $category): RedirectResponse
    {
        $category->update([
            ...$request->validated(),
            'slug' => Str::slug($request->validated('name')),
        ]);

        ActivityLog::record('category.updated', "Updated the {$category->name} category.", $category);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Category {$category->name} updated."]);

        return to_route('admin.categories.index');
    }

    /**
     * Delete a category that has never been used.
     */
    public function destroy(RequestCategory $category): RedirectResponse
    {
        if ($category->serviceRequests()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => "{$category->name} has requests filed under it. Deactivate it instead."]);

            return to_route('admin.categories.index');
        }

        $category->delete();

        ActivityLog::record('category.deleted', "Deleted the {$category->name} category.");

        Inertia::flash('toast', ['type' => 'success', 'message' => "Category {$category->name} deleted."]);

        return to_route('admin.categories.index');
    }
}
