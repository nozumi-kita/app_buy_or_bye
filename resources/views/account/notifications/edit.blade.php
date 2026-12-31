<x-layouts.app>
    <section>
        <div class="text-2xl pb-4 mb-2 border-b border-line px-4">
            <div class="mx-auto max-w-md grid grid-cols-[1fr_auto_1fr] md:px-4">
                <x-element.back-link :href="route('settings.index')" />
                <h2 class="text-center">通知設定</h2>
            </div>
        </div>
        <form class="flex flex-col p-4 gap-8 mx-auto max-w-md" method="POST"
            action="{{ route('account.notifications') }}">
            @csrf
            @method('PUT')
            <p class="text-lg">見送り・購入済の金額と、獲得したメダルをメールでお知らせします。</p>
            <label class="flex items-center gap-3 cursor-pointer">
                <input
                    type="checkbox"
                    value="1"
                    name="weekly_notification_enabled"
                    @checked($profile->weekly_notification_enabled)
                >
                <span>週次レポート(毎週月曜日の朝)</span>
            </label>
            <label class="flex items-center gap-3 cursor-pointer">
                <input
                    type="checkbox"
                    value="1"
                    name="monthly_notification_enabled"
                    @checked($profile->monthly_notification_enabled)
                >
                <span>月次レポート(毎月1日の朝)</span>
            </label>
            <div class="flex">
                <x-element.button type="submit">
                    変更
                </x-element.button>
            </div>
        </form>
    </section>
</x-layouts.app>
