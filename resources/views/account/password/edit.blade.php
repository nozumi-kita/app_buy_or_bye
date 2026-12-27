<x-layouts.app>
    <section>
        <div class="text-2xl pb-4 mb-2 border-b border-line px-4">
            <div class="mx-auto max-w-md grid grid-cols-[1fr_auto_1fr] md:px-4">
                <x-element.back-link :href="route('settings.index')" />
                <h2 class="text-center">パスワード変更</h2>
            </div>
        </div>
        <form class="flex flex-col p-4 gap-4 mx-auto max-w-md" method="POST" action="{{ route('account.password') }}">
            @csrf
            @method('PUT')
            <div class="flex flex-col gap-2 pb-6 border-b border-line">
                <label for="current_password">現在のパスワード</label>
                <x-element.input
                    name="current_password"
                    type="password"
                    autocomplete="current-password"
                    placeholder="現在のパスワードを入力"
                    required
                />
                <x-element.input-error name="current_password" />
            </div>
            <div class="flex flex-col gap-2">
                <label for="password">新しいパスワード</label>
                <x-element.input
                    name="password"
                    type="password"
                    autocomplete="new-password"
                    placeholder="新しいパスワードを入力"
                    required
                />
                <p class="text-sm">15文字以上で入力してください。</p>
                <x-element.input-error name="password" />
            </div>
            <div class="flex flex-col gap-2 mb-2">
                <label for="password_confirmation">パスワード確認</label>
                <x-element.input
                    name="password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    placeholder="もう一度パスワードを入力"
                    required
                />
            </div>
            <div class="flex">
                <x-element.button type="submit">
                    変更
                </x-element.button>
            </div>
        </form>
    </section>
</x-layouts.app>
