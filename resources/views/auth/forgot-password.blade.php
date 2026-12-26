<x-layouts.guest>
    <section class="mx-auto w-full max-w-md px-2 flex flex-col min-h-dvh justify-center py-4">
        <div class="flex flex-col gap-4 px-4">
            @if (session('success'))
                <x-element.flash>
                    {{ session('success') }}
                </x-element.flash>
            @endif
            <x-element.back-link :href="route('login')" />
            <h2 class="text-xl text-center">パスワードリセット</h2>
            <p>
                登録しているメールアドレスを入力してください。パスワード再設定用のリンクをお送りします。
            </p>
            <p class="text-fg-muted">
                メールが届かない場合は、入力したメールアドレスと迷惑メールフォルダを確認し、1分以上待ってからもう一度お試しください。
            </p>
            <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-4">
                @csrf
                <div class="flex flex-col gap-2">
                    <label for="email">メールアドレス</label>
                    <x-element.input
                        name="email"
                        type="email"
                        autocomplete="username"
                        placeholder="user@example.com"
                        required
                    />
                    <x-element.input-error name="email" />
                </div>
                <x-element.button type="submit">
                    再設定メールを送信
                </x-element.button>
            </form>
        </div>
    </section>
</x-layouts.guest>
