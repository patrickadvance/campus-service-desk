<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RoleType;
use App\Http\Controllers\Controller;
use App\Http\Resources\RequestCategoryResource;
use App\Http\Resources\UserResource;
use App\Models\RequestCategory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LookupController extends Controller
{
    /**
     * List the active request categories.
     */
    public function categories(): AnonymousResourceCollection
    {
        return RequestCategoryResource::collection(RequestCategory::query()->active()->orderBy('name')->get());
    }

    /**
     * List the active maintenance officers (administrators only).
     */
    public function officers(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()->isAdministrator(), 403, 'Only administrators can list maintenance officers.');

        return UserResource::collection(
            User::query()->active()->withRole(RoleType::MaintenanceOfficer)->with('role')->orderBy('name')->get(),
        );
    }
}
