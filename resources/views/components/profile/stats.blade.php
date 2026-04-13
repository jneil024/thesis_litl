@php
    $routePrefix = (auth()->user()->id == $user->id ? 'profile' : 'user');
    $routeParams = [];
    if ($routePrefix == 'user') {
        $routeParams['user'] = $user;
        $routeParams['slug'] = Str::slug($user->name);
    }
@endphp

<div class="w-full flex flex-wrap">
    <a href="{{ route($routePrefix . '.discussions', $routeParams) }}" class="lg:w-1/4 w-1/2 p-3">
        <div class="w-full rounded-lg hover:shadow border border-slate-200 bg-white flex justify-start items-center gap-5 p-5">
            <span class="w-12 h-12 flex justify-center items-center text-center bg-orange-100 text-orange-500 rounded-full">
                <i class="fa-solid fa-bars"></i>
            </span>
            <div class="flex flex-col gap-0">
                <span class="text-slate-500 text-sm">Total discussions</span>
                <span class="text-slate-700 text-lg font-medium">{{ $discussions }}</span>
            </div>
        </div>
    </a>

    <a href="{{ route($routePrefix . '.replies', $routeParams) }}" class="lg:w-1/4 w-1/2 p-3">
        <div class="w-full rounded-lg hover:shadow border border-slate-200 bg-white flex justify-start items-center gap-5 p-5">
            <span class="w-12 h-12 flex justify-center items-center text-center bg-blue-100 text-blue-500 rounded-full">
                <i class="fa-regular fa-comment"></i>
            </span>
            <div class="flex flex-col gap-0">
                <span class="text-slate-500 text-sm">Total replies</span>
                <span class="text-slate-700 text-lg font-medium">{{ $replies }}</span>
            </div>
        </div>
    </a>

    <a href="{{ route($routePrefix . '.comments', $routeParams) }}" class="lg:w-1/4 w-1/2 p-3">
        <div class="w-full rounded-lg hover:shadow border border-slate-200 bg-white flex justify-start items-center gap-5 p-5">
            <span class="w-12 h-12 flex justify-center items-center text-center bg-purple-100 text-purple-500 rounded-full">
                <i class="fa-regular fa-comments"></i>
            </span>
            <div class="flex flex-col gap-0">
                <span class="text-slate-500 text-sm">Total comments</span>
                <span class="text-slate-700 text-lg font-medium">{{ $comments }}</span>
            </div>
        </div>
    </a>

    <a href="{{ route($routePrefix . '.likes', $routeParams) }}" class="lg:w-1/4 w-1/2 p-3">
        <div class="w-full rounded-lg hover:shadow border border-slate-200 bg-white flex justify-start items-center gap-5 p-5">
            <span class="w-12 h-12 flex justify-center items-center text-center bg-green-100 text-green-500 rounded-full">
                <i class="fa-regular fa-thumbs-up"></i>
            </span>
            <div class="flex flex-col gap-0">
                <span class="text-slate-500 text-sm">Total likes</span>
                <span class="text-slate-700 text-lg font-medium">{{ $likes }}</span>
            </div>
        </div>
    </a>

    @if(auth()->user()->id == $user->id)
        <a href="{{ route($routePrefix . '.following-discussions', $routeParams) }}" class="lg:w-1/3 w-full p-3">
            <div class="w-full rounded-lg hover:shadow border border-slate-200 bg-white flex justify-start items-center gap-5 p-5">
            <span class="w-12 h-12 flex justify-center items-center text-center bg-green-100 text-green-500 rounded-full">
                <i class="fa-solid fa-star"></i>
            </span>
                <div class="flex flex-col gap-0">
                    <span class="text-slate-500 text-sm">Total following discussions</span>
                    <span class="text-slate-700 text-lg font-medium">{{ $followingDiscussions }}</span>
                </div>
            </div>
        </a>

        <a href="{{ route($routePrefix . '.not-following-discussions', $routeParams) }}" class="lg:w-1/3 w-full p-3">
            <div class="w-full rounded-lg hover:shadow border border-slate-200 bg-white flex justify-start items-center gap-5 p-5">
            <span class="w-12 h-12 flex justify-center items-center text-center bg-orange-100 text-orange-500 rounded-full">
                <i class="fa-regular fa-star"></i>
            </span>
                <div class="flex flex-col gap-0">
                    <span class="text-slate-500 text-sm">Total Not following discussions</span>
                    <span class="text-slate-700 text-lg font-medium">{{ $notFollowingDiscussions }}</span>
                </div>
            </div>
        </a>

        <a href="{{ route($routePrefix . '.ignoring-discussions', $routeParams) }}" class="lg:w-1/3 w-full p-3">
            <div class="w-full rounded-lg hover:shadow border border-slate-200 bg-white flex justify-start items-center gap-5 p-5">
            <span class="w-12 h-12 flex justify-center items-center text-center bg-red-100 text-red-500 rounded-full">
                <i class="fa-regular fa-eye-slash"></i>
            </span>
                <div class="flex flex-col gap-0">
                    <span class="text-slate-500 text-sm">Total ignoring discussions</span>
                    <span class="text-slate-700 text-lg font-medium">{{ $ignoringDiscussions }}</span>
                </div>
            </div>
        </a>
    @endif
