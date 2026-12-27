@extends('home.showcases.layout')

@section('showcases-title')
    {{ $showcase->name }}
@endsection

@section('showcases-content')
    {!! breadcrumbs([
        ucfirst(__('showcase.showcases')) => __('showcase.showcases') . '/' . __('showcase.showcase') . '-index',
        $showcase->name => __('showcase.showcases') . '/' . __('showcase.showcase') . '/' . $showcase->id,
    ]) !!}

    <h1>
        @if ($showcase->canEdit(Auth::user()))
            <a href="{{ $showcase->editUrl }}" class="btn btn-outline-primary btn-sm float-right"><i class="fas fa-pencil-alt"></i> Edit</a>
        @endif
        @if (!$showcase->is_active)
            <i class="fas fa-eye-slash" data-toggle="tooltip" title="Hidden from others"></i>
        @endif
        {{ $showcase->name }}
        @auth
            <a href="{{ url('reports/new?url=' . urlencode($showcase->url)) }}" class="text-muted" style="font-size: .45em; opacity: .5;" data-toggle="tooltip" title="Report this {{ __('showcase.showcase') }}"><i class="fas fa-exclamation-triangle"></i></a>
        @endauth
    </h1>
    <div class="mb-3">Owned by {!! $showcase->user->displayName !!}</div>

    @if ($showcase->has_image || $showcase->parsed_description)
        <div class="text-center mb-4">
            @if ($showcase->has_image)
                <img src="{{ $showcase->showcaseImageUrl }}" class="mw-100 mb-3" style="max-height: 300px;" alt="{{ $showcase->name }}" />
            @endif
            @if ($showcase->parsed_description)
                <div class="parsed-text text-left">{!! $showcase->parsed_description !!}</div>
            @endif
        </div>
    @endif

    @if (count($items))
        <div class="card mb-3 inventory-category">
            <div class="card-header">
                <ul class="nav nav-tabs card-header-tabs">
                    @foreach ($items as $categoryId => $categoryItems)
                        <li class="nav-item">
                            <a class="nav-link {{ $loop->first ? 'active' : '' }}" data-toggle="tab" href="#showcase-category-{{ isset($categories[$categoryId]) ? $categoryId : 'misc' }}" role="tab">
                                {{ isset($categories[$categoryId]) ? $categories[$categoryId]->name : 'Miscellaneous' }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="card-body tab-content">
                @foreach ($items as $categoryId => $categoryItems)
                    <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="showcase-category-{{ isset($categories[$categoryId]) ? $categoryId : 'misc' }}">
                        <div class="row">
                            @foreach ($categoryItems as $item)
                                <div class="col-md-3 col-sm-4 col-6 mb-3 text-center inventory-item">
                                    <div class="mb-1">
                                        @if ($item->imageUrl)
                                            <img src="{{ $item->imageUrl }}" class="inventory-stack" alt="{{ $item->name }}" />
                                        @else
                                            <i class="fas fa-box-open fa-3x text-muted showcase-no-image" aria-hidden="true"></i>
                                        @endif
                                    </div>
                                    <div>
                                        <a href="{{ $item->idUrl ?? $item->url }}" class="inventory-stack-name"><strong>{!! $item->iconName !!}</strong></a>
                                        @if ($item->pivot->quantity > 1)
                                            <div class="text-muted small">×{{ $item->pivot->quantity }}</div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @else
        <p class="text-muted">Nothing on display yet.</p>
    @endif
@endsection
