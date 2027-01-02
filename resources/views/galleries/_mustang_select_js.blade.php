{{-- Mustangs, handlers and item addons on the submission form, and the XP estimate. The estimate is only a guide:
     App\Services\XpManager works out the real amount when the form is saved. --}}
<script>
    $(document).ready(function() {
        var urls = {
            mustang: '{{ url('gallery/submit/mustang') }}/',
            handler: '{{ url('gallery/submit/handler') }}/'
        };
        var $form = $('#gallerySubmissionForm');
        var $addons = $('#xpAddons');

        $form.find('.submission-character').each(function() {
            attachListeners($(this));
        });
        $form.find('#handlers .character-code').selectize();

        $('#addMustang').on('click', function(e) {
            e.preventDefault();
            addRow('#mustangComponents', '#mustangs');
        });
        $('#addHandler').on('click', function(e) {
            e.preventDefault();
            addRow('#handlerComponents', '#handlers');
        });

        function addRow(from, to) {
            var $clone = $(from).find('.submission-character').clone();
            attachListeners($clone);
            $(to).append($clone);
            $clone.find('.character-code').selectize();
        }

        function attachListeners($row) {
            // Named, as selectize adds inputs of its own that also change
            $row.find('select.character-code').on('change', function() {
                var code = $(this).val();
                var $loaded = $row.find('.mustang-image-loaded');
                // The choices were for whoever was here before
                $row.find('.xp-choices').addClass('hide').find('.xp-select').val('');
                $row.find('.mustang-image-blank').toggleClass('hide', !!code);
                $loaded.toggleClass('hide', !code).empty();
                update();
                if (!code) return;
                $loaded.load(urls[$row.data('type')] + encodeURIComponent(code), function(response, status) {
                    if ($row.find('select.character-code').val() !== code) return;
                    if (status === 'error') $loaded.text('This character could not be loaded.');
                    $row.find('.xp-choices').toggleClass('hide', !$loaded.find('.mustang-info').data('id'));
                    update();
                });
            });
            $row.find('.remove-character').on('click', function(e) {
                e.preventDefault();
                $row.remove();
                update();
            });
        }

        // The characters picked so far, with their own XP. It's null until all of their choices are made.
        function characters() {
            return $form.find('.submission-character').map(function() {
                var $row = $(this);
                var $code = $row.find('select.character-code');
                if (!$code.val()) return null;
                var xp = 0;
                var picked = 0;
                var $selects = $row.find('.xp-select').each(function() {
                    if ($(this).val()) picked++;
                    xp += Number($(this).find('option:selected').data('xp') || 0);
                });
                return {
                    type: $row.data('type'),
                    code: $row.data('type') + ':' + $code.val(),
                    name: $.trim($code.find('option:selected').text()),
                    complete: $selects.length > 0 && picked === $selects.length,
                    started: picked > 0,
                    xp: xp
                };
            }).get();
        }

        function update() {
            if (!$('#xpEstimate').length) return;
            var list = characters();
            var shared = 0;
            $form.find('.xp-shared').each(function() {
                shared += Number($(this).find('option:selected').data('xp') || 0);
            });

            // Each addon can go to any character of the right kind
            var extra = {};
            $form.find('.xp-addon').each(function() {
                var $target = $(this).find('.xp-addon-target');
                var gives = $(this).find('.xp-addon-stack option:selected').data('xp') || {};
                var current = $target.val() || $target.data('selected');
                $target.find('option:not(:first)').remove();
                list.forEach(function(character) {
                    if (gives[character.type] === undefined) return;
                    $target.append($('<option>').val(character.code).text(character.name));
                });
                $target.val(current);
                if ($target.val() === null) $target.val('');
                $target.data('selected', '');
                // An item needs someone in the piece that it can be used on
                var types = Object.keys(gives);
                var usable = !types.length || list.some(function(character) {
                    return gives[character.type] !== undefined;
                });
                var kind = types.join(' or ');
                $(this).find('.xp-addon-error').text(usable ? '' : 'This can only be used on a ' + kind + ', but no ' + kind + ' is linked to this piece. Add one above, or remove the item.');
                var code = $target.val();
                if (code) extra[code] = (extra[code] || 0) + gives[code.split(':')[0]];
            });

            var total = 0;
            var parts = [];
            var unfinished = [];
            list.forEach(function(character) {
                if (character.complete) {
                    var xp = character.xp + shared + (extra[character.code] || 0);
                    total += xp;
                    parts.push(character.name + ' ' + xp);
                } else if (character.started || extra[character.code]) {
                    unfinished.push(character.name);
                }
            });
            $('#xpEstimate').text(total);
            $('#xpBreakdown').text(parts.length > 1 ? parts.join(' + ') : '');
            $('#xpUnfinished').text(unfinished.length ? 'Finish the choices for ' + unfinished.join(' and ') + ' to count them.' : '');
            $('#addAddon').toggleClass('hide', $addons.find('.xp-addon').length >= Number($addons.data('max')));
        }

        $('#addAddon').on('click', function(e) {
            e.preventDefault();
            $addons.append($('#xpAddonComponents').find('.xp-addon').clone());
            update();
        });
        $form.on('click', '.remove-addon', function(e) {
            e.preventDefault();
            $(this).closest('.xp-addon').remove();
            update();
        });
        // Stops before the confirmation window, so that a chosen image isn't lost
        $('#submitButton').on('click', function(e) {
            var $errors = $form.find('.xp-addon-error:not(:empty)');
            if (!$errors.length) return;
            e.preventDefault();
            e.stopImmediatePropagation();
            $errors[0].closest('.xp-addon').scrollIntoView({
                block: 'center'
            });
            $errors.first().closest('.xp-addon').find('.xp-addon-stack').focus();
        });
        $form.on('change', '.xp-select, .xp-addon-stack, .xp-addon-target', update);

        update();
    });
</script>
