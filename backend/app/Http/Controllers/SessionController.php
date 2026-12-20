<?php

namespace App\Http\Controllers;

use App\Modules\AI\LocalModel;
use App\Modules\Auth\AccountRepository;
use App\Modules\Training\TrainingRepository;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    public function start(Request $request, AccountRepository $accounts): array
    {
        $register = $request->is('*/register');
        $request->merge(['email' => strtolower($request->validate(['email' => 'required|string'])['email'])]);
        $data = $request->validate(['email' => 'required|string|email|max:254'.($register ? '|unique:users' : ''), 'password' => 'required|string|min:8|max:72'] + ($register ? ['name' => 'required|string|max:80'] : []));
        if ($register) {
            Auth::guard('web')->login($accounts->register($data));
        } elseif (! Auth::guard('web')->attempt($data)) {
            throw ValidationException::withMessages(['email' => 'Incorrect email or password.']);
        }
        $request->session()->regenerate();

        return $this->me($request);
    }

    public function me(Request $request): array
    {
        $adapter = app(TrainingRepository::class)->active($request->user()->id);
        $local = config('writing.provider') !== 'openai';

        $models = $local ? array_map(fn (string $id): array => ['id' => $id, 'name' => LocalModel::name($id)], LocalModel::available()) : [];
        if ($local && $adapter) {
            $models[] = ['id' => LocalModel::PERSONAL, 'name' => 'Qwen 0.5B · personal LoRA'];
        }

        return ['models' => $models, 'model' => $adapter ? LocalModel::PERSONAL : config('writing.local_model'), 'user' => $request->user()->only('name', 'email'), 'modes' => config('writing.modes'), 'intensities' => array_keys(config('writing.intensities')), 'local' => $local, 'localModel' => $local ? ($adapter ? 'Qwen 0.5B · personal LoRA' : LocalModel::name()) : null, 'configured' => $local ? LocalModel::installed() : filled(config('writing.key'))];
    }

    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
