@extends('admin.story._layout')

@section('admin-title')
    Story Progress
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Player Progress' => 'admin/story/progress']) !!}
    <h1>Player Progress</h1>
    <p>Resetting clears an unfinished playthrough so the player can start over. They keep anything they've collected, and can't claim an ending's rewards twice.</p>

    {!! Form::open(['method' => 'GET', 'class' => 'form-inline justify-content-end mb-3 story-actions']) !!}
    {!! Form::text('name', Request::get('name'), ['class' => 'form-control', 'placeholder' => 'Username', 'aria-label' => 'Username']) !!}
    {!! Form::select('storyline', $storylines, Request::get('storyline'), ['class' => 'form-control', 'placeholder' => 'Any storyline', 'aria-label' => 'Storyline']) !!}
    {!! Form::select('status', ['active' => 'Playing', 'completed' => 'Finished'], Request::get('status'), ['class' => 'form-control', 'placeholder' => 'Any progress', 'aria-label' => 'Progress']) !!}
    {!! Form::select('sort', ['newest' => 'Played Most Recently', 'oldest' => 'Played Longest Ago'], Request::get('sort'), ['class' => 'form-control', 'aria-label' => 'Sort']) !!}
    {!! Form::submit('Search', ['class' => 'btn btn-primary']) !!}
    {!! Form::close() !!}

    {!! $playthroughs->render() !!}
    @if ($playthroughs->count())
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Player</th>
                        <th>Storyline</th>
                        <th>Progress</th>
                        <th>Last Played</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($playthroughs as $playthrough)
                        <tr>
                            <td>{!! $playthrough->user->displayName !!}</td>
                            <td>{{ $playthrough->storyline->name }}</td>
                            <td>
                                @if ($playthrough->status == 'completed')
                                    Finished: {{ $playthrough->ending->name ?? '?' }}
                                @elseif ($playthrough->page)
                                    {{ $playthrough->page->episode->route->fullName }} / {{ $playthrough->page->episode->name }}
                                @elseif ($playthrough->waiting_type == 'art')
                                    Waiting for art
                                @else
                                    Waiting for the next part
                                @endif
                            </td>
                            <td>{!! format_date($playthrough->updated_at) !!}</td>
                            <td class="text-right">
                                @if ($playthrough->status == 'active')
                                    {!! Form::open(['url' => 'admin/story/progress/reset/' . $playthrough->id, 'data-confirm' => 'Reset this player\'s progress in this storyline? This can\'t be undone.']) !!}
                                    {!! Form::submit('Reset', ['class' => 'btn btn-sm btn-danger']) !!}
                                    {!! Form::close() !!}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p>No progress found.</p>
    @endif
    {!! $playthroughs->render() !!}
@endsection
