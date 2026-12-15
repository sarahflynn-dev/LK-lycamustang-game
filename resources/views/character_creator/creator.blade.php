@extends('character_creator.layout')

@section('creator-title')
    {{ $creator->name }}
@endsection

@section('creator-content')
    {!! breadcrumbs(['Character Creator' => 'character-creator', $creator->name => $creator->url]) !!}

    <h1>
        @if (!$creator->is_visible)
            <i class="fas fa-eye-slash" data-toggle="tooltip" title="Hidden from members"></i>
        @endif
        {{ $creator->name }}
        @if (Auth::check() && Auth::user()->hasPower('edit_data'))
            <a href="{{ url('admin/data/creators/edit/' . $creator->id) }}" class="btn btn-outline-primary btn-sm float-right"><i class="fas fa-pencil-alt"></i> Edit</a>
        @endif
    </h1>
    @if ($creator->parsed_description)
        <div class="parsed-text mb-3">{!! $creator->parsed_description !!}</div>
    @endif

    @if (!count(array_filter($groups, fn ($g) => count($g['options']))))
        <p class="text-muted">This creator doesn't have any parts yet.</p>
    @else
        <div class="row">
            <div class="col-lg-7 mb-3">
                <div class="creator-stage">
                    <canvas id="creator-canvas" aria-label="Your picture"></canvas>
                    <div class="creator-loading"><i class="fas fa-spinner fa-spin"></i></div>
                </div>
                @if ($creator->artist_credit)
                    <div class="small text-muted mt-1">Art: {{ $creator->artist_credit }}</div>
                @endif
            </div>
            <div class="col-lg-5 mb-3">
                <div class="card creator-controls">
                    <div class="card-header d-flex align-items-center">
                        <strong class="mr-auto">Parts</strong>
                        <a href="#" class="btn btn-sm btn-outline-primary" id="creator-random"><i class="fas fa-dice"></i> Random</a>
                    </div>
                    <div class="card-body" id="creator-groups"></div>
                    <div class="card-footer">
                        @if (!$creator->allow_character_creation)
                            <div class="small text-muted">This creator is just for playing. Its pictures can't be saved.</div>
                        @elseif (!Auth::check())
                            <div class="small text-muted"><a href="{{ url('login') }}">Log in</a> to save your picture and use it on a character.</div>
                        @else
                            {!! Form::open(['url' => 'character-creator/' . $creator->id . '/create', 'id' => 'creator-save-form']) !!}
                            {!! Form::hidden('choices', '', ['id' => 'creator-choices']) !!}
                            @if ($creator->costDisplay)
                                <p class="small mb-2">Saving a picture costs <strong>{!! $creator->costDisplay !!}</strong>.</p>
                            @endif
                            <div class="text-right">
                                <button type="submit" class="btn btn-primary" id="creator-save"><i class="fas fa-save"></i> Save Picture</button>
                            </div>
                            {!! Form::close() !!}
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@section('scripts')
    @parent
    <script>
        (function() {
            // Groups, bottom of the picture first. Must match CharacterCreatorManager::plan().
            var groups = @json($groups);
            var state = {};
            var images = {};
            var tinted = {};

            function hex(v) {
                return /^#[0-9a-f]{6}$/i.test(v || '') ? v.toLowerCase() : '#ffffff';
            }

            function esc(s) {
                return $('<div>').text(s).html();
            }

            function option(group) {
                var choice = state[group.id];
                var found = group.options.filter(function(o) { return o.id == choice.option; })[0];
                return found || (group.mandatory ? group.options[0] : null);
            }

            // Menu: top of the picture first
            function buildMenu() {
                var $wrap = $('#creator-groups').empty();
                groups.slice().reverse().forEach(function(group) {
                    if (!group.options.length) return;
                    var $g = $('<div class="creator-group mb-3">').attr('data-group', group.id);
                    $g.append('<h5 class="mb-1">' + esc(group.name) + '</h5>');
                    var $select = $('<select class="form-control form-control-sm creator-option">');
                    if (!group.mandatory) $select.append('<option value="0">None</option>');
                    group.options.forEach(function(o) {
                        $select.append($('<option>').val(o.id).text(o.name));
                    });
                    $select.val(state[group.id].option || (group.mandatory ? group.options[0].id : 0));
                    $g.append($select).append('<div class="creator-option-controls"></div>');
                    $wrap.append($g);
                    buildControls(group);
                });
            }

            function buildControls(group) {
                var $c = $('.creator-group[data-group=' + group.id + '] .creator-option-controls').empty();
                var o = option(group);
                if (!o) return;
                var choice = state[group.id];
                o.colors.forEach(function(layer) {
                    $c.append(
                        $('<label class="creator-color">').append(
                            $('<input type="color" class="creator-layer-color">').attr('data-layer', layer.id).val(hex(choice.colors[layer.id])),
                            $('<span>').text(layer.name)
                        )
                    );
                });
                if (o.details.length) {
                    var $m = $('<select class="form-control form-control-sm creator-marking"><option value="0">No marking</option></select>');
                    o.details.forEach(function(layer) {
                        $m.append($('<option>').val(layer.id).text(layer.name));
                    });
                    $m.val(choice.marking || 0);
                    $c.append($('<div class="d-flex align-items-center mt-1">').append(
                        $m,
                        $('<input type="color" class="creator-marking-color ml-2" aria-label="Marking colour">').val(hex(choice.marking_color))
                    ));
                }
            }

            function load(url) {
                if (!images[url]) {
                    images[url] = new Promise(function(resolve, reject) {
                        var img = new Image();
                        img.onload = function() { resolve(img); };
                        img.onerror = reject;
                        img.src = url;
                    });
                }
                return images[url];
            }

            // Same maths as PHP's IMG_FILTER_COLORIZE in CharacterCreatorManager::render()
            function tint(img, color) {
                var key = img.src + color;
                if (tinted[key]) return tinted[key];
                var c = document.createElement('canvas');
                c.width = img.naturalWidth;
                c.height = img.naturalHeight;
                var ctx = c.getContext('2d');
                ctx.drawImage(img, 0, 0);
                var data = ctx.getImageData(0, 0, c.width, c.height);
                var d = data.data;
                var r = parseInt(color.substr(1, 2), 16) - 255,
                    g = parseInt(color.substr(3, 2), 16) - 255,
                    b = parseInt(color.substr(5, 2), 16) - 255;
                for (var i = 0; i < d.length; i += 4) {
                    d[i] = Math.max(0, d[i] + r);
                    d[i + 1] = Math.max(0, d[i + 1] + g);
                    d[i + 2] = Math.max(0, d[i + 2] + b);
                }
                ctx.putImageData(data, 0, 0);
                return (tinted[key] = c);
            }

            function plan() {
                var steps = [];
                groups.forEach(function(group) {
                    var o = option(group);
                    if (!o) return;
                    var choice = state[group.id];
                    o.colors.forEach(function(layer) {
                        steps.push([layer.url, hex(choice.colors[layer.id])]);
                    });
                    var marking = o.details.filter(function(l) { return l.id == choice.marking; })[0];
                    if (marking) steps.push([marking.url, hex(choice.marking_color)]);
                    if (o.lines) steps.push([o.lines, null]);
                });
                return steps;
            }

            var drawing = 0;

            function draw() {
                var mine = ++drawing;
                var steps = plan();
                $('.creator-loading').show();
                Promise.all(steps.map(function(s) { return load(s[0]); })).then(function(imgs) {
                    if (mine != drawing) return;
                    var canvas = document.getElementById('creator-canvas');
                    var ctx = canvas.getContext('2d');
                    if (imgs.length) {
                        canvas.width = imgs[0].naturalWidth;
                        canvas.height = imgs[0].naturalHeight;
                    }
                    ctx.clearRect(0, 0, canvas.width, canvas.height);
                    imgs.forEach(function(img, i) {
                        ctx.drawImage(steps[i][1] ? tint(img, steps[i][1]) : img, 0, 0);
                    });
                    $('.creator-loading').hide();
                }).catch(function() {
                    $('.creator-loading').hide();
                });
                $('#creator-choices').val(JSON.stringify(state));
            }

            groups.forEach(function(group) {
                state[group.id] = { option: group.mandatory && group.options.length ? group.options[0].id : 0, colors: {}, marking: 0, marking_color: '#ffffff' };
            });

            $(document).on('change', '.creator-option', function() {
                var id = $(this).closest('.creator-group').data('group');
                state[id] = { option: parseInt($(this).val()) || 0, colors: {}, marking: 0, marking_color: '#ffffff' };
                buildControls(groups.filter(function(g) { return g.id == id; })[0]);
                draw();
            });
            $(document).on('input change', '.creator-layer-color', function() {
                var id = $(this).closest('.creator-group').data('group');
                state[id].colors[$(this).data('layer')] = $(this).val();
                draw();
            });
            $(document).on('change', '.creator-marking', function() {
                state[$(this).closest('.creator-group').data('group')].marking = parseInt($(this).val()) || 0;
                draw();
            });
            $(document).on('input change', '.creator-marking-color', function() {
                state[$(this).closest('.creator-group').data('group')].marking_color = $(this).val();
                draw();
            });
            $('#creator-random').on('click', function(e) {
                e.preventDefault();
                var rc = function() { return '#' + ('00000' + Math.floor(Math.random() * 0xffffff).toString(16)).slice(-6); };
                groups.forEach(function(group) {
                    if (!group.options.length) return;
                    var pool = group.options.map(function(o) { return o.id; });
                    if (!group.mandatory) pool.push(0);
                    var pick = pool[Math.floor(Math.random() * pool.length)];
                    var o = group.options.filter(function(x) { return x.id == pick; })[0];
                    var colors = {};
                    if (o) o.colors.forEach(function(l) { colors[l.id] = rc(); });
                    var marks = o ? [0].concat(o.details.map(function(l) { return l.id; })) : [0];
                    state[group.id] = { option: pick, colors: colors, marking: marks[Math.floor(Math.random() * marks.length)], marking_color: rc() };
                });
                buildMenu();
                draw();
            });
            $('#creator-save-form').on('submit', function() {
                $('#creator-choices').val(JSON.stringify(state));
                $('#creator-save').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');
            });

            buildMenu();
            draw();
        })();
    </script>
@endsection
