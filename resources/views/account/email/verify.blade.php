@use('\App\Support\EmailOtp')

<x-layouts.guest>
    <section class="mx-auto w-full max-w-md px-2 flex flex-col min-h-dvh justify-center py-4">
        <div class="flex flex-col gap-4">
            @if (session('success'))
                <x-element.flash>
                    {{ session('success') }}
                </x-element.flash>
            @endif
            <p>
                <span class="break-all">{{ $email }}</span>にメールを送りました。
                メールに記載された6桁の認証コードを入力してください。
            </p>
            <p class="text-fg-muted">
                認証コードの有効期限は{{ EmailOtp::EXPIRE_MINUTES }}分です。メールが見つからない場合は、迷惑メールフォルダをご確認ください。
            </p>
            <form method="POST" action="{{ route('account.email.verify') }}" class="flex flex-col gap-4">
                @csrf
                <div class="flex flex-col gap-2">
                    <label for="code">認証コード</label>
                    <x-element.input
                        name="code"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        pattern="[0-9]{6}"
                        maxlength="6"
                        title="6桁の数字で入力してください。"
                        placeholder="6桁の数字"
                        required
                    />
                    <x-element.input-error name="code" />
                </div>
                <x-element.button type="submit">
                    認証する
                </x-element.button>
            </form>
            <form method="POST" action="{{ route('account.email.resend') }}">
                @csrf
                <x-element.button type="submit" theme="secondary">
                    メールを再送信
                </x-element.button>
                <x-element.input-error name="email" />
            </form>
            <x-element.link :href="route('account.email')" class="text-center">メールアドレスを修正する</x-element.link>
        </div>
    </section>
</x-layouts.guest>
