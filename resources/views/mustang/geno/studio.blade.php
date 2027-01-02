@extends('mustang.layout', ['isGeno' => true])

@section('profile-title')
    {{ $mustang->fullName }}'s Geno Studio
@endsection

@section('profile-content')
    {!! breadcrumbs(['Geno Masterlist' => 'genos', $mustang->fullName => $mustang->url, 'Geno Studio' => $mustang->url . '/studio']) !!}
    @php $editsLeft = $mustang->genoEditsLeft; @endphp

    <h1>Geno Studio</h1>
    <p>Change this Geno with an item. You'll see a preview first, and changes don't need staff approval. Each one uses up the item and one edit, and can't be undone. If this Geno has two parents, its genes can only become ones they could have passed on.</p>

    <div class="card mb-3">
        <div class="card-body">
            <h2 class="h5">{{ $mustang->phenotype ?: 'Unknown' }}</h2>
            <div>{{ $mustang->genotype ?: 'No genotype' }}</div>
            <div class="small text-muted">{{ implode(', ', array_filter([$mustang->sex, $mustang->image?->subtype?->name, $mustang->temperament])) }}</div>
            @if ($mustang->anomaly)
                <div class="small">Abnormality: {{ $mustang->anomaly }}</div>
            @endif
            <div class="mt-2"><span class="badge badge-pill {{ $editsLeft ? 'badge-success' : 'badge-secondary' }}">{{ $editsLeft }}/{{ \App\Models\Mustang\Mustang::GENO_EDITS }} edits left</span></div>
        </div>
    </div>

    @if (!$editsLeft)
        <p>This Geno has no edits left. You can still <a href="{{ $mustang->url . '/approval' }}">finalize its design</a>.</p>
    @elseif (!$mustang->isAvailable)
        <p>This Geno is in a design request, trade or transfer. Finish or cancel that before changing it.</p>
    @elseif ($items->isEmpty())
        <p>You don't have any items that change Genos.</p>
    @else
        {!! Form::open(['url' => $mustang->url . '/studio', 'id' => 'studioForm']) !!}
        <div class="form-group">
            {!! Form::label('item_id', 'Item') !!}
            <select name="item_id" id="item_id" class="form-control" required>
                <option value="">Pick an item</option>
                @foreach ($items as $item)
                    <option value="{{ $item->id }}">{{ $item->name }} ({{ $item->owned }} left)</option>
                @endforeach
            </select>
        </div>
        <input type="hidden" name="token" id="studioToken" />
        <div id="studioPreview" class="mb-3" aria-live="polite"></div>
        <div class="text-right">
            <button type="submit" class="btn btn-primary" id="studioButton" disabled>Use Item</button>
        </div>
        {!! Form::close() !!}
    @endif

    @if ($edits->count())
        <h2 class="h5 mt-4">Past Changes</h2>
        <ul class="list-unstyled">
            @foreach ($edits as $edit)
                <li class="mb-2">
                    <strong>{{ $edit->item_name }}</strong> <span class="small text-muted">{!! pretty_date($edit->created_at) !!}</span>
                    <div class="small">{{ $edit->old['genotype'] }} <i class="fas fa-arrow-right" aria-hidden="true"></i><span class="sr-only">became</span> {{ $edit->new['genotype'] }}</div>
                    @if ($edit->old['anomaly'] != $edit->new['anomaly'])
                        <div class="small">Abnormality: {{ $edit->old['anomaly'] ?: 'None' }} <i class="fas fa-arrow-right" aria-hidden="true"></i><span class="sr-only">became</span> {{ $edit->new['anomaly'] ?: 'None' }}</div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
@endsection

@section('scripts')
    @parent
    <script>
        $(document).ready(function() {
            var $form = $('#studioForm');
            if (!$form.length) return;
            var latest = 0;
            var $box = $('#studioPreview');

            // One side of the preview. Whatever differs from the other side is bold
            function side(title, geno, other) {
                var genes = $('<div>');
                var otherGenes = other.genotype.split(' ');
                geno.genotype.split(' ').forEach(function(gene) {
                    genes.append(otherGenes.indexOf(gene) < 0 ? $('<strong class="text-primary">').text(gene) : document.createTextNode(gene), ' ');
                });
                return $('<div class="col-md-6 mb-2">').append(
                    $('<h3 class="h6">').text(title),
                    $('<div>').text(geno.phenotype),
                    genes,
                    $('<div class="small">').text([geno.sex, geno.build, geno.temperament].filter(Boolean).join(', ')),
                    $('<div class="small">').text('Abnormality: ' + (geno.anomaly || 'None')).toggleClass('font-weight-bold', geno.anomaly !== other.anomaly)
                );
            }

            function preview() {
                var request = ++latest;
                var item = $('#item_id').val();
                $('#studioButton').prop('disabled', true);
                $('#studioToken').val('');
                $box.empty();
                if (!item) return;
                $.getJSON('{{ $mustang->url }}/studio/preview', {
                    item_id: item
                }).done(function(result) {
                    if (request !== latest) return;
                    if (result.error) {
                        $box.append($('<div class="alert alert-warning mb-0">').text(result.error));
                        return;
                    }
                    var $body = $('<div class="card-body">').append($('<h2 class="h5">').text('Preview'));
                    if (result.after) $body.append($('<div class="row">').append(side('Now', result.before, result.after), side('After', result.after, result.before)));
                    result.notes.forEach(function(note) {
                        $body.append($('<p class="mb-1">').text(note));
                    });
                    $box.append($('<div class="card">').append($body));
                    $('#studioToken').val(result.token);
                    $('#studioButton').prop('disabled', false);
                }).fail(function() {
                    if (request === latest) $box.append($('<div class="alert alert-warning mb-0">').text('The preview didn\'t load. Please try again.'));
                });
            }

            $('#item_id').on('change', preview);
            $form.on('submit', function() {
                if (!$('#studioToken').val()) return false;
                $('#studioButton').prop('disabled', true);
            });
            preview();
        });
    </script>
@endsection
