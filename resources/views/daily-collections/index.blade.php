<x-layouts.app title="Daily Collections">
    <div class="flex flex-col gap-5">

        <form action="{{ route('daily-collections.index') }}" method="GET"
            class="flex flex-col gap-3 rounded-xl border border-stone-200 bg-white p-4 sm:flex-row sm:items-end dark:border-stone-800 dark:bg-stone-900">
            <div class="flex flex-col gap-2">
                <label for="date" class="text-sm font-semibold">Collection date</label>
                <input id="date" name="date" type="date" value="{{ $date }}"
                    required
                    class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm text-stone-900 dark:border-stone-700 dark:bg-stone-950 dark:text-stone-100">
            </div>
            <button type="submit"
                class="w-fit rounded-md bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">
                Go
            </button>
        </form>

        @if ($date !== null)
            <section class="flex flex-col gap-4">
                <div>
                    <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">
                        {{ number_format($payments->count()) }} {{ Str::plural('payment', $payments->count()) }}
                    </p>
                </div>

                <div class="overflow-x-auto rounded-xl border border-stone-200 bg-white dark:border-stone-800 dark:bg-stone-900">
                    <table class="w-full whitespace-nowrap text-left text-sm">
                        <caption class="sr-only">Payments collected on {{ $date }}</caption>
                        <thead class="border-b border-stone-200 bg-stone-50 text-stone-700 dark:border-stone-800 dark:bg-stone-900 dark:text-stone-300">
                            <tr>
                                <th scope="col" class="px-5 py-3 font-semibold">Time</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Loan ID</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Debtor</th>
                                <th scope="col" class="px-5 py-3 text-right font-semibold">Amount</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Payment allocation</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-200 dark:divide-stone-800">
                            @forelse ($payments as $payment)
                                @php
                                    $loanAllocations = $payment->paidPaymentSchedules
                                        ->filter(fn ($allocation) => $allocation->paymentSchedule !== null)
                                        ->unique(fn ($allocation) => $allocation->paymentSchedule->loan->id);
                                    $debtors = $loanAllocations
                                        ->map(fn ($allocation) => $allocation->paymentSchedule->loan->debtor)
                                        ->unique('id');
                                @endphp
                                <tr class="align-top hover:bg-stone-50 dark:hover:bg-stone-800/50">
                                    <td class="px-5 py-4">{{ $payment->paid_at->format('g:i:s A') }}</td>
                                    <td class="px-5 py-4">
                                        @forelse ($loanAllocations as $allocation)
                                            <div>#{{ $allocation->paymentSchedule->loan->id }}</div>
                                        @empty
                                            <span class="text-stone-500">—</span>
                                        @endforelse
                                    </td>
                                    <td class="px-5 py-4">
                                        @forelse ($debtors as $debtor)
                                            <div>{{ $debtor->fname }} {{ $debtor->lname }}</div>
                                        @empty
                                            <span class="text-stone-500">—</span>
                                        @endforelse
                                    </td>
                                    <td class="px-5 py-4 text-right tabular-nums">₱{{ number_format($payment->amount, 2) }}</td>
                                    <td class="px-5 py-4">
                                        @forelse ($payment->paidPaymentSchedules as $allocation)
                                            <div>
                                                {{ $allocation->paymentSchedule?->date ?? 'Schedule unavailable' }}
                                                · ₱{{ number_format($allocation->amount, 2) }}
                                                (principal ₱{{ number_format($allocation->principal, 2) }},
                                                interest ₱{{ number_format($allocation->interest, 2) }})
                                                @if ($allocation->paymentSchedule !== null)
                                                    · balance
                                                    {{ $allocation->paymentSchedule->balance === null ? '—' : '₱'.number_format($allocation->paymentSchedule->balance, 2) }}
                                                @endif
                                            </div>
                                        @empty
                                            <span class="text-stone-500">No allocations recorded.</span>
                                        @endforelse
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-10 text-center text-stone-600 dark:text-stone-400">
                                        No collections found for this date.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @else
            <p class="rounded-xl border border-stone-200 bg-white px-5 py-10 text-center text-stone-600 dark:border-stone-800 dark:bg-stone-900 dark:text-stone-400">
                Select a date to view that day’s collections.
            </p>
        @endif
    </div>
</x-layouts.app>
