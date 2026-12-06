<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    use ApiResponse;
    public function index(Request $request): View
    {
        $users = User::query()
            ->when($request->query('role'), fn ($q, $role) => $q->where('role', $role))
            ->when($request->query('q'), function ($q, $term) {
                $q->where(fn ($sub) => $sub->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"));
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function toggleActive(Request $request, User $user): JsonResponse|RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return $this->errorResponse($request, 'You cannot deactivate your own account.', 422, [
                'user' => ['You cannot deactivate your own account.'],
            ]);
        }

        $user->update(['is_active' => ! $user->is_active]);
        $msg = $user->is_active
            ? __('messages.admin.user_toggled_on', ['name' => $user->name])
            : __('messages.admin.user_toggled_off', ['name' => $user->name]);

        return $this->successResponse($request, $msg, [
            'id' => $user->id,
            'is_active' => (bool) $user->is_active,
        ]);
    }

    public function destroy(Request $request, User $user): JsonResponse|RedirectResponse
    {
        if ($user->isAdmin()) {
            return $this->errorResponse($request, 'Cannot delete admin user.', 403, [
                'user' => ['Cannot delete admin user.'],
            ]);
        }

        $id = $user->id;
        $name = $user->name;
        $user->delete();

        return $this->successResponse($request, __('messages.admin.user_deleted', ['name' => $name]), ['id' => $id]);
    }
}
