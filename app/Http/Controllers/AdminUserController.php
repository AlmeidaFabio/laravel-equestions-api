<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query();

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $role = (string) $request->query('role');
            if (in_array($role, ['user', 'moderator', 'admin'], true)) {
                $query->where('role', $role);
            }
        }

        $perPage = min(max($request->integer('per_page', 20), 1), 100);

        $users = $query->orderBy('id')
            ->paginate($perPage)
            ->through(fn (User $user) => $this->serializeUser($user));

        return response()->json($users);
    }

    public function updateRole(Request $request, User $user)
    {
        $validated = $request->validate([
            'role' => ['required', 'string', 'in:user,moderator,admin'],
        ]);

        if ($request->user()->is($user)) {
            throw ValidationException::withMessages([
                'role' => ['Você não pode alterar o próprio papel.'],
            ]);
        }

        $user->role = $validated['role'];
        $user->save();

        return response()->json(['user' => $this->serializeUser($user->refresh())]);
    }

    public function destroy(Request $request, User $user)
    {
        if ($request->user()->is($user)) {
            throw ValidationException::withMessages([
                'user' => ['Você não pode excluir a própria conta por esta tela.'],
            ]);
        }

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->delete();
        });

        return response()->json(null, 204);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'created_at' => $user->created_at?->toISOString(),
            'updated_at' => $user->updated_at?->toISOString(),
        ];
    }
}
