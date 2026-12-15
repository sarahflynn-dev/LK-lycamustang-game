{{-- Fills in the phenotype when the genotype changes, unless staff have written their own --}}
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
    })();
</script>
