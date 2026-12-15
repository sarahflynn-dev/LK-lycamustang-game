{{-- Likes extension: like count, and a button when the viewer can like. Needs $likeable and $likeUrl. --}}
@if ($likeable->likesOpen)
    @php
        $likeTotal = $likeable->likeTotal;
        $likeTitle = ucfirst(__('likes.liked')).' '.$likeTotal.' '.($likeTotal == 1 ? 'time' : 'times');
    @endphp
    @if ($likeable->canBeLikedBy(Auth::user()))
        {!! Form::open(['url' => $likeUrl, 'class' => 'd-inline-block float-right ml-2 like-form']) !!}
        <button type="submit" class="btn btn-outline-primary like-button" data-toggle="tooltip" title="{{ $likeTitle }}. {{ ucfirst(__('likes.like')) }} it!">
            <i class="far fa-star"></i> {{ ucfirst(__('likes.like')) }} <span class="like-count">{{ $likeTotal }}</span>
        </button>
        {!! Form::close() !!}
    @else
        <span class="btn btn-primary float-right ml-2 like-badge" data-toggle="tooltip" title="{{ $likeTitle }}">
            <i class="fas fa-star"></i> <span class="like-count">{{ $likeTotal }}</span>
        </span>
    @endif
@endif
