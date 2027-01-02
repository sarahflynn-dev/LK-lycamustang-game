{{-- Breeding: only on My Facility, which needs an open Facility --}}
@php
    $tagNames = collect(\App\Services\BreedingManager::TAGS)->map(fn($group, $tag) => \App\Models\Item\ItemTagType::types()[$tag]['name'] ?? $tag);
    $horseData = $breeding['stallions']->concat($breeding['mares'])->mapWithKeys(
        fn($horse) => [
            $horse->id => [
                'genes' => $horse->genes,
                'genotype' => $horse->genotype,
                'anomalies' => array_values(array_filter(array_map('trim', explode(',', (string) $horse->anomaly)))),
                'name' => $horse->fullName,
                'isGroup' => $horse->isGroupHorse,
                'url' => $horse->url,
                'thumb' => $horse->image?->thumbnailUrl,
                'phenotype' => $horse->phenotype,
            ],
        ],
    );
    $genetics = [
        'loci' => config('lorekeeper.genetics.loci'),
        'coats' => config('lorekeeper.genetics.coats'),
        'dilutes' => config('lorekeeper.genetics.dilutes'),
        'lethal' => config('lorekeeper.genetics.lethal'),
    ];
    $itemData = $breeding['items']->mapWithKeys(fn($stack) => [$stack->id => ['tag' => $stack->breeding_tag, 'group' => \App\Services\BreedingManager::TAGS[$stack->breeding_tag]]]);
