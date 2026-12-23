<x-layouts.app>
    <section>
        <div class="text-2xl pb-4 mb-2 border-b border-line px-4">
            <div class="mx-auto max-w-md grid grid-cols-[1fr_auto_1fr] md:px-4">
                <x-element.back-link :href="route('settings.index')" />
                <h2 class="text-center">メールアドレス変更</h2>
            </div>
        </div>
        <form class="flex flex-col p-4 gap-4 mx-auto max-w-md" method="POST" action="{{ route('account.email') }}">
            @csrf
            @method('PUT')
            <div class="flex flex-col gap-2">
                <label for="email">新しいメールアドレス</label>
                <x-element.input
                    name="email"
                    type="email"
                    autocomplete="email"
                    placeholder="新しいメールアドレスを入力"
                    required
                />
                <x-element.input-error name="email" />
            </div>
            <div class="flex flex-col gap-2">
                <label for="password">パスワード</label>
                <x-element.input
                    name="password"
                    type="password"
                    autocomplete="current-password"
                    placeholder="パスワードを入力してください"
                    required
                />
                <p>新しいメールアドレスに認証コードを送ります。本人確認のため、現在のパスワードを入力してください。</p>
                <x-element.input-error name="password" />
            </div>
            <div class="flex">
                <x-element.button type="submit">
                    変更
                </x-element.button>
            </div>
        </form>
    </section>
</x-layouts.app>
