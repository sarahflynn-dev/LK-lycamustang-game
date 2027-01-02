{{-- The sort menu for a search bar. $default is the same one given to ListSort::apply(). --}}
{!! Form::select('sort', \App\Helpers\ListSort::options($default), \App\Helpers\ListSort::current($default), ['class' => 'form-control ' . ($class ?? ''), 'aria-label' => 'Sort']) !!}
