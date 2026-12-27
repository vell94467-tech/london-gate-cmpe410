<?php
namespace App\Http\Controllers;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
class AuthController extends Controller {
    public function create(Request $request) {
        return $request->user() ? redirect('/admin/dashboard.php') : Inertia::render('Auth/Login');
    }
    public function store(LoginRequest $request) {
        $data = $request->validated();
        $user = User::where('username', $data['username'])->first();
        if (!$user || !Hash::check($data['password'], $user->password))
            throw ValidationException::withMessages(['username' => 'Invalid username or password.']);
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put(['user_id' => $user->id, 'username' => $user->username, 'full_name' => $user->full_name, 'role' => $user->role]);
        if ($user->role === 'admin') $request->session()->put('admin_id', $user->id);
        return redirect('/admin/dashboard.php');
    }
    public function destroy(Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/admin/login.php');
    }
}
