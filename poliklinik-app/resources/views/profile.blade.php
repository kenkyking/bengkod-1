<x-layouts.app title="Profile">
    <div class="max-w-xl mx-auto">
        <h1 class="text-2xl font-bold text-slate-800">Profile</h1>
        <p class="mt-1 mb-6 text-sm text-slate-600 break-words">
            {{ auth()->user()->nama }} ({{ ucfirst(auth()->user()->role) }}) &middot; {{ auth()->user()->email }}
        </p>

        <form action="{{ route('profile.password') }}" method="POST" class="card card-body bg-base-100 border shadow-md rounded-xl" novalidate>
            @csrf
            @method('PUT')
            <h2 class="card-title">Ganti Password</h2>
            <p class="text-sm text-slate-600">Gunakan minimal 6 karakter dan pilih password yang berbeda dari sebelumnya.</p>

            @foreach (['current_password' => 'Password lama', 'password' => 'Password baru', 'password_confirmation' => 'Konfirmasi password baru'] as $field => $label)
                <div class="mt-3">
                    <label for="{{ $field }}" class="block mb-2 text-sm font-semibold">{{ $label }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" type="password" required
                        autocomplete="{{ $field === 'current_password' ? 'current-password' : 'new-password' }}"
                        class="input input-bordered w-full @error($field) input-error @enderror"
                        @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                    @error($field)
                        <p id="{{ $field }}-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach

            <button class="btn btn-primary mt-4" type="submit">Simpan Password</button>
        </form>
    </div>
</x-layouts.app>
