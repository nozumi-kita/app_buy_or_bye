<x-layouts.app>
    <section>
        <div class="grid grid-cols-3 text-2xl pb-4 mb-4 border-b border-line">
            <x-element.back-link :href="route('items.index')" />
            <h2 class="text-center">レポート</h2>
        </div>
        <div
            class="flex flex-col gap-4 mb-4"
            id="chart-avoided"
            data-labels="{{ json_encode($labels) }}"
            data-values="{{ json_encode($purchaseAvoidedAmounts) }}"
        >
            <div class="flex gap-2 items-center">
                <h2 class="text-center text-xl">見送り金額</h2>
                <p>2026年11月</p>
            </div>
            <div class="relative h-72">
                <canvas></canvas>
            </div>
        </div>
        <div
            class="flex flex-col gap-4 mb-4"
            id="chart-purchased"
            data-labels="{{ json_encode($labels) }}"
            data-values="{{ json_encode($purchasedAmounts) }}"
        >
            <div class="flex gap-2 items-center">
                <h2 class="text-center text-xl">購入済金額</h2>
                <p>2026年11月</p>
            </div>
            <div class="relative h-72">
                <canvas></canvas>
            </div>
        </div>
    </section>
</x-layouts.app>
