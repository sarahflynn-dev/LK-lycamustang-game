{{-- Opens the Re-Roll Geno or Re-Roll Foal window; see site.js --}}
@php $rerollName = $rerollType == 'foal' ? 'Foal' : 'Geno'; @endphp
<button type="button" class="badge badge-pill geno-edits geno-reroll" data-url="{{ $geno->url . '/reroll' }}" data-heading="Re-Roll {{ $rerollName }}" data-toggle="tooltip" title="Re-roll {{ $rerollName }}?"><i class="fas {{ $rerollType == 'foal' ? 'fa-repeat' : 'fa-dice' }}" aria-hidden="true"></i><span class="sr-only">Re-roll {{ $geno->fullName }}</span></button>
