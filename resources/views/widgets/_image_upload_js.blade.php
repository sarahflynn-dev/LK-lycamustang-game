<script>
    $(document).ready(function() {


        // Designers and artists //////////////////////////////////////////////////////////////////////

        // Currency menus are set up by _bank_select_js
        $('.selectize').not('.bank-row .selectize').selectize();
        $('.add-designer').on('click', function(e) {
            e.preventDefault();
            addDesignerRow($(this));
        });

        function addDesignerRow($trigger) {
            var $clone = $('.designer-row').clone();
            $('#designerList').append($clone);
            $clone.removeClass('hide designer-row');
            $clone.addClass('d-flex');
            $clone.find('.add-designer').on('click', function(e) {
                e.preventDefault();
                addDesignerRow($(this));
            })
            $trigger.css({
                visibility: 'hidden'
            });
            $clone.find('.designer-select').selectize();
        }

        $('.add-artist').on('click', function(e) {
            e.preventDefault();
            addArtistRow($(this));
        });

        function addArtistRow($trigger) {
            var $clone = $('.artist-row').clone();
            $('#artistList').append($clone);
            $clone.removeClass('hide artist-row');
            $clone.addClass('d-flex');
            $clone.find('.add-artist').on('click', function(e) {
                e.preventDefault();
                addArtistRow($(this));
            })
            $trigger.css({
                visibility: 'hidden'
            });
            $clone.find('.artist-select').selectize();
        }

        // Traits /////////////////////////////////////////////////////////////////////////////////////

        @if (config('lorekeeper.extensions.organised_traits_dropdown'))
            $('.initial.feature-select').selectize({
                render: {
                    item: featureSelectedRender
                }
            });
        @else
            $('.initial.feature-select').selectize();
        @endif
        $('#add-feature').on('click', function(e) {
            e.preventDefault();
            addFeatureRow();
        });
        $('.remove-feature').on('click', function(e) {
            e.preventDefault();
            removeFeatureRow($(this));
        })

        function addFeatureRow() {
            var $clone = $('.feature-row').clone();
            $('#featureList').append($clone);
            $clone.removeClass('hide feature-row');
            $clone.addClass('d-flex');
            $clone.find('.remove-feature').on('click', function(e) {
                e.preventDefault();
                removeFeatureRow($(this));
            })
            @if (config('lorekeeper.extensions.organised_traits_dropdown'))
                $clone.find('.feature-select').selectize({
                    render: {
                        item: featureSelectedRender
                    }
                });
            @else
                $clone.find('.feature-select').selectize();
            @endif
        }

        function removeFeatureRow($trigger) {
            $trigger.parent().remove();
        }

        function featureSelectedRender(item, escape) {
            return '<div><span>' + escape(item["text"].trim()) + ' (' + escape(item["optgroup"].trim()) + ')' + '</span></div>';
        }



    });
</script>
