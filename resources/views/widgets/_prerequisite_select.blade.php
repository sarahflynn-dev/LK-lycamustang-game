@php
    $prerequisiteRows = old('prerequisites') ?? $object->prerequisites->map(fn($row) => ['type' => $row->requirement_type, 'id' => $row->requirement_id, 'quantity' => $row->quantity])->all();
    $notOut = $object->prerequisites->filter(fn($row) => !$row->isOut);
@endphp
<h3>Prerequisites (Optional)</h3>
<p>{{ $help }} Players need everything in this list. Items are only checked, not taken.</p>
@if ($notOut->count())
    <div class="alert alert-warning">New players can't meet this yet, because these are hidden from them: {{ $notOut->map(fn($row) => $row->requirement->name)->implode(', ') }}.</div>
@endif
<style>
    .prerequisite-target .selectize-input {
        vertical-align: top;
    }
</style>
<div id="prerequisiteList"></div>
<button type="button" class="btn btn-secondary mb-4" id="addPrerequisite">Add Prerequisite</button>

<template id="prerequisiteRow">
    <div class="form-row align-items-center mb-2 prerequisite-row">
        <div class="col-md-4 mb-2 mb-md-0">
            <select class="form-control prerequisite-type" aria-label="Type of prerequisite">
                @foreach (App\Models\Prerequisite\Prerequisite::LABELS as $type => $label)
                    <option value="{{ $type }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col mb-2 mb-md-0 prerequisite-target"></div>
        <div class="col-3 col-md-2 mb-2 mb-md-0 prerequisite-quantity">
            <input type="number" class="form-control" min="1" max="9999" value="1" required aria-label="Quantity" title="Quantity">
        </div>
        <div class="col-auto mb-2 mb-md-0">
            <button type="button" class="btn btn-danger remove-prerequisite">Remove</button>
        </div>
    </div>
</template>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        var options = @json(app(App\Services\PrerequisiteService::class)->getOptions($object));
        var next = 0;

        function showTargets($row, value) {
            var type = $row.find('.prerequisite-type').val();
            var $select = $('<select required aria-label="Prerequisite"></select>').attr('name', $row.data('name') + '[id]');
            $('<option value=""></option>').appendTo($select);
            options[type].forEach(function(option) {
                $('<option></option>').val(option.value).text(option.text).appendTo($select);
            });
            $row.find('.prerequisite-target').empty().append($select);
            $select.val(value || '').selectize({
                placeholder: options[type].length ? 'Choose one' : 'None have been made yet'
            });
            $row.find('.prerequisite-quantity').toggle(type == 'Item').find('input').prop('disabled', type != 'Item');
        }

        function addRow(data) {
            var $row = $(document.getElementById('prerequisiteRow').content.firstElementChild.cloneNode(true));
            $row.data('name', 'prerequisites[' + next++ + ']');
            $row.find('.prerequisite-type').attr('name', $row.data('name') + '[type]').val(data.type);
            $row.find('.prerequisite-quantity input').attr('name', $row.data('name') + '[quantity]').val(data.quantity || 1);
            $('#prerequisiteList').append($row);
            showTargets($row, data.id);
        }

        @json(array_values($prerequisiteRows)).forEach(addRow);
        $('#addPrerequisite').on('click', function() {
            addRow({
                type: 'Role'
            });
        });
        $('#prerequisiteList').on('change', '.prerequisite-type', function() {
            showTargets($(this).closest('.prerequisite-row'));
        }).on('click', '.remove-prerequisite', function() {
            $(this).closest('.prerequisite-row').remove();
        });
    });
</script>
