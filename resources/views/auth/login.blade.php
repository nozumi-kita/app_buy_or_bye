<x-layouts.guest>
    <section class="w-full md:grid md:grid-cols-2">
        <section class="hidden border-line border-r-2 md:block px-6">
            <div class="flex flex-col items-center min-h-dvh justify-center gap-10">
                <div class="flex flex-col items-center">
                    <img class="block size-25 mb-2" src="{{ asset('images/app-logo.svg') }}" alt="Buy or Bye">
                    <p class="text-lg">買う前に立ち止まる、衝動買い防止アプリ</p>
                </div>
                <div class="flex flex-col border border-line rounded p-6 gap-6">
                    <ol class="flex flex-col gap-6">
                        <li class="flex items-center gap-2">
                            <x-icon.plus size="size-7" class="shrink-0" />
                            <p>欲しいものを見つけたら、「気になるもの」に登録して購入を保留します。</p>
                        </li>
                        <li class="flex items-center gap-2">
                            <x-icon.pencil-square size="size-7" class="shrink-0" />
                            <p>時間をおいて、見送ったか、購入したかを記録します。</p>
                        </li>
                        <li class="flex items-center gap-2">
                            <x-icon.chart-bar size="size-7" class="shrink-0" />
                            <p>見送った金額と購入した金額を、レポートで振り返ることができます。</p>
                        </li>
                    </ol>
                    <p class="text-sm text-fg-muted">※レポートの利用にはユーザー登録が必要です。</p>
                </div>
            </div>
        </section>
        <section class="mx-auto w-full max-w-md px-2 flex flex-col min-h-dvh justify-center">
            @if (session('success'))
                <x-element.flash class="mb-4 mx-4 md:mx-6">
                    {{ session('success') }}
                </x-element.flash>
            @endif
            <img class="block mx-auto size-15 mb-2 md:hidden" src="{{ asset('images/app-logo.svg') }}" alt="Buy or Bye">
            <p class="text-lg mb-4 text-center md:hidden">買う前に立ち止まる、衝動買い防止アプリ</p>
            <h1 class="mb-4 text-2xl text-center md:mb-8">ログイン</h1>
            <div>
                <div class="mx-4 md:mx-6 md:mb-2">
                    <form class="gap-4 flex flex-col md:gap-4" method="POST" action="{{ route('login') }}">
                        @csrf
                        <div class="flex flex-col gap-2">
                            <label for="email">メールアドレス</label>
                            <x-element.input
                                name="email"
                                type="email"
                                autocomplete="username"
                                placeholder="user@example.com"
                                autofocus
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
                                placeholder="パスワードを入力"
                                required
                            />
                            <x-element.input-error name="password" />
                        </div>
                        <div>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input
                                    class="cursor-pointer"
                                    type="checkbox"
                                    name="remember"
                                    value="1"
                                    @checked(old('remember'))
                                >
                                <span>ログイン状態を一定期間保持する</span>
                            </label>
                        </div>
                        <x-element.button type="submit">
                            ログイン
                        </x-element.button>
                        <div class="flex justify-end">
                            <x-element.link :href="route('password.request')">
                                パスワードをお忘れの方
                            </x-element.link>
                        </div>
                    </form>
                    <div class="relative flex items-center justify-center my-2 md:my-6">
                        <span class="absolute inset-x-0 h-px bg-line"></span>
                        @if (!$guestLoggedIn)
                            <span class="relative px-4 bg-canvas text-fg">or</span>
                        @endif
                    </div>
                    @if ($guestLoggedIn)
                        <div class="flex flex-col border border-line rounded-xl px-2 py-2">
                            <x-element.link :href="route('items.index')" class="flex self-center mb-2">
                                <x-icon.home />
                                ホームに戻る
                            </x-element.link>
                            <p class="mx-1">
                                ゲストログイン中です。データを引き継いで利用を開始する場合、下記リンクよりアカウントを作成してください。
                            </p>
                        </div>
                    @else
                        <x-element.modal>
                            <x-slot:trigger>
                                <x-element.button theme="secondary">
                                    ゲストログイン
                                </x-element.button>
                            </x-slot:trigger>
                            <p class="mb-2">ゲストログインを開始します。よろしいですか？</p>
                            <div class="grid grid-cols-2 gap-3">
                                <x-element.modal-close />
                                <form method="POST" action="{{ route('guest-login') }}">
                                    @csrf
                                    <x-element.button type="submit">
                                        ゲストログイン
                                    </x-element.button>
                                </form>
                            </div>
                        </x-element.modal>
                    @endif
                </div>
                <div class="flex items-center justify-center p-4">
                    <p>アカウントをお持ちでない方：
                        <x-element.link :href="route('register')">
                            ユーザー登録
                        </x-element.link>
                    </p>
                </div>
            </div>
        </section>
    </section>
</x-layouts.guest>
