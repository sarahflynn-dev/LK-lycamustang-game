{{-- The "Add from Genotype" button beside Add Trait. It needs the #genotype field, and the trait list with its hidden template row --}}
<script>
    $(document).ready(function() {
        // Adds the traits that show in the genotype above, leaving out any that are already listed
        $('#add-genotype-features').on('click', function(e) {
            e.preventDefault();
            var $button = $(this);
            var $message = $('#genotype-features-message');
            var genotype = $('#genotype').val().trim();
            if (!genotype) {
                $message.text('Fill in the Genotype first.');
                return;
            }
            if ($button.hasClass('disabled')) return;
            $button.addClass('disabled');
            $.getJSON("{{ url('world/genetics') }}", {
                genotype: genotype
            }).done(function(result) {
                if (result.errors.length) {
                    $message.text(result.errors.join(' '));
                    return;
                }
                var ids = {};
                $('.feature-row .feature-select option').each(function() {
                    ids[$(this).text().trim()] = this.value;
                });
                var added = [];
                var missing = [];
                result.traits.forEach(function(name) {
                    var $selects = $('#featureList select.feature-select');
                    var isListed = $selects.toArray().some(function(select) {
                        return select.value && select.value === ids[name];
                    });
                    if (!ids[name]) {
                        missing.push(name);
                    } else if (!isListed) {
                        // Fills an empty row if there is one
                        var $empty = $selects.filter(function() {
                            return !this.value;
                        }).first();
                        if (!$empty.length) {
                            $('#add-feature').trigger('click');
                            $empty = $('#featureList select.feature-select').last();
                        }
                        $empty[0].selectize.setValue(ids[name]);
                        added.push(name);
                    }
                });
                $message.text((added.length ? 'Added ' + added.join(', ') + '.' : 'Nothing new to add.') + (missing.length ? ' Not in the site\'s traits: ' + missing.join(', ') + '.' : ''));
            }).fail(function() {
                $message.text('Couldn\'t read the genotype. Please try again.');
            }).always(function() {
                $button.removeClass('disabled');
            });
        });
    });
</script>
