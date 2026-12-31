{{-- A Flora or Fauna encyclopedia entry. $entry is the flora or fauna, $kind is "Flora" or "Fauna", $path is where its pages are, $icon is a Font Awesome icon --}}
@php
    $image = $entry->imageUrl ?? $entry->thumbUrl;
    $related = allAttachments($entry);
    $relatedIcons = [
        'Figure' => 'fa-user', 'Fauna' => 'fa-paw', 'Flora' => 'fa-seedling', 'Faction' => 'fa-flag', 'Concept' => 'fa-lightbulb',
        'Location' => 'fa-location-dot', 'Event' => 'fa-calendar-day', 'Item' => 'fa-box-open', 'Mission' => 'fa-scroll', 'News' => 'fa-newspaper',
    ];
@endphp
@if (Auth::check() && Auth::user()->hasPower('manage_world'))
    <a data-toggle="tooltip" title="[ADMIN] Edit {{ $kind }}" href="{{ url('admin/' . $path . '/edit/' . $entry->id) }}" class="mb-2 float-right"><i class="fas fa-crown" aria-hidden="true"></i><span class="sr-only">Edit {{ $kind }}</span></a>
@endif
{!! breadcrumbs(['World' => 'world', $kind => $path, $entry->name => $path . '/' . $entry->id]) !!}

<div class="wiki-title">
    <h1>{{ $entry->name }}</h1>
    @if ($entry->scientific_name)
        <div class="wiki-scientific">{{ $entry->scientific_name }}</div>
    @endif
    @if (!$entry->is_active)
        <span class="badge badge-secondary"><i class="fas fa-eye-slash" aria-hidden="true"></i> Hidden from players</span>
    @endif
</div>

<div class="wiki-entry">
    <div class="wiki-main">
        <article class="card">
            <div class="card-body">
                @if ($entry->summary)
                    <p class="wiki-lead">{{ $entry->summary }}</p>
                @endif
                @if ($entry->parsed_description)
                    <h2>Description</h2>
                    <div class="world-entry-text">{!! $entry->parsed_description !!}</div>
                @endif
                @if (!$entry->summary && !$entry->parsed_description)
                    <p class="mb-0 text-muted">Nothing has been written about this yet.</p>
                @endif
            </div>
        </article>

        @if ($related)
            <section>
                <h2>Related Entries</h2>
                <div class="wiki-related">
                    @foreach ($related as $type => $records)
                        <div class="card">
                            <div class="card-body">
                                <h3><i class="fas {{ $relatedIcons[$type] ?? 'fa-link' }} fa-fw" aria-hidden="true"></i> {{ in_array($type, ['Fauna', 'Flora', 'News']) ? $type : $type . 's' }}</h3>
                                <ul class="list-unstyled mb-0">
                                    @foreach ($records as $record)
                                        <li>{!! $record->displayName !!}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    <aside class="card wiki-facts" aria-label="Facts">
        <div class="wiki-facts-title"><i class="fas {{ $icon }}" aria-hidden="true"></i> {{ $entry->name }}</div>
        @if ($image)
            <a href="{{ $image }}" data-lightbox="entry" data-title="{{ $entry->name }}"><img src="{{ $image }}" alt="{{ $entry->name }}" /></a>
        @endif
        <dl>
            <div>
                <dt>Type</dt>
                <dd><a href="{{ url($path) }}">{{ $kind }}</a></dd>
            </div>
            <div>
                <dt>Category</dt>
                <dd>{!! $entry->category ? $entry->category->displayName : 'Miscellaneous' !!}</dd>
            </div>
            @if ($entry->scientific_name)
                <div>
                    <dt>Scientific Name</dt>
                    <dd><em>{{ $entry->scientific_name }}</em></dd>
                </div>
            @endif
        </dl>
    </aside>
</div>
