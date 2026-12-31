@extends('admin.story._layout')

@section('admin-title')
    Edit Story Page
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Storylines' => 'admin/story/storylines', e($storyline->name) => $storyline->adminUrl, e($page->episode->name) => $page->episode->adminUrl, 'Page ' . $number => $page->adminUrl]) !!}
    <h1>Page {{ $number }} <small>of {{ $total }}</small></h1>

    <div class="d-flex flex-wrap story-actions mb-3">
        @if ($previousId)
            <a class="btn btn-secondary" href="{{ url('admin/story/pages/edit/' . $previousId) }}"><i class="fas fa-chevron-left mr-1"></i> Previous</a>
        @endif
        @if ($nextId)
            <a class="btn btn-secondary" href="{{ url('admin/story/pages/edit/' . $nextId) }}">Next <i class="fas fa-chevron-right ml-1"></i></a>
        @endif
        <a class="btn btn-secondary" href="{{ url('admin/story/preview/' . $storyline->id . '?page=' . $page->id) }}"><i class="fas fa-play mr-1"></i> Play from Here</a>
    </div>

    {!! Form::open(['url' => $page->adminUrl, 'id' => 'pageForm']) !!}
    <div class="row">
        <div class="col-xl-6 order-xl-2 mb-4">
            <div class="story-editor-preview">
                <div class="story-player" id="pagePreview"></div>
                <small class="d-block mt-2">The preview changes as you edit. Use "Play from Here" to hear music and see the text type out.</small>
            </div>
        </div>

        <div class="col-xl-6">
            <h2>Scene</h2>
            <div class="form-group">
                {!! Form::label('background_id', 'Background') !!}
                <select name="background_id" id="background_id" class="story-picker" data-options="backgrounds" data-value="{{ old('background_id', $page->background_id) }}" placeholder="None"></select>
            </div>

            @foreach (config('lorekeeper.story.positions') as $position => $label)
                @php
                    $sprite = $page->sprites->firstWhere('position', $position);
                @endphp
                <div class="form-group">
                    <label for="sprite-{{ $position }}">{{ $label }}</label>
                    <select name="sprites[{{ $position }}][sprite_id]" id="sprite-{{ $position }}" class="story-picker" data-options="sprites" data-value="{{ old('sprites.' . $position . '.sprite_id', $sprite?->sprite_id) }}"
                        placeholder="Nobody"></select>
                    <div class="d-flex align-items-center story-actions mt-2">
                        {!! Form::select('sprites[' . $position . '][animation]', config('lorekeeper.story.animations'), $sprite?->animation, [
                            'class' => 'form-control',
                            'placeholder' => 'No animation',
                            'aria-label' => $label . ' animation',
                            'data-animation' => $position,
                        ]) !!}
                        <div class="custom-control custom-checkbox flex-shrink-0">
                            {!! Form::checkbox('sprites[' . $position . '][is_flipped]', 1, $sprite?->is_flipped, ['class' => 'custom-control-input', 'id' => 'flip-' . $position, 'data-flip' => $position]) !!}
                            <label class="custom-control-label" for="flip-{{ $position }}">Flip</label>
                        </div>
                    </div>
                </div>
            @endforeach

            <h2>Dialogue</h2>
            <div class="form-group">
                {!! Form::label('speaker', 'Who\'s Speaking') !!} {!! add_help('Points the bubble at them, and shows their name in their color.') !!}
                {!! Form::select('speaker', config('lorekeeper.story.positions'), $page->speaker, ['class' => 'form-control', 'placeholder' => 'Narrator']) !!}
            </div>
            <div class="form-group">
                {!! Form::label('text', 'Text') !!} {!! add_help('Write {player} to use the player\'s username.') !!}
                {!! Form::textarea('text', $page->text, ['class' => 'form-control', 'rows' => 4, 'maxlength' => 2000]) !!}
            </div>

            <h2>Music & Sound</h2>
            <p>{{ $playing ? 'Already playing in this episode: ' . $playing . '.' : 'No track has begun earlier in this episode.' }}</p>
            <div class="row">
                <div class="col-md-6 form-group">
                    {!! Form::label('music_action', 'Music') !!}
                    {!! Form::select('music_action', ['begin' => 'Begin Track', 'end' => 'End Track'], $page->music_action, ['class' => 'form-control', 'placeholder' => 'No change']) !!}
                </div>
                <div class="col-md-6 form-group" id="musicTrack">
                    {!! Form::label('music_id', 'Track') !!}
                    {!! Form::select('music_id', $music, $page->music_id, ['class' => 'form-control', 'placeholder' => 'Choose a track']) !!}
                </div>
            </div>
            <div class="form-group">
                {!! Form::label('sound_id', 'Sound') !!} {!! add_help('Plays once when the page opens.') !!}
                {!! Form::select('sound_id', $sounds, $page->sound_id, ['class' => 'form-control', 'placeholder' => 'None']) !!}
            </div>

            <h2>Effects</h2>
            <p>An effect stays on from page to page until you turn it off.</p>
            @foreach ($effects as $effect)
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <label class="mb-0" for="effect-{{ $effect->id }}">
                        {{ $effect->name }}
                        @if (in_array($effect->id, $activeIds))
                            <span class="badge badge-primary">On already</span>
                        @endif
                    </label>
                    {!! Form::select('effects[' . $effect->id . ']', ['on' => 'Turn on', 'off' => 'Turn off'], $page->effects->firstWhere('effect_id', $effect->id) ? ($page->effects->firstWhere('effect_id', $effect->id)->is_on ? 'on' : 'off') : null, [
                        'class' => 'form-control form-control-sm w-50',
                        'placeholder' => 'No change',
                        'id' => 'effect-' . $effect->id,
                        'data-effect' => $effect->id,
                    ]) !!}
                </div>
            @endforeach
        </div>
    </div>

    <h2 class="mt-4">Choices</h2>
    <p>With no choices, the player just continues. Choices can add points, take an item or currency, and lead somewhere else. At least one has to be open to everyone.</p>
    <div id="choiceList">
        @foreach (old('choices', $page->choices) ?? [] as $key => $choice)
            @include('admin.story._choice', ['key' => $key, 'choice' => is_array($choice) ? \App\Http\Controllers\Admin\Story\StorylineController::oldChoice($choice) : $choice])
        @endforeach
    </div>
    <button type="button" class="btn btn-secondary mb-4" id="addChoice">Add Choice</button>

    <h2>Collect</h2>
    <p>Lets the player collect something on this page. It goes to their real inventory, bank or Genos.</p>
    <div class="row">
        <div class="col-md-8 form-group">
            {!! Form::label('collect', 'Item, Currency or Random Geno') !!}
            {!! Form::select('collect', $assets + ['Random Genos' => $genoPresets], $page->collect_type ? $page->collect_type . ':' . $page->collect_id : null, ['class' => 'story-select', 'placeholder' => 'Nothing']) !!}
        </div>
        <div class="col-md-4 form-group">
            {!! Form::label('collect_quantity', 'Quantity') !!}
            {!! Form::number('collect_quantity', $page->collect_quantity, ['class' => 'form-control', 'min' => 1]) !!}
        </div>
    </div>
    <div id="collectRules">
        <p id="collectGeno">Each player gets this Geno once. If they replay the story, they see a Skip button instead.</p>
        <p id="collectStory">This is a Story Mode item, so players who already own it get a Skip button instead.</p>
        <div id="collectRepeat">
            <p>Players can collect this again every time they replay the storyline. If that would let them stock up, turn on "Once per player".</p>
            <div class="custom-control custom-checkbox mb-3">
                {!! Form::checkbox('collect_once', 1, $page->collect_once, ['class' => 'custom-control-input', 'id' => 'collect_once']) !!}
                {!! Form::label('collect_once', 'Once per player', ['class' => 'custom-control-label']) !!}
            </div>
        </div>
    </div>

    <h2>Ask for Art</h2>
    <p>The story pauses after this page until staff approve a gallery piece from the player. Once approved, replays don't ask again. "Play from Here" skips this.</p>
    <div class="custom-control custom-checkbox mb-3">
        {!! Form::checkbox('asks_art', 1, (bool) $page->art_prompt, ['class' => 'custom-control-input', 'id' => 'asks_art']) !!}
        {!! Form::label('asks_art', 'Ask the player for art', ['class' => 'custom-control-label']) !!}
    </div>
    <div class="form-group" id="artPrompt">
        {!! Form::label('art_prompt', 'What to Draw') !!} {!! add_help('Players see this. Write {player} to use the player\'s username.') !!}
        {!! Form::textarea('art_prompt', $page->art_prompt, ['class' => 'form-control', 'rows' => 3, 'maxlength' => 1000]) !!}
    </div>

    <div class="d-flex flex-wrap justify-content-end story-actions mb-4">
        <button type="submit" name="then" value="add" class="btn btn-secondary">Save and Add Page</button>
        <button type="submit" name="then" value="" class="btn btn-primary">Save</button>
    </div>
    {!! Form::close() !!}
    <template id="choiceTemplate">@include('admin.story._choice', ['key' => 'KEY', 'choice' => new \App\Models\Story\StoryChoice()])</template>

    {!! Form::open(['url' => 'admin/story/pages/delete/' . $page->id, 'data-confirm' => 'Delete this page? This can\'t be undone.', 'class' => 'text-right']) !!}
    {!! Form::submit('Delete Page', ['class' => 'btn btn-danger']) !!}
    {!! Form::close() !!}
