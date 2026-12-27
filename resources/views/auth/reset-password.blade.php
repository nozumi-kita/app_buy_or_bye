<x-layouts.guest>
    <section class="mx-auto w-full max-w-md px-2 flex flex-col min-h-dvh justify-center py-4">
        <div class="flex flex-col gap-4 px-4">
            <x-element.back-link :href="route('login')" />
            <h2 class="text-xl text-center">新しいパスワードの設定</h2>
            <p> {{ $email }}の新しいパスワードを入力してください。</p>
            <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <input type="hidden" name="email" value="{{ $email }}">
                <x-element.input-error name="email" />
                <div class="flex flex-col gap-2">
                    <label for="password">パスワード</label>
                    <x-element.input
                        name="password"
                        type="password"
                        autocomplete="new-password"
                        placeholder="パスワードを入力"
                        required
                    />
                    <p class="text-sm">15文字以上で入力してください。</p>
                    <x-element.input-error name="password" />
                </div>
                <div class="flex flex-col gap-2">
                    <label for="password_confirmation">パスワード確認</label>
                    <x-element.input
                        name="password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        placeholder="もう一度同じパスワードを入力"
                        required
                    />
                </div>
                <x-element.button type="submit">
                    パスワードを再設定する
                </x-element.button>
            </form>
        </div>
    </section>
</x-layouts.guest>
