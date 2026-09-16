<x-app-layout>
    <div class="space-y-12">
        {{-- Reading Stats Section --}}
        <section>
            <h2 class="text-2xl font-bold text-gray-800 dark:text-gray-200 mb-4">Your Progress</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Reading Streak --}}
                <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow">
                    <h3 class="font-bold text-lg text-gray-800 dark:text-gray-200">Reading Streak</h3>
                    <p class="text-5xl font-bold text-indigo-600 dark:text-indigo-400 mt-2">{{ $user->reading_streak }} <span class="text-xl font-medium text-gray-500 dark:text-gray-400">days</span></p>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">Keep it up to build a great reading habit!</p>
                </div>

                {{-- Reading Goal --}}
                <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow">
                    <h3 class="font-bold text-lg text-gray-800 dark:text-gray-200">Yearly Goal</h3>
                    <p class="text-5xl font-bold text-green-600 dark:text-green-400 mt-2">{{ $user->reading_goal_progress['finished'] }} / {{ $user->reading_goal_progress['goal'] }} <span class="text-xl font-medium text-gray-500 dark:text-gray-400">books</span></p>
                    <div class="w-full bg-gray-200 rounded-full h-2.5 dark:bg-gray-700 mt-3">
                        <div class="bg-green-600 h-2.5 rounded-full" style="width: {{ $user->reading_goal_progress['percentage'] }}%"></div>
                    </div>
                    <details class="mt-4 text-sm">
                        <summary class="cursor-pointer text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200">Update your goal</summary>
                        <form action="{{ route('goal.update') }}" method="POST" class="mt-2 flex items-center gap-2">
                            @csrf
                            <input type="number" name="reading_goal" value="{{ $user->reading_goal }}" class="w-24 p-2 border border-gray-300 rounded-md dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" min="1">
                            <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700">Save</button>
                        </form>
                        @error('reading_goal')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </details>
                </div>
            </div>
        </section>

        {{-- Community Section --}}
        <section>
            <h2 class="text-2xl font-bold text-gray-800 dark:text-gray-200 mb-4">Community Spotlight</h2>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                @forelse($activeUsers as $activeUser)
                    <a href="{{ route('profile.show', $activeUser) }}" class="bg-white dark:bg-gray-800 p-4 rounded-lg shadow text-center hover:shadow-lg transition-shadow">
                        <div class="w-16 h-16 rounded-full bg-gray-200 dark:bg-gray-700 mx-auto flex items-center justify-center text-2xl font-bold text-gray-600 dark:text-gray-300">
                            {{ strtoupper(substr($activeUser->name, 0, 1)) }}
                        </div>
                        <h4 class="mt-2 font-bold text-gray-800 dark:text-gray-200">{{ $activeUser->name }}</h4>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ $activeUser->books_count }} books</p>
                    </a>
                @empty
                    <div class="col-span-full text-center text-gray-500 dark:text-gray-400 py-8">
                        <p>It's a bit quiet here... keep reading to see who shares your tastes!</p>
                    </div>
                @endforelse
            </div>
        </section>


        {{-- Reading Chart Section --}}
        <section>
            <h2 class="text-2xl font-bold text-gray-800 dark:text-gray-200 mb-4">Your {{ now()->year }} Reading</h2>
            <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow">
                <canvas id="readingChart"></canvas>
            </div>
        </section>

        {{-- Currently Reading Section --}}
        <section>
            <h2 class="text-2xl font-bold text-gray-800 dark:text-gray-200 mb-4">Currently Reading ({{ $readingBooks->total() }})</h2>
            @if($readingBooks->count())
                <div class="book-grid">
                    @foreach ($readingBooks as $book)
                        <x-book-card-v2 :book="$book" />
                    @endforeach
                </div>
                <div class="mt-6">{{ $readingBooks->links() }}</div>
            @else
                <p class="text-gray-500 dark:text-gray-400">You are not currently reading any books.</p>
            @endif
        </section>

        {{-- Finished Section --}}
        <section>
            <h2 class="text-2xl font-bold text-gray-800 dark:text-gray-200 mb-4">Finished ({{ $readBooks->total() }})</h2>
            @if($readBooks->count())
                <div class="book-grid">
                    @foreach ($readBooks as $book)
                        <x-book-card-v2 :book="$book" />
                    @endforeach
                </div>
                <div class="mt-6">{{ $readBooks->links() }}</div>
            @else
                <p class="text-gray-500 dark:text-gray-400">You haven't finished any books yet.</p>
            @endif
        </section>

        {{-- Want to Read Section --}}
        <section>
            <h2 class="text-2xl font-bold text-gray-800 dark:text-gray-200 mb-4">Want to Read ({{ $wantToReadBooks->total() }})</h2>
            @if($wantToReadBooks->count())
                <div class="book-grid">
                    @foreach ($wantToReadBooks as $book)
                        <x-book-card-v2 :book="$book" />
                    @endforeach
                </div>
                <div class="mt-6">{{ $wantToReadBooks->links() }}</div>
            @else
                <p class="text-gray-500 dark:text-gray-400">You haven't added any books to your want-to-read list yet.</p>
            @endif
        </section>

        <section>
            <h2 class="text-2xl font-bold text-gray-800 dark:text-gray-200 mb-4">Paused ({{ $pausedBooks->total() }})</h2>
            @if($pausedBooks->count())
                <div class="book-grid">
                    @foreach ($pausedBooks as $book)
                        <x-book-card-v2 :book="$book" />
                    @endforeach
                </div>
                <div class="mt-6">{{ $pausedBooks->links() }}</div>
            @else
                <p class="text-gray-500 dark:text-gray-400">No paused books right now.</p>
            @endif
        </section>

        <section>
            <h2 class="text-2xl font-bold text-gray-800 dark:text-gray-200 mb-4">Did Not Finish ({{ $dnfBooks->total() }})</h2>
            @if($dnfBooks->count())
                <div class="book-grid">
                    @foreach ($dnfBooks as $book)
                        <x-book-card-v2 :book="$book" />
                    @endforeach
                </div>
                <div class="mt-6">{{ $dnfBooks->links() }}</div>
            @else
                <p class="text-gray-500 dark:text-gray-400">Nothing marked DNF.</p>
            @endif
        </section>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const ctx = document.getElementById('readingChart');
            if (!ctx) return;

            const readingData = @json($user->yearly_reading_progress_chart);

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: readingData.labels,
                    datasets: [{
                        label: 'Books Finished',
                        data: readingData.data,
                        backgroundColor: 'rgba(79, 70, 229, 0.8)',
                        borderColor: 'rgba(79, 70, 229, 1)',
                        borderWidth: 1,
                        borderRadius: 4,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });
        });
    </script>
    @endpush
</x-app-layout>