@endsection

@section('scripts')
    @parent
    <script>
        $(function() {
            var lists = {
                backgrounds: @json($backgrounds),
                sprites: @json($sprites)
            };
            var effects = @json($effects->map(fn($effect) => \App\Services\StoryManager::effectData($effect)));
            var activeIds = @json($activeIds).map(String);
            var storyItems = @json($storyItems);
            var positions = @json(array_keys(config('lorekeeper.story.positions')));
            var $form = $('#pageForm');
            var player = new StoryPlayer(document.getElementById('pagePreview'), {
                still: true
            });
            var isDirty = false;

            // Drop-downs with pictures
            function option(data, escape) {
                return '<div class="story-option"><img src="' + escape(data.url) + '" alt="" loading="lazy"><span>' + escape(data.name) + '</span></div>';
            }
            $('.story-picker').each(function() {
                var value = $(this).data('value');
                $(this).selectize({
                    options: lists[$(this).data('options')],
                    items: value ? [String(value)] : [],
                    valueField: 'id',
                    labelField: 'name',
                    searchField: ['name'],
                    allowEmptyOption: false,
                    plugins: ['remove_button'],
                    maxItems: 1,
                    render: {
                        option: option,
                        item: option
                    }
                });
            });
            $('#pageForm .story-select').selectize();

            function find(list, id) {
                return lists[list].find(function(entry) {
                    return String(entry.id) === String(id);
                });
            }

            function field(name) {
                return $form.find('[name="' + name + '"]').val();
            }

            /** Builds the same thing the game would send for this page. */
            function getScene() {
                var sprites = [];
                positions.forEach(function(position) {
                    var sprite = find('sprites', field('sprites[' + position + '][sprite_id]'));
                    if (sprite) sprites.push({
                        position: position,
                        url: sprite.url,
                        name: sprite.set,
                        color: sprite.color,
                        animation: $('[data-animation=' + position + ']').val(),
                        flipped: $('[data-flip=' + position + ']').prop('checked')
                    });
                });
                var speaker = sprites.find(function(sprite) {
                    return sprite.position == field('speaker');
                });
                var ids = activeIds.slice();
                $('[data-effect]').each(function() {
                    var id = String($(this).data('effect'));
                    if (this.value) ids = ids.filter(function(other) {
                        return other != id;
                    });
                    if (this.value == 'on') ids.push(id);
                });
                var choices = $('#choiceList .choice-text').map(function() {
                    return this.value.trim() ? {
                        text: this.value
                    } : null;
                }).get();
                var background = find('backgrounds', field('background_id'));
                var $collect = $('#collect');

                return {
                    background: background ? background.url : null,
                    sprites: sprites,
                    speaker: speaker || null,
                    text: field('text').replace(/\{player\}/g, @json(Auth::user()->name)),
                    effects: ids.map(function(id) {
                        return effects[id];
                    }).filter(Boolean),
                    action: choices.length ? {
                        type: 'choices',
                        choices: choices
                    } : ($collect.val() ? {
                        type: 'collect',
                        name: ($collect.val().indexOf('Geno:') == 0 ? 1 : field('collect_quantity') || 1) + ' ' + $collect.find('option:selected').text()
                    } : {
                        type: 'next'
                    })
                };
            }

            function update() {
                $('#musicTrack').toggle(field('music_action') == 'begin');
                var collect = $('#collect').val();
                $('#collectRules').toggle(!!collect);
                $('#collectStory').toggle(storyItems.indexOf(collect) >= 0);
                var isGeno = (collect || '').indexOf('Geno:') == 0;
                $('#collectGeno').toggle(isGeno);
                $('#collect_quantity').prop('disabled', isGeno);
                $('#artPrompt').toggle($('#asks_art').prop('checked'));
                $('#collectRepeat').toggle(!isGeno && storyItems.indexOf(collect) < 0);
                $('#addChoice').toggle($('#choiceList').children().length < {{ config('lorekeeper.story.max_choices') }});
                player.showScene(getScene());
            }

            var next = {{ count(old('choices', $page->choices) ?? []) }} + 100;

            function prepare($choice) {
                $choice.find('.choice-give').selectize();
                $choice.find('.choice-require').trigger('change');
            }
            $('#addChoice').on('click', function() {
                var $choice = $($('#choiceTemplate').html().replace(/KEY/g, next++).trim());
                $('#choiceList').append($choice);
                prepare($choice);
                $choice.find('.choice-text').focus();
                update();
            });
            $('#choiceList').on('click', '.remove-choice', function() {
                $(this).closest('.choice-row').remove();
                isDirty = true;
                update();
            }).on('change', '.choice-require', function() {
                $(this).closest('.choice-row').find('.choice-rule').toggleClass('invisible', !this.value);
            }).on('click', '.handle', function(e) {
                e.preventDefault();
            }).sortable({
                handle: '.handle',
                placeholder: 'sortable-placeholder',
                forcePlaceholderSize: true,
                update: update
            });
            $('#choiceList .choice-row').each(function() {
                prepare($(this));
            });
            update();

            $form.on('input change', function() {
                isDirty = true;
                update();
            }).on('submit', function() {
                isDirty = false;
            });
            $(window).on('beforeunload', function() {
                if (isDirty) return 'Your changes aren\'t saved yet.';
            });
        });
    </script>
@endsection
