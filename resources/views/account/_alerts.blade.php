{{-- Staff only: how to hear about new approvals --}}
@php
    $alert = (new App\Services\StaffAlertService())->settings(Auth::user());
    $alertKinds = App\Services\ApprovalQueue::kinds(Auth::user());
@endphp
@if ($alertKinds->count())
    <div class="card p-3 mb-2" id="approval-alerts">
        <h3>Approval Alerts</h3>
        <p>Get a message when something new is waiting for staff approval. Only staff see this section.</p>
        @if ($alert->last_error)
            <div class="alert alert-warning">The last alert didn't arrive: {{ $alert->last_error }} It will be tried again.</div>
        @endif
        {!! Form::open(['url' => 'account/alerts']) !!}
        {!! Form::hidden('phone_topic', $alert->phone_topic) !!}
        <div class="form-group row">
            <label class="col-md-2 col-form-label" for="alert_email">Email</label>
            <div class="col-md-10">
                {!! Form::email('alert_email', old('alert_email', $alert->email), ['class' => 'form-control', 'id' => 'alert_email', 'maxlength' => 191, 'placeholder' => 'Leave empty for no emails']) !!}
            </div>
        </div>
        <div class="form-group row">
            <div class="col-md-2 col-form-label">Phone</div>
            <div class="col-md-10">
                <label class="mt-2 mb-1"><input type="checkbox" name="is_phone" value="1" @checked(old('is_phone', $alert->is_phone)) /> Send alerts to my phone</label>
                <ol class="mb-2 pl-3">
                    <li>Install the free <a href="https://ntfy.sh/" target="_blank" rel="noopener noreferrer">ntfy</a> app.</li>
                    <li>In the app, subscribe to this topic: <code class="text-break">{{ $alert->phone_topic }}</code></li>
                    <li>Save here, then send a test.</li>
                </ol>
                <small class="text-muted">Keep the topic name to yourself: anyone who has it can read your alerts. They only say what kind of thing is waiting, never who or what.</small>
            </div>
        </div>
        <div class="form-group row">
            <div class="col-md-2 col-form-label">Tell me about</div>
            <div class="col-md-10 pt-2">
                @foreach ($alertKinds as $key => $row)
                    <label class="mr-3"><input type="checkbox" name="kinds[]" value="{{ $key }}" @checked($alert->exists ? in_array($key, $alert->kinds ?? []) : true) /> {{ $row['title'] }}</label>
                @endforeach
            </div>
        </div>
        <div class="text-right">
            <button type="submit" name="test" value="1" class="btn btn-secondary">Save and Send a Test</button>
            {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
        </div>
        {!! Form::close() !!}
    </div>
@endif
