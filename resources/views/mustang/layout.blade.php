@extends('layouts.app')

@section('title')
    Mustang{!! View::hasSection('profile-title') ? ' :: ' . trim(View::getSection('profile-title')) : '' !!}
@endsection

@section('sidebar')
    @include('mustang.' . ($isGeno ? 'geno.' : '') . '_sidebar')
@endsection

@section('content')
    @yield('profile-content')
@endsection

@section('scripts')
    @parent
    <script>
        $(document).ready(function() {
            $('.bookmark-button').on('click', function(e) {
                e.preventDefault();
                var $this = $(this);
                loadModal($this.data('id') ? "{{ url('account/bookmarks/edit') }}" + '/' + $this.data('id') : "{{ url('account/bookmarks/create') }}?mustang_id=" + $this.data('mustang-id'), $this.data('id') ? 'Edit Bookmark' :
                    'Bookmark Mustang');
            });
        });
    </script>
@endsection
