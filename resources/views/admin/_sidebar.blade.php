@php
    // Sections the user can see, in 'position' order, under their group headings (config/lorekeeper/admin_sidebar.php)
    $sidebarGroups = collect(config('lorekeeper.admin_sidebar'))
        ->filter(fn($section) => Auth::user()->isAdmin || Auth::user()->hasPower($section['power']))
        ->sortBy(fn($section) => $section['position'] ?? 999)
        ->groupBy(fn($section) => $section['group'] ?? 'Other', true);

    // How many submissions are waiting in the Queues section, counted as the dashboard does
    $sidebarQueueCount = 0;
    if (Auth::user()->isAdmin || Auth::user()->hasPower('manage_submissions')) {
        $sidebarQueueCount = App\Models\Submission\Submission::where('status', 'Pending')->count();
        if (Settings::get('gallery_submissions_require_approval')) {
            $sidebarQueueCount += App\Models\Gallery\GallerySubmission::collaboratorApproved()
                ->where('status', 'Pending')
                ->count();
        }
        $sidebarQueueCount += App\Models\Gallery\GallerySubmission::awaitingXp()->count();
        if (Settings::get('gallery_submissions_reward_currency')) {
            $sidebarQueueCount += App\Models\Gallery\GallerySubmission::requiresAward()
                ->where('is_valued', 0)
                ->count();
        }
    }
@endphp

<ul class="admin-sidebar">
    <li class="sidebar-header"><a href="{{ url('admin') }}" class="card-link"><i class="fas fa-home fa-fw" aria-hidden="true"></i>Dashboard</a></li>

    @foreach ($sidebarGroups as $group => $sections)
        <li class="sidebar-group">{{ $group }}</li>
        @foreach ($sections as $key => $section)
            <li class="sidebar-section">
                <div class="sidebar-section-header" data-toggle="collapse" href="#collapse-{{ Str::slug($key) }}" role="button" aria-expanded="false" aria-controls="collapse-{{ Str::slug($key) }}">
                    <i class="{{ $section['icon'] ?? 'fas fa-folder' }} fa-fw" aria-hidden="true"></i>
                    <span class="sidebar-section-name">{{ $key }}</span>
                    @if ($key == 'Queues' && $sidebarQueueCount)
                        <span class="sidebar-count" title="{{ $sidebarQueueCount }} waiting for review">{{ $sidebarQueueCount }}</span>
                    @endif
                </div>

                <div class="{{ config('lorekeeper.extensions.collapsible_admin_sidebar') ? 'collapse' : '' }} collapse-{{ Str::slug($key) }}" id="collapse-{{ Str::slug($key) }}">
                    @php
                        // Dividers (['divider' => true]) stay where the config puts them. The links between two dividers
                        // are ordered by name, or by 'sort' if the link has one. Links the user can't use are left out,
                        // and so is a divider with nothing left on one side of it.
                        $linkBlocks = [[]];
                        foreach ($section['links'] as $item) {
                            if (!empty($item['divider'])) {
                                $linkBlocks[] = [];
                            } elseif (!isset($item['power']) || Auth::user()->isAdmin || Auth::user()->hasPower($item['power'])) {
                                $linkBlocks[count($linkBlocks) - 1][] = $item;
                            }
                        }
                        $linkBlocks = array_values(array_filter($linkBlocks));
                        foreach ($linkBlocks as &$block) {
                            usort($block, fn($a, $b) => strcmp($a['sort'] ?? $a['name'], $b['sort'] ?? $b['name']));
                        }
                        unset($block);
                    @endphp
                    @foreach ($linkBlocks as $block)
                        @if (!$loop->first)
                            <hr class="sidebar-divider" />
                        @endif
                        @foreach ($block as $item)
                            <div class="sidebar-item">
                                <a href="{{ url($item['url']) }}" class="collapse-link {{ set_active($item['url'] . '*') }}">{{ $item['name'] }}</a>
                            </div>
                        @endforeach
                    @endforeach
                </div>
            </li>
        @endforeach
    @endforeach

</ul>

@if (config('lorekeeper.extensions.collapsible_admin_sidebar'))
    @section('scripts')
        <script>
            $(document).ready(function() {
                let currentCollapse = $(".sidebar-section").find('.collapse');
                [...currentCollapse].forEach(element => {
                    let links = $(element).find('.collapse-link');
                    [...links].forEach(link => {
                        isActive = link.classList.contains('active');
                        if (isActive) {
                            let active = $(link).closest('.collapse');
                            $(active).addClass('show');
                        }
                    })
                })
            })
        </script>
    @endsection
@endif