@endphp
<div class="card mb-3" id="breeding">
    <div class="card-body">
        <h3 class="h5">Breeding</h3>
        <p class="small text-muted mb-2">
            Breed any stallion and mare together you have access to in order to breed or preview a foal.
        </p>

        @if ($breeding['stallions']->isEmpty() || $breeding['mares']->isEmpty())
            <p class="mb-0">There aren't a stallion and a mare to breed yet.</p>
        @else
            {!! Form::open(['url' => 'mustangs/facility/breed', 'id' => 'breedingForm']) !!}
            <div class="row">
                @foreach (['sire_id' => ['Sire', 'stallions'], 'dam_id' => ['Dam', 'mares']] as $field => [$label, $list])
                    <div class="col-md-6 form-group">
                        <div class="breeding-parent-card mb-2" data-for="{{ $field }}">
                            <img src="" alt="" class="d-none" />
                            <div class="breeding-parent-empty">No {{ $label == 'Sire' ? 'stallion' : 'mare' }} picked</div>
                            <a href="#" class="breeding-parent-name d-none"></a>
                        </div>
                        <label for="{{ $field }}">{{ $label }}</label>
                        <select name="{{ $field }}" id="{{ $field }}" class="form-control breeding-parent" required>
                            <option value="">Pick a {{ $label == 'Sire' ? 'stallion' : 'mare' }}</option>
                            @foreach ($breeding[$list] as $horse)
                                <option value="{{ $horse->id }}" {{ $horse->slots_left || $horse->is_reserved ? '' : 'disabled' }} {{ old($field) == $horse->id ? 'selected' : '' }}>
                                    {{ $horse->fullName }} ({{ $horse->isGroupHorse ? 'Group Horse' : ($horse->is_own ? ($horse->is_reserved ? 'slot reserved' : $horse->slots_left . ' ' . ($horse->slots_left == 1 ? 'slot' : 'slots') . ' left') : $horse->slots_left . ' ' . ($horse->slots_left == 1 ? 'slot' : 'slots') . ' from ' . ($horse->user->name ?? 'another owner')) }})
                                </option>
                            @endforeach
                        </select>
                        <div class="small text-muted mt-1 breeding-genotype" data-for="{{ $field }}"></div>
                    </div>
                @endforeach
            </div>

            {{-- Only for Group Horses. The choices depend on how many of the parents are one --}}
            <div class="form-group d-none" id="groupHorseItem">
                <label for="group_item_id">Group Horse Item</label>
                <select name="group_item_id" id="group_item_id" class="form-control" data-old="{{ old('group_item_id') }}"></select>
                <div class="small text-muted mt-1">Lethal White Syndrome will cause a failed breeding and consume your items. Plan your pairings carefully.</div>
            </div>
            <div class="alert alert-warning d-none" id="groupHorseNote"></div>

            {{-- What the foal could be, worked out from the parents and any items --}}
            <div class="breeding-preview card mb-3 d-none" id="breedingPreview">
                <div class="card-body">
                    <h4 class="h6">Breeding Preview</h4>
                    <div class="row">
                        <div class="col-md-6">
                            <strong class="small font-weight-bold">Basecoat</strong>
                            <ul class="list-unstyled small mb-2" id="previewCoats"></ul>
                        </div>
                        <div class="col-md-6">
                            <strong class="small font-weight-bold">Modifiers &amp; Mutations</strong>
                            <ul class="list-unstyled small mb-2" id="previewGenes"></ul>
                        </div>
                    </div>
                    <div class="small" id="previewExtras"></div>
                </div>
            </div>

            {{-- An example foal, from the Random Offspring button --}}
            <div class="card mb-3 d-none" id="randomOffspring">
                <div class="card-body" aria-live="polite">
                    <h4 class="h6">Random Offspring</h4>
                    <div id="offspringList"></div>
                    <div class="small text-muted">Offspring previews will appear here.</div>
                </div>
            </div>

            <label>Items <span class="small text-muted">Optional (Max of 2 items)</span></label>
            @if ($breeding['items']->isEmpty())
                <p class="small text-muted">You don't have any breeding items.</p>
            @else
                @for ($i = 0; $i < 2; $i++)
                    <div class="form-row breeding-item-row">
                        <div class="col-md-6 form-group">
                            <select name="items[{{ $i }}][stack_id]" class="form-control breeding-item">
                                <option value="">No item</option>
                                @foreach ($breeding['items'] as $stack)
                                    <option value="{{ $stack->id }}" {{ old('items.' . $i . '.stack_id') == $stack->id ? 'selected' : '' }}>
                                        {{ $stack->item->name }} ({{ $tagNames[$stack->breeding_tag] }}) &times;{{ $stack->availableQuantity }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <select name="items[{{ $i }}][gene]" class="form-control breeding-gene d-none" data-old="{{ old('items.' . $i . '.gene') }}"></select>
                        </div>
                    </div>
                @endfor
            @endif

            <div class="text-right">
                <button type="button" class="btn btn-secondary" id="offspringButton">Random Offspring</button>
                {!! Form::submit('Breed', ['class' => 'btn btn-primary']) !!}
            </div>
            {!! Form::close() !!}
        @endif

        @if ($breeding['breedings']->count())
            <h4 class="h6 mt-3">This month</h4>
            <ul class="mb-0">
                @foreach ($breeding['breedings'] as $bred)
                    <li>
                        {!! $bred->sire?->displayName ?? 'A deleted stallion' !!} &times; {!! $bred->dam?->displayName ?? 'a deleted mare' !!}:
                        {!! $bred->genos->map(fn($geno) => $geno->trashed() && \App\Helpers\Genetics::isLethal(\App\Helpers\Genetics::parse($geno->genotype)) ? '<span class="text-danger">Lethal White Syndrome (LWS)</span>' : '<a href="' . $geno->url . '">' . e($geno->phenotype ?: 'Geno') . '</a>')->implode(', ') ?: ($bred->geno_ids ? 'no Genos left' : 'failed due to LWS') !!}
                        @if ($bred->items)
                            <span class="small text-muted">(used {{ collect($bred->items)->map(fn($use) => $use['item'] . ($use['gene'] ? ': ' . str_replace(':', ' ', $use['gene']) : ''))->implode(', ') }})</span>
                        @endif
                        {!! format_date($bred->created_at) !!}
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>

@section('scripts')
    @parent
    <script>
        $(function() {
            const horses = @json($horseData);
            const items = @json($itemData);
            const groups = @json($breedingGroups);
            const genetics = @json($genetics);
            const groupItems = @json($breeding['groupItems']);
            const pct = p => (Math.round(p * 1000) / 10) + '%';

            // One locus: each parent passes one of its two alleles. A guaranteed allele comes from a parent that has it.
            function locusOdds(locus, sirePair, damPair, guaranteed) {
                const order = genetics.loci[locus];
                const sort = pair => pair.slice().sort((a, b) => (a === 'n' ? -1 : order.indexOf(a)) - (b === 'n' ? -1 : order.indexOf(b)));
                // Two items on one locus, such as Roan and Merle: the foal always gets both
                if (guaranteed && guaranteed.length > 1) {
                    const [a, b] = guaranteed;
                    if ((sirePair.includes(a) && damPair.includes(b)) || (sirePair.includes(b) && damPair.includes(a))) return [{
                        pair: sort(guaranteed),
                        p: 1
                    }];
                }
                guaranteed = guaranteed && guaranteed[0];
                const out = {};
                const add = (pair, p) => {
                    const key = sort(pair).join('|');
                    out[key] = (out[key] || 0) + p;
                };
                sirePair.forEach(fromSire => damPair.forEach(fromDam => {
                    if (guaranteed && fromSire !== guaranteed && fromDam !== guaranteed) {
                        const carriers = [sirePair.includes(guaranteed) ? 'sire' : null, damPair.includes(guaranteed) ? 'dam' : null].filter(Boolean);
                        carriers.forEach(c => add(c === 'sire' ? [guaranteed, fromDam] : [fromSire, guaranteed], .25 / carriers.length));
                    } else {
                        add([fromSire, fromDam], .25);
                    }
                }));
                return Object.entries(out).map(([key, p]) => ({
                    pair: key.split('|'),
                    p
                }));
            }

            // The coat's name, as App\Helpers\Genetics names it
            function coatName(genes) {
                const count = (locus, allele) => (genes[locus] || []).filter(a => a === allele).length;
                const dilutes = [];
                const cream = count('cream', 'Cr'),
                    pearl = count('cream', 'prl');
                if (cream === 2) dilutes.push('CrCr');
                else if (cream && pearl) dilutes.push('Crprl');
                else if (cream) dilutes.push('Cr');
                else if (pearl === 2) dilutes.push('prl');
                [
                    ['champagne', 'Ch'],
                    ['ochre', 'Och'],
                    ['cherry', 'Sc'],
                    ['smoke', 'S']
                ].forEach(([locus, allele]) => {
                    if (count(locus, allele)) dilutes.push(allele);
                });
                // Mushroom only shows with two copies
                if (count('mushroom', 'msf') === 2) dilutes.push('msf');
                const base = count('extension', 'e') === 2 ? 0 : (count('agouti', 'A') ? 1 : 2);
                const key = dilutes.join(' ');
                if (genetics.coats[key]) return genetics.coats[key][base];
                for (let i = 0; i < dilutes.length; i++) {
                    for (let j = i + 1; j < dilutes.length; j++) {
                        const pair = genetics.coats[dilutes[i] + ' ' + dilutes[j]];
                        if (pair) {
                            const rest = dilutes.filter((d, k) => k !== i && k !== j).map(d => genetics.dilutes[d]);
                            return pair[base] + ' with ' + rest.join(' and ');
                        }
                    }
                }
                return genetics.coats[''][base];
            }

            // What Roan shows as with the genes that depend on it, as App\Helpers\Genetics names it
            function roanPattern(roan, distribution) {
                if (!roan.includes('R')) return null;
                const merle = roan.includes('Mr');
                const tortoiseshell = distribution.filter(a => a === 'trt').length;
                if (merle && distribution.includes('Str')) return tortoiseshell ? 'Tabby Roan' : 'Striped Roan';
                if (tortoiseshell === 2) return 'Tortoiseshell Roan';
                return merle ? 'Merle Roan' : 'Roan';
            }

            function preview(sire, dam, usedItems) {
                const $box = $('#breedingPreview');
                if (!sire || !dam || !sire.genes || !dam.genes) {
                    $box.addClass('d-none');
                    return;
                }
                $box.removeClass('d-none');

                const guaranteed = {};
                usedItems.forEach(use => {
                    if (use.gene && use.gene.includes(':')) {
                        const [locus, allele] = use.gene.split(':');
                        (guaranteed[locus] = guaranteed[locus] || []).push(allele);
                    }
                });

                const coatLoci = ['extension', 'agouti', 'cream', 'champagne', 'ochre', 'cherry', 'smoke', 'mushroom'];
                const odds = {};
                Object.keys(genetics.loci).forEach(locus => odds[locus] = locusOdds(locus, sire.genes[locus], dam.genes[locus], guaranteed[locus]));

                // Coat: every combination of the coat loci
                let combos = [{
                    genes: {},
                    p: 1
                }];
                coatLoci.forEach(locus => {
                    const next = [];
                    combos.forEach(c => odds[locus].forEach(o => next.push({
                        genes: {
                            ...c.genes,
                            [locus]: o.pair
                        },
                        p: c.p * o.p
                    })));
                    combos = next;
                });
                const coats = {};
                combos.forEach(c => {
                    const name = coatName(c.genes);
                    coats[name] = (coats[name] || 0) + c.p;
                });
                $('#previewCoats').html(Object.entries(coats).sort((a, b) => b[1] - a[1])
                    .map(([name, p]) => $('<li>').text(name + ' ' + pct(p))));

                // Other genes: only those a parent has. Mushroom is here too, because the coat's name doesn't say when it's carried
                const $genes = $('#previewGenes').empty();
                // Mushroom needs two copies to show, and Primal needs Dun, so what each pair does is spelled out
                const notes = {
                    nmsf: ' (carries Mushroom)',
                    msfmsf: ' (Mushroom)',
                    nPr: ' (carries Primal)',
                    OO: ' (LWS, not born)',
                    WW: ' (LWS, not born)',
                    PrPr: ' (carries Primal)',
                    PrD: ' (Primal Dun)',
                    nMr: ' (carries Merle)',
                    MrMr: ' (carries Merle)'
                };
                Object.keys(genetics.loci).filter(locus => locus === 'mushroom' || !coatLoci.includes(locus)).forEach(locus => {
                    if (odds[locus].length === 1 && odds[locus][0].pair.join('') === 'nn') return;
                    const text = odds[locus].filter(o => o.pair.join('') !== 'nn').sort((a, b) => b.p - a.p)
                        .map(o => o.pair.join('') + (notes[o.pair.join('')] || '') + ' ' + pct(o.p)).join(', ');
                    $genes.append($('<li>').text(text));
                });
                // Merle, Striped and Tortoiseshell depend on Roan, so the chance of each pattern is worked out from both genes
                const patterns = {};
                odds.roan.forEach(r => odds.distribution.forEach(d => {
                    const name = roanPattern(r.pair, d.pair);
                    if (name) patterns[name] = (patterns[name] || 0) + r.p * d.p;
                }));
                if (Object.keys(patterns).some(name => name !== 'Roan')) {
                    $genes.append($('<li>').text('Shows as: ' + Object.entries(patterns).sort((a, b) => b[1] - a[1]).map(([name, p]) => name + ' ' + pct(p)).join(', ')));
                }
                if (!$genes.children().length) $genes.append($('<li class="text-muted">').text('None'));

                const tags = usedItems.map(use => use.tag);
                // Only what the items add
                const count = tags.includes('triplet') ? 3 : (tags.includes('twin') ? 2 : 1);
                const extras = count > 1 ? [count + ' Genos, each rolled separately.'] : [];
                usedItems.forEach(use => {
                    if (use.tag === 'passing_abnormality' && use.gene) extras.push('Abnormality: ' + use.gene + '.');
                });
                if (tags.includes('wildcard')) extras.push('Plus a random abnormality (Wildcard).');
                // The chance of two copies of Overo or of Dominant White
                const healthy = Object.entries(genetics.lethal).reduce((chance, [locus, allele]) =>
                    chance * (1 - odds[locus].filter(o => o.pair.every(a => a === allele)).reduce((sum, o) => sum + o.p, 0)), 1);
                if (healthy < 1) extras.push((count > 1 ? 'Each Geno has a ' : 'This breeding has a ') + pct(1 - healthy) + ' chance of failing due to LWS (Lethal White Syndrome).');
                $('#previewExtras').text(extras.join(' '));
            }

            let offspringRequest = 0;

            // Shows each parent's genotype, and fills each item's gene choices from what the parents have
            function refresh() {
                // An example foal only fits the parents and items it was drawn from
                offspringRequest++;
                $('#randomOffspring').addClass('d-none');
                const parents = ['sire_id', 'dam_id'].map(field => horses[$('#' + field).val()]).filter(Boolean);
                ['sire_id', 'dam_id'].forEach(field => {
                    const horse = horses[$('#' + field).val()];
                    $('.breeding-genotype[data-for="' + field + '"]').text(horse ? (horse.genotype || 'No genotype') : '');
                    const $card = $('.breeding-parent-card[data-for="' + field + '"]');
                    $card.find('img').toggleClass('d-none', !(horse && horse.thumb)).attr('src', horse && horse.thumb ? horse.thumb : '').attr('alt', horse ? horse.name : '');
                    $card.find('.breeding-parent-name').toggleClass('d-none', !horse).attr('href', horse ? horse.url : '#').text(horse ? horse.name : '');
                    $card.find('.breeding-parent-empty').toggleClass('d-none', Boolean(horse));
                });

                // Group Horses use up their own item
                const groupCount = parents.filter(horse => horse.isGroup).length;
                const groupChoices = groupItems[groupCount] || [];
                const $group = $('#group_item_id');
                const pickedGroup = String($group.val() || $group.data('old') || '');
                $group.empty().append($('<option>').val('').text('Pick an item'));
                groupChoices.forEach(item => $group.append($('<option>').val(item.id).text(item.name + ' \u00d7' + item.left)));
                $group.val(groupChoices.some(item => String(item.id) === pickedGroup) ? pickedGroup : '').prop('required', groupChoices.length > 0);
                $('#groupHorseItem').toggleClass('d-none', !groupChoices.length);
                $('#groupHorseNote').toggleClass('d-none', !groupCount || groupChoices.length > 0)
                    .text('You do not have any items to breed ' + (groupCount === 2 ? 'two Group Horses' : 'a Group Horse') + '.');

                const usedTags = [];
                $('.breeding-item-row').each(function() {
                    const item = items[$(this).find('.breeding-item').val()];
                    const $gene = $(this).find('.breeding-gene');
                    const kept = $gene.val() || $gene.data('old');
                    $gene.empty();
                    if (!item || !item.group) {
                        $gene.addClass('d-none').prop('required', false);
                        if (item) usedTags.push(item.tag);
                        return;
                    }
                    usedTags.push(item.tag);

                    const choices = [];
                    if (item.group === 'abnormalities') {
                        parents.forEach(horse => horse.anomalies.forEach(name => {
                            if (!choices.some(c => c.value === name)) choices.push({
                                value: name,
                                label: name
                            });
                        }));
                    } else {
                        Object.entries(groups[item.group]).forEach(([locus, alleles]) => alleles.forEach(allele => {
                            if (parents.some(horse => horse.genes && horse.genes[locus].includes(allele))) {
                                choices.push({
                                    value: locus + ':' + allele,
                                    label: allele + ' (' + locus + ')'
                                });
                            }
                        }));
                    }
                    $gene.append($('<option>').val('').text(choices.length ? 'Pick what to pass on' : (parents.length < 2 ? 'Pick both parents first' : 'Neither parent has one')));
                    choices.forEach(c => $gene.append($('<option>').val(c.value).text(c.label)));
                    $gene.val(choices.some(c => c.value === kept) ? kept : '');
                    $gene.removeClass('d-none').prop('required', true);
                });

                // The preview, with the items picked so far
                const usedItems = [];
                $('.breeding-item-row').each(function() {
                    const item = items[$(this).find('.breeding-item').val()];
                    if (item) usedItems.push({
                        tag: item.tag,
                        gene: $(this).find('.breeding-gene').val()
                    });
                });
                preview(horses[$('#sire_id').val()], horses[$('#dam_id').val()], usedItems);

                // Two items can't share a tag
                $('.breeding-item-row').each(function(index) {
                    const otherTag = items[$('.breeding-item').eq(1 - index).val()]?.tag;
                    $(this).find('.breeding-item option').each(function() {
                        const item = items[this.value];
                        $(this).prop('disabled', Boolean(item && otherTag && item.tag === otherTag));
                    });
                });
            }

            // Draws an example foal on the server, the same way breeding does
            $('#offspringButton').on('click', function() {
                const request = ++offspringRequest;
                const show = (nodes) => {
                    if (request !== offspringRequest) return;
                    $('#offspringList').empty().append(nodes);
                    $('#randomOffspring').removeClass('d-none')[0].scrollIntoView({
                        block: 'nearest'
                    });
                };
                const problem = text => show($('<p class="mb-2">').text(text));
                $.getJSON('{{ url('mustangs/facility/offspring') }}', $('#breedingForm').find('select').serialize())
                    .done(result => result.error ? problem(result.error) : show(result.foals.map(foal => $('<div class="mb-2">').append(
                        $('<strong>').text(foal.phenotype),
                        $('<div class="small">').text(foal.genotype),
                        $('<div class="small">').text([foal.sex, foal.build, foal.temperament].filter(Boolean).join(', ')),
                        foal.anomaly ? $('<div class="small">').text('Abnormality: ' + foal.anomaly) : null,
                        foal.isLethal ? $('<div class="small text-danger">').text('This foal has LWS (Lethal White Syndrome), so it wouldn\'t be born.') : null
                    ))))
                    .fail(() => problem('Something went wrong. Please try again.'));
            });

            $('.breeding-parent, .breeding-item').on('change', refresh);
            $('#breedingForm').on('change', '.breeding-gene', refresh);
            refresh();
        });
    </script>
@endsection
