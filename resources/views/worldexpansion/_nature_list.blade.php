{{-- The Flora or Fauna list. $entries are the flora or fauna, $kind is "Flora" or "Fauna", $path is where its pages are --}}
{!! breadcrumbs(['World' => 'world', $kind => $path]) !!}
<h1>{{ $kind }}</h1>

{!! Form::open(['method' => 'GET', 'class' => 'wiki-search']) !!}
{!! Form::text('name', Request::get('name'), ['class' => 'form-control', 'placeholder' => 'Name', 'aria-label' => 'Name']) !!}
{!! Form::select('category_id', $categories, Request::get('category_id'), ['class' => 'form-control', 'aria-label' => 'Category']) !!}
{!! Form::select(
    'sort',
    [
        'alpha' => 'Sort Alphabetically (A-Z)',
        'alpha-reverse' => 'Sort Alphabetically (Z-A)',
        'category' => 'Sort by Category',
        'newest' => 'Newest First',
        'oldest' => 'Oldest First',
    ],
    Request::get('sort') ?: 'category',
    ['class' => 'form-control', 'aria-label' => 'Sort'],
) !!}
{!! Form::submit('Search', ['class' => 'btn btn-primary']) !!}
{!! Form::close() !!}

@include('world._page_toggle', ['entries' => $entries])
{!! $entries->render() !!}
<div class="wiki-list">
    @foreach ($entries as $entry)
        <div class="card">
            <div class="card-header">
                <h2>{!! $entry->displayName !!}</h2>
            </div>
            <div class="card-body">
                @if ($entry->thumb_extension)
                    <a href="{{ $entry->thumbUrl }}" data-lightbox="entry" data-title="{{ $entry->name }}"><img src="{{ $entry->thumbUrl }}" alt="{{ $entry->name }}" /></a>
                @endif
                <div class="wiki-list-text">
                    <p>{{ $entry->summary ?: 'No summary yet.' }}</p>
                    <div class="wiki-list-source">
                        &mdash; {!! $entry->category ? $entry->category->displayName : 'Miscellaneous' !!}
                        @foreach (allAttachments($entry) as $type => $attachments)
                            &middot; {{ count($attachments) }} {{ strtolower($type) }}{{ count($attachments) == 1 || in_array($type, ['Fauna', 'Flora', 'News']) ? '' : 's' }}
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
{!! $entries->render() !!}

<div class="text-center mt-4 small text-muted">{{ $entries->total() }} result{{ $entries->total() == 1 ? '' : 's' }} found.</div>
