@extends('layouts.guest')

@section('content')
    <h2 class="mb-1 text-sm font-semibold">Iniciar sesión</h2>
    <p class="mb-5 text-xs app-muted">Accede a tu workspace de planos y checklists.</p>

    @if ($errors->any())
        <div class="mb-4 rounded-md border border-red-500/40 bg-red-500/10 px-3 py-2 text-xs text-red-400">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="mb-1 block text-xs font-medium app-muted">Correo</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                   class="w-full rounded-md border bg-transparent px-3 py-2 text-sm outline-none focus:border-emerald-500 app-border">
        </div>
        <div>
            <label for="password" class="mb-1 block text-xs font-medium app-muted">Contraseña</label>
            <input id="password" name="password" type="password" required
                   class="w-full rounded-md border bg-transparent px-3 py-2 text-sm outline-none focus:border-emerald-500 app-border">
        </div>
        <label class="flex items-center gap-2 text-xs app-muted">
            <input type="checkbox" name="remember" class="rounded accent-emerald-500">
            Mantener sesión abierta
        </label>
        <button type="submit"
                class="bg-brand w-full rounded-md px-3 py-2 text-sm font-medium tracking-wide transition">
            Entrar al estudio
        </button>
    </form>

    @if($allowRegistration)
        <p class="mt-4 text-center text-xs app-muted">
            ¿Sin cuenta? <a href="{{ route('register') }}" class="text-emerald-500 hover:underline">Crear cuenta</a>
        </p>
    @endif
@endsection
