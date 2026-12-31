@extends('admin.layout')

@section('admin-title')
    Random Genos
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Random Genos' => 'admin/data/random-genos']) !!}
    <h1>Random Genos</h1>
    <p>Each one is a set of limits for a randomly drawn Geno. You can give them as rewards for story pages, story endings, missions, loot tables, dailies, rank rewards, levels and boxes.</p>
    <div class="text-right mb-3"><a class="btn btn-primary" href="{{ url('admin/data/random-genos/create') }}"><i class="fas fa-plus"></i> Create Random Geno</a></div>

    @if ($presets->count())
        {!! $presets->render() !!}
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Rarest Coat</th>
                        <th>Markings</th>
                        <th>Mutations</th>
                        <th>Abnormalities</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($presets as $preset)
                        <tr>
                            <td>{{ $preset->name }}</td>
                            <td>{{ $preset->rarity->name ?? 'Any' }}</td>
                            <td>Up to {{ $preset->max_markings }}</td>
                            <td>Up to {{ $preset->max_mutations }}</td>
                            <td>Up to {{ $preset->max_anomalies }}</td>
                            <td class="text-right"><a class="btn btn-sm btn-primary" href="{{ url('admin/data/random-genos/edit/' . $preset->id) }}">Edit</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {!! $presets->render() !!}
    @else
        <p>No random Genos yet.</p>
    @endif
@endsection
