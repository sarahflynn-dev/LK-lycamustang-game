@extends('worldexpansion.layout')

@section('worldexpansion-title') Locations @endsection

@section('worldexpansion-content')
{!! breadcrumbs(['World' => 'world', 'Locations' => 'world/locations']) !!}
<h1>Locations</h1>

{!! Form::open(['method' => 'GET', 'class' => 'wiki-search']) !!}
    {!! Form::text('name', Request::get('name'), ['class' => 'form-control', 'placeholder' => 'Name', 'aria-label' => 'Name']) !!}
    {!! Form::select('type_id', $types, Request::get('type_id'), ['class' => 'form-control', 'aria-label' => 'Type']) !!}
    {!! Form::select('sort', [
        'alpha'          => 'Sort Alphabetically (A-Z)',
        'alpha-reverse'  => 'Sort Alphabetically (Z-A)',
        'type'           => 'Sort by Type',
        'newest'         => 'Newest First',
        'oldest'         => 'Oldest First'
    ], Request::get('sort') ? : 'type', ['class' => 'form-control', 'aria-label' => 'Sort']) !!}
    {!! Form::submit('Search', ['class' => 'btn btn-primary']) !!}
{!! Form::close() !!}

@include('world._page_toggle', ['entries' => $locations])
{!! $locations->render() !!}
<div class="place-list">
    @foreach($locations as $location)
        <div class="card">
            {{-- The full picture is sharper at this size, so the thumbnail is only used without one --}}
            <a href="{{ $location->url }}" class="place-picture" tabindex="-1" aria-hidden="true">
                @if($location->image_extension || $location->thumb_extension)
                    <img src="{{ $location->imageUrl ?? $location->thumbUrl }}" alt="" loading="lazy" />
                @else
                    <i class="fas fa-mountain-sun"></i>
                @endif
            </a>
            <div class="card-header">
                <h2>{!! $location->fullDisplayName !!}</h2>
            </div>
            <div class="card-body">
                @if($location->type || $location->parent)
                    <div class="place-where">
                        @if($location->type)
                            <strong>{!! $location->type->displayName !!}</strong>
                        @endif
                        @if($location->parent)
                            <span><i class="fas fa-location-dot" aria-hidden="true"></i> {!! $location->parent->displayName !!}</span>
                        @endif
                    </div>
                @endif

                @if($location->summary)
                    <p>{{ $location->summary }}</p>
                @endif

                @if(count($location->children))
                    <dl>
                        @foreach($location->children->groupBy('type_id') as $group => $children)
                            @php $type = $loctypes->find($group); @endphp
                            <div>
                                <dt>{{ $type ? (count($children) == 1 ? $type->name : $type->names) : 'Places' }} inside</dt>
                                <dd>{!! $children->map(fn($child) => $child->displayName)->implode(', ') !!}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif

                @if(count($location->homeTo) || count(allAttachments($location)))
                    <div class="place-notes">
                        @if(count($location->homeTo))
                            <span><i class="fas fa-house" aria-hidden="true"></i> Home to {{ collect($location->homeTo)->join(', ', ' and ') }}</span>
                        @endif
                        @foreach(allAttachments($location) as $type => $attachments)
                            <span>{{ count($attachments) }} {{ strtolower($type) }}{{ count($attachments) == 1 || in_array($type, ['Fauna', 'Flora', 'News']) ? '' : 's' }}</span>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endforeach
</div>
{!! $locations->render() !!}

<div class="text-center mt-4 small text-muted">{{ $locations->total() }} result{{ $locations->total() == 1 ? '' : 's' }} found.</div>

@endsection