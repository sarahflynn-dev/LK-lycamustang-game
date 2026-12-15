{{-- Fills in the phenotype when the genotype changes, unless staff have written their own.
     The dice beside the Genotype label fills in a random genotype. --}}
<script>
    (function() {
        var $genotype = $('#genotype');
        var $phenotype = $('#phenotype');
        var $message = $('<small class="form-text text-danger" aria-live="polite"></small>').insertAfter($genotype);
        var filled = '';

        function read(update) {
            if (!$genotype.val().trim()) {
                $message.text('');
                return;
            }
            $.getJSON("{{ url('world/genetics') }}", {
                genotype: $genotype.val()
            }).done(function(result) {
                $message.text(result.errors.join(' '));
                if (result.errors.length) return;
                if (update && (!$phenotype.val().trim() || $phenotype.val() === filled)) {
                    $phenotype.val(result.phenotype);
                }
                filled = result.phenotype;
            });
        }

        $genotype.on('change', function() {
            read(true);
        });
        read(false);

        // The dice: a random genotype, in locus order, that the server has checked has a phenotype
        var $label = $('label[for="genotype"]');
        var $help = $label.nextAll('.help-icon').first();
        var $dice = $('<a href="#" class="genotype-dice" title="Random genotype" aria-label="Random genotype"><i class="fas fa-dice" aria-hidden="true"></i></a>')
            .insertAfter($help.length ? $help : $label);
        var rolling = false;
        $dice.on('click', function(e) {
            e.preventDefault();
            if (rolling) return;
            rolling = true;
            $dice.addClass('rolling');
            $.getJSON("{{ url('world/genetics/random') }}").done(function(result) {
                $genotype.val(result.genotype).trigger('change');
            }).fail(function() {
                $message.text('Couldn\'t make a random genotype. Please try again.');
            }).always(function() {
                rolling = false;
                $dice.removeClass('rolling');
            });
        });
    })();
</script>
