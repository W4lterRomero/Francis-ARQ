@extends('layouts.guest')

@section('content')
    <h2 class="mb-1 text-sm font-semibold">Crear cuenta</h2>
    <p class="mb-5 text-xs app-muted">Registra un nuevo usuario para Francis Planos.</p>

    @if ($errors->any())
        <div class="mb-4 rounded-md border border-red-500/40 bg-red-500/10 px-3 py-2 text-xs text-red-400">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('register.post') }}" class="space-y-3.5">
        @csrf
        <div>
            <label for="name" class="mb-1 block text-xs font-medium app-muted">Nombre</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus
                   class="w-full rounded-md border bg-transparent px-3 py-2 text-sm outline-none focus:border-emerald-500 app-border">
        </div>
        <div>
            <label for="email" class="mb-1 block text-xs font-medium app-muted">Correo</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required
                   class="w-full rounded-md border bg-transparent px-3 py-2 text-sm outline-none focus:border-emerald-500 app-border">
        </div>
        <div>
            <label for="password" class="mb-1 block text-xs font-medium app-muted">Contraseña</label>
            <input id="password" name="password" type="password" required
                   class="w-full rounded-md border bg-transparent px-3 py-2 text-sm outline-none focus:border-emerald-500 app-border">
        </div>
        <div>
            <label for="password_confirmation" class="mb-1 block text-xs font-medium app-muted">Confirmar contraseña</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required
                   class="w-full rounded-md border bg-transparent px-3 py-2 text-sm outline-none focus:border-emerald-500 app-border">
        </div>
        <button type="submit"
                class="w-full rounded-md bg-emerald-500 px-3 py-2 text-sm font-semibold text-zinc-950 transition hover:bg-emerald-400">
            Registrarse
        </button>
    </form>
    <p class="mt-4 text-center text-xs app-muted">
        ¿Ya tienes cuenta? <a href="{{ route('login') }}" class="text-emerald-500 hover:underline">Iniciar sesión</a>
    </p>
@endsection