</div>

<!-- Line Graph Section -->
<div class="w-full p-5 bg-white border border-slate-200 rounded-lg shadow-sm mt-6">
    <h2 class="text-lg font-semibold text-slate-700 mb-4">Forum Activity Overview</h2>
    <div class="w-full h-96">
        <canvas id="forumActivityChart"></canvas>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctx = document.getElementById('forumActivityChart').getContext('2d');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: [
                'Discussions',
                'Replies',
                'Comments',
                'Likes'
                @if(auth()->user()->id == $user->id)
                    , 'Following Discussions',
                    'Not Following Discussions',
                    'Ignoring Discussions'
                @endif
            ],
            datasets: [{
                label: 'Forum Activity',
                data: [
                    {{ $discussions }},
                    {{ $replies }},
                    {{ $comments }},
                    {{ $likes }}
                    @if(auth()->user()->id == $user->id)
                        , {{ $followingDiscussions }},
                        {{ $notFollowingDiscussions }},
                        {{ $ignoringDiscussions }}
                    @endif
                ],
                borderColor: '#3b82f6',
                backgroundColor: 'rgba(59, 130, 246, 0.2)',
                pointBackgroundColor: [
                    '#f97316', // orange - discussions
                    '#3b82f6', // blue - replies
                    '#a855f7', // purple - comments
                    '#22c55e', // green - likes
                    @if(auth()->user()->id == $user->id)
                        '#16a34a', // following
                        '#fb923c', // not following
                        '#ef4444'  // ignoring
                    @endif
                ],
                pointBorderColor: '#fff',
                pointRadius: 6,
                pointHoverRadius: 8,
                tension: 0.4, // smooth curve
                fill: true
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                title: {
                    display: true,
                    text: 'Forum Activity Summary (Line Graph)',
                    font: { size: 16, weight: 'bold' }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.label + ': ' + context.formattedValue;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: { display: true, text: 'Total Count' }
                },
                x: {
                    title: { display: true, text: 'Activity Type' }
                }
            }
        }
    });
</script>

<div class="mt-4 flex flex-wrap gap-4 text-sm text-slate-600">
    <div><span class="inline-block w-3 h-3 rounded-full bg-[#f97316] mr-1"></span>Discussions</div>
    <div><span class="inline-block w-3 h-3 rounded-full bg-[#3b82f6] mr-1"></span>Replies</div>
    <div><span class="inline-block w-3 h-3 rounded-full bg-[#a855f7] mr-1"></span>Comments</div>
    <div><span class="inline-block w-3 h-3 rounded-full bg-[#22c55e] mr-1"></span>Likes</div>
    @if(auth()->user()->id == $user->id)
        <div><span class="inline-block w-3 h-3 rounded-full bg-[#16a34a] mr-1"></span>Following Discussions</div>
        <div><span class="inline-block w-3 h-3 rounded-full bg-[#fb923c] mr-1"></span>Not Following</div>
        <div><span class="inline-block w-3 h-3 rounded-full bg-[#ef4444] mr-1"></span>Ignoring</div>
    @endif
</div>