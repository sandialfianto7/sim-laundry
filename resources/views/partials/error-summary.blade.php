@php
    $errorScope = $errorScope ?? 'auth';
    $relevant = match ($errorScope) {
        'auth'   => $errors->hasAny(['name', 'email', 'no_telepon', 'password', 'password_confirmation', 'alamat', 'latitude', 'longitude']),
        'alamat' => $errors->hasAny(['alamat', 'no_telepon', 'latitude', 'longitude']),
        'track'  => $errors->has('resi'),
        default  => $errors->any(),
    };
    $isRegister = $errorScope === 'auth'
        && (session('auth_mode') === 'register'
            || $errors->hasAny(['name', 'no_telepon', 'password_confirmation', 'alamat', 'latitude', 'longitude']));
    $targets = [
        'name'                  => 'registerName',
        'email'                 => $isRegister ? 'registerEmail' : 'modalEmail',
        'no_telepon'            => $errorScope === 'alamat' ? 'no_telepon' : 'registerPhone',
        'password'              => $isRegister ? 'registerPassword' : 'modalPassword',
        'password_confirmation' => 'registerConfirm',
        'alamat'                => $isRegister ? 'registerAlamat' : 'alamat',
        'latitude'              => $isRegister ? 'registerMap' : 'simMap',
        'longitude'             => $isRegister ? 'registerMap' : 'simMap',
        'resi'                  => 'resi',
    ];
@endphp
@if($relevant)
    <div id="simErrorSummary" class="alert alert-danger" role="alert" tabindex="-1" aria-labelledby="simErrorTitle">
        <div class="fw-bold mb-2" id="simErrorTitle">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>Periksa kembali formulir Anda
        </div>
        <ul class="mb-0 small">
            @foreach($errors->getMessages() as $field => $messages)
                @foreach($messages as $message)
                    <li>
                        <a href="#{{ $targets[$field] ?? 'simMain' }}" class="text-decoration-none alert-link">{{ $message }}</a>
                    </li>
                @endforeach
            @endforeach
        </ul>
    </div>
@endif
