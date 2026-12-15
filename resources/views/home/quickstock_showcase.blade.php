@extends('home.layout')

@section('home-title')
    Add to {{ ucfirst(__('showcase.showcase')) }}
@endsection

@section('home-content')
    {!! breadcrumbs(['Inventory' => 'inventory', 'Add to ' . ucfirst(__('showcase.showcase')) => 'inventory/quickstock-' . __('showcase.showcase')]) !!}

    <h1>Add to {{ ucfirst(__('showcase.showcase')) }}</h1>

    <p>Move items from your inventory into one of your {{ __('showcase.showcases') }}. They leave your inventory until you take them back out from the {{ __('showcase.showcase') }}'s edit page. Items held in trades, designs or submissions, or being worn, can't be moved.</p>

    @if ($showcaseOptions->count())
        {!! Form::open(['url' => 'inventory/quickstock-' . __('showcase.showcase') . '-items']) !!}
        <div class="form-group">
            {!! Form::label('showcase_id', ucfirst(__('showcase.showcase'))) !!}
            {!! Form::select('showcase_id', $showcaseOptions, old('showcase_id', $selectedShowcase ?? ($showcaseOptions->count() == 1 ? $showcaseOptions->keys()->first() : null)), ['class' => 'form-control', 'placeholder' => 'Choose a ' . __('showcase.showcase')]) !!}
        </div>
        @include('widgets._inventory_select', ['user' => Auth::user(), 'inventory' => $inventory, 'categories' => $categories, 'selected' => [], 'page' => $page])

        <div class="text-right">
            {!! Form::submit('Add to ' . ucfirst(__('showcase.showcase')), ['class' => 'btn btn-primary']) !!}
        </div>
        {!! Form::close() !!}
    @else
        <div class="alert alert-warning text-center">
            You need a {{ __('showcase.showcase') }} first. <a href="{{ url(__('showcase.showcases') . '/create') }}">Make one.</a>
        </div>
    @endif
@endsection

@section('scripts')
    @parent
    @include('widgets._inventory_select_js', ['readOnly' => true])
@endsection
