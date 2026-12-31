<x-layouts.app>
    <section>
        <div class="text-center text-2xl border-b border-line pb-4 mb-4">
            <div class="grid grid-cols-[1fr_auto_1fr] mx-auto max-w-md">
                <x-element.back-link :href="route('items.index')" />
                <h2>設定</h2>
            </div>
        </div>
        <div class="flex flex-col mx-auto max-w-md gap-4">
            @if (session('success'))
                <x-element.flash>
                    {{ session('success') }}
                </x-element.flash>
            @endif
            @can('access-admin')
                <div class="border border-line rounded-md">
                    <div class="flex flex-col px-4 py-1 mb-4">
                        <h3 class="text-xl">管理画面</h3>
                        <x-element.button class="self-end px-6" :full-width="false" :href="route('admin.users.index')">
                            管理画面
                        </x-element.button>
                    </div>
                </div>
            @endcan
            <div class="border border-line rounded-md">
                <div class="flex justify-between items-center px-4 py-1 mb-4">
                    <h3 class="text-xl">ユーザー情報</h3>
                </div>
                <div class="px-4">
                    <div class="flex justify-between items-start mb-6 gap-6">
                        <dl class="md:flex md:items-baseline md:gap-16">
                            <dt class="shrink-0 text-fg-muted mb-1 md:mb-0">ユーザー名</dt>
                            <dd class="break-all text-lg">{{ $user->name }}</dd>
                        </dl>
                        <x-element.icon-button :href="route('account.edit')" icon="pencil-square" label="ユーザー名を編集" />
                    </div>
                    <div class="flex justify-between items-start mb-6 gap-6">
                        <dl class="md:flex md:gap-8 md:items-baseline">
                            <dt class="shrink-0 text-fg-muted mb-1 md:mb-0">メールアドレス</dt>
                            <dd class="break-all text-lg">{{ $user->email }}</dd>
                        </dl>
                        <x-element.icon-button :href="route('account.email')" icon="pencil-square" label="メールアドレスを編集" />
                    </div>
                </div>
            </div>
            <div class="border border-line rounded-md px-4 pt-2 pb-4">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-xl">レポート通知設定</h3>
                    <x-element.icon-button :href="route('account.notifications')" icon="pencil-square" label="通知設定を変更" />
                </div>
                <p>ユーザーの購買行動のレポートをメールで通知します。</p>
            </div>
            <div class="border border-line rounded-md px-4 pt-2 pb-4">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-xl">パスワード変更</h3>
                    <x-element.icon-button :href="route('account.password')" icon="pencil-square" label="パスワード変更" />
                </div>
                <p>ログインに必要なパスワードを変更します。</p>
            </div>
            <div class="flex flex-col rounded-md border border-line">
                <h3 class="text-xl px-4 pt-2 pb-4">ログアウト</h3>
                <div class="flex flex-col">
                    <p class="px-4 pb-4">アカウントからログアウトします。</p>
                    <x-element.modal class="self-end mb-4 mr-4">
                        <x-slot:trigger>
                            <x-element.button theme="secondary" :full-width="false" class="px-3">
                                ログアウト
                            </x-element.button>
                        </x-slot:trigger>
                        <p>ログアウトします。本当によろしいですか？</p>
                        <div class="flex flex-col">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <div class="grid grid-cols-2 gap-3">
                                    <x-element.modal-close />
                                    <x-element.button type="submit">
                                        ログアウトする
                                    </x-element.button>
                                </div>
                            </form>
                        </div>
                    </x-element.modal>
                </div>
            </div>
            <div class="flex flex-col rounded-md border border-line">
                <h3 class="text-xl px-4 pt-2 pb-4">アカウント削除</h3>
                <div class="flex flex-col">
                    <x-element.input-error name="password" class="mb-2 px-4" />
                    <p class="px-4 pb-4">アカウントは一度削除すると戻せません。</p>
                    <x-element.modal :close-click-outside="false" class="self-end mb-4 mr-4">
                        <x-slot:trigger>
                            <x-element.button theme="danger" :full-width="false" class="px-3">
                                アカウント削除
                            </x-element.button>
                        </x-slot:trigger>
                        <p class="text-danger">アカウントを一度削除すると二度と戻せません。本当によろしいですか？</p>
                        <div class="flex flex-col" x-data="{ password: '' }">
                            <form method="POST" action="{{ route('account.destroy') }}">
                                @csrf
                                @method('DELETE')
                                <div class="flex flex-col">
                                    <label class="mb-4" for="password">パスワード</label>
                                    <x-element.input
                                        name="password"
                                        type="password"
                                        placeholder="パスワードを入力"
                                        required
                                        x-model="password"
                                        class="mb-4"
                                    />
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <x-element.modal-close />
                                    <x-element.button theme="danger" type="submit" ::disabled="password === ''">
                                        削除
                                    </x-element.button>
                                </div>
                            </form>
                        </div>
                    </x-element.modal>
                </div>
            </div>
        </div>
    </section>
</x-layouts.app>
