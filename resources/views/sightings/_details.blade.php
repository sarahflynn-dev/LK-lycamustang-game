<div class="row no-gutters sighting-details">
    @foreach (['Temperament' => $sighting->temperament, 'Breed' => $sighting->breed, 'Sex' => $sighting->sex, 'Genotype' => $sighting->genotype, 'Phenotype' => $sighting->phenotype, 'Abnormality' => $sighting->anomaly] as $label => $value)
        @if ($value)
            <div class="col-5 col-lg-4"><strong>{{ $label }}</strong></div>
            <div class="col-7 col-lg-8">{{ $value }}</div>
        @endif
    @endforeach
</div>
