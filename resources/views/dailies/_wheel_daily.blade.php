<div class="daily-wheel-wrap text-{{ $wheel->alignment }} mb-3" @if ($wheel->backgroundUrl) style="background-image: url('{{ $wheel->backgroundUrl }}');" @endif>
    <div class="{{ $wheel->marginAlignment() }} daily-wheel" style="max-width: {{ $wheel->size }}px;">
        <div class="text-center daily-wheel-stopper"><img src="{{ $wheel->stopperUrl }}" alt="" /></div>
        <div id="dailyWheelContainer" class="w-100">
            <canvas id="dailyWheel" class="{{ $canRoll ? 'can-spin' : 'disabled' }}" width="{{ $wheel->size }}" height="{{ $wheel->size }}" role="button" aria-label="{{ $canRoll ? 'Spin the wheel' : 'Wheel (already spun)' }}" tabindex="{{ $canRoll ? 0 : -1 }}">
                Your browser can't show the wheel.
            </canvas>
        </div>
        @if (Auth::check())
            <div class="text-center mt-2">
                <button type="button" id="dailyWheelSpin" class="btn btn-primary" @disabled(!$canRoll)>
                    <i class="fas fa-sync-alt mr-1"></i>{{ $canRoll ? 'Spin!' : 'Spun' }}
                </button>
            </div>
        @endif
    </div>
</div>

@if ($daily->parsed_description)
    <div class="text-center parsed-text">{!! $daily->parsed_description !!}</div>
@endif

@include('dailies._status')

@if ($daily->progress_display != 'none' && $daily->rewards->count())
    <div class="card mt-4 daily-progress">
        <div class="card-header">
            <h4 class="mb-0">Prizes</h4>
        </div>
        <div class="card-body">
            <div class="row">
                @foreach ($daily->rewards->sortBy('step')->groupBy('step') as $segment => $rewards)
                    <div class="col-lg-2 col-md-3 col-4 mb-3">
                        <div class="daily-step unlocked h-100">
                            <div class="daily-step-head">{{ $segment == 0 ? 'Other' : $segment }}</div>
                            <div class="daily-step-body">
                                @foreach ($rewards as $reward)
                                    <div class="daily-reward">
                                        @if ($reward->rewardImage)
                                            <img src="{{ $reward->rewardImage }}" alt="{{ $reward->rewardName }}" />
                                        @endif
                                        <div>{{ $reward->quantity }}× {{ $reward->rewardName }}</div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endif

@section('scripts')
    @parent
    <script src="{{ asset('js/winwheel.min.js') }}"></script>
    <script src="{{ asset('js/tweenmax.min.js') }}"></script>
    <script>
        $(function() {
            var storageKey = 'dailyWheelAngle{{ $daily->id }}';
            var canvas = document.getElementById('dailyWheel');
            var container = document.getElementById('dailyWheelContainer');
            var spinning = false;

            var theWheel = new Winwheel({
                canvasId: 'dailyWheel',
                numSegments: {{ (int) $wheel->segment_number }},
                outerRadius: {{ (int) ($wheel->size / 2 - 10) }},
                drawMode: '{{ $wheel->wheel_extension ? 'image' : 'code' }}',
                drawText: true,
                textFontSize: {{ (int) $wheel->text_fontsize }},
                textOrientation: @json($wheel->text_orientation ?: 'curved'),
                textAlignment: 'outer',
                textMargin: 5,
                textFontFamily: 'Roboto, sans-serif',
                textLineWidth: 1,
                textFillStyle: '#2b2220',
                strokeStyle: '#fff8ef',
                lineWidth: 2,
                rotationAngle: parseInt(sessionStorage.getItem(storageKey) || 0, 10),
                segments: @json($wheel->wheelSegments),
                animation: {
                    type: 'spinToStop',
                    duration: 5,
                    spins: 5,
                    callbackFinished: function() {
                        sessionStorage.setItem(storageKey, Math.round(theWheel.getRotationPosition()));
                        window.location.reload();
                    }
                }
            });

            @if ($wheel->wheelUrl)
                var wheelImage = new Image();
                wheelImage.onload = function() {
                    theWheel.wheelImage = wheelImage;
                    resize();
                };
                wheelImage.src = @json($wheel->wheelUrl);
            @endif

            function resize() {
                var size = Math.min(container.clientWidth, {{ (int) $wheel->size }});
                canvas.width = size;
                canvas.height = size;
                theWheel.outerRadius = size / 2 - 10;
                theWheel.centerX = size / 2;
                theWheel.centerY = size / 2;
                theWheel.draw();
            }
            $(window).on('resize', resize);
            resize();

            function spin() {
                if (spinning || !$(canvas).hasClass('can-spin')) return;
                spinning = true;
                $('#dailyWheelSpin').prop('disabled', true);
                $.ajax({
                    type: 'POST',
                    url: @json($daily->url),
                    data: { _token: @json(csrf_token()) },
                    dataType: 'json',
                }).done(function(res) {
                    $(canvas).removeClass('can-spin').addClass('disabled');
                    theWheel.animation.stopAngle = theWheel.getRandomForSegment(res.segment);
                    theWheel.rotationAngle = theWheel.rotationAngle % 360;
                    theWheel.startAnimation();
                }).fail(function(xhr) {
                    alert((xhr.responseJSON && xhr.responseJSON.error) || 'Something went wrong. Please refresh the page and try again.');
                    window.location.reload();
                });
            }
            $(canvas).on('click', spin).on('keydown', function(e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    spin();
                }
            });
            $('#dailyWheelSpin').on('click', spin);
        });
    </script>
@endsection
