@if (App\Services\UserService::canSetupInBrowser())
    <div class="row">
        <div class="col-md-6 offset-md-4">
            <h1>Create Your Admin Account</h1>
            <p>This site has no accounts yet. The first one has full access to the admin panel. Once it exists, this page becomes the normal login and registration.</p>
        </div>
    </div>
    <form method="POST" action="{{ url('setup') }}">
        @csrf
        @foreach ([
        'name' => ['Username', 'text', 'username'],
        'email' => ['E-Mail Address', 'email', 'email'],
        'dob' => ['Date of Birth', 'date', 'bday'],
        'password' => ['Password', 'password', 'new-password'],
        'password_confirmation' => ['Confirm Password', 'password', 'new-password'],
    ] as $field => [$label, $type, $autocomplete])
            <div class="form-group row">
                <label for="{{ $field }}" class="col-md-4 col-form-label text-md-right">{{ $label }}</label>
                <div class="col-md-6">
                    <input id="{{ $field }}" type="{{ $type }}" name="{{ $field }}" class="form-control{{ $errors->has($field) ? ' is-invalid' : '' }}" autocomplete="{{ $autocomplete }}"
                        @if ($type != 'password') value="{{ old($field) }}" @else minlength="8" @endif required>
                </div>
            </div>
        @endforeach
        <div class="form-group row mb-0">
            <div class="col-md-8 offset-md-4">
                <button type="submit" class="btn btn-primary">Create Admin Account</button>
            </div>
        </div>
    </form>
@else
    <h1>Setup Required</h1>
    <p>Basic setup for this site has not yet been completed. Please follow setup instructions to finish setting up the site first!</p>
@endif
