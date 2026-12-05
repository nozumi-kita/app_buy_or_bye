<x-layouts.app>
    <section>
        <div class="grid grid-cols-3 text-2xl pb-4 mb-4 border-b border-line">
            <x-element.back-link :href="route('items.index')" />
            <h2 class="text-center">レポート</h2>
        </div>
        <div
            class="flex flex-col gap-4 mb-4"
            id="chart-avoided"
            data-titles="{{ json_encode($titles) }}"
            data-labels="{{ json_encode($labels) }}"
            data-values="{{ json_encode($purchaseAvoidedAmounts) }}"
        >
            <div class="flex justify-between items-center">
                <h2 class="text-center text-xl">見送り金額</h2>
                <div class="flex gap-2 items-center">
                    <button
                        class="not-disabled:cursor-pointer bg-secondary not-disabled:hover:bg-secondary-hover text-fg-on-emphasis rounded-md px-3 py-1 disabled:cursor-not-allowed"
                        type="button" data-prev
                    >←</button>
                    <p data-period></p>
                    <button
                        class="not-disabled:cursor-pointer bg-secondary not-disabled:hover:bg-secondary-hover text-fg-on-emphasis rounded-md px-3 py-1 disabled:cursor-not-allowed"
                        type="button" data-next
                    >→</button>
                </div>
            </div>
            <div class="relative h-72">
                <canvas></canvas>
            </div>
        </div>
        <div
            class="flex flex-col gap-4 mb-4"
            id="chart-purchased"
            data-titles="{{ json_encode($titles) }}"
            data-labels="{{ json_encode($labels) }}"
            data-values="{{ json_encode($purchasedAmounts) }}"
        >
            <div class="flex justify-between items-center">
                <h2 class="text-center text-xl">購入済金額</h2>
                <div class="flex gap-2 items-center">
                    <button
                        class="not-disabled:cursor-pointer bg-secondary not-disabled:hover:bg-secondary-hover text-fg-on-emphasis rounded-md px-3 py-1 disabled:cursor-not-allowed"
                        type="button" data-prev
                    >←</button>
                    <p data-period></p>
                    <button
                        class="not-disabled:cursor-pointer bg-secondary not-disabled:hover:bg-secondary-hover text-fg-on-emphasis rounded-md px-3 py-1 disabled:cursor-not-allowed"
                        type="button" data-next
                    >→</button>
                </div>
            </div>
            <div class="relative h-72">
                <canvas></canvas>
            </div>
        </div>
    </section>
</x-layouts.app>
