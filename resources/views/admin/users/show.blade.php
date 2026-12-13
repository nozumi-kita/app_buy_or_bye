<x-layouts.admin>
    <div class="text-2xl pb-4 mb-4 border-b border-line">
        <div class="grid grid-cols-[1fr_auto_1fr] mx-auto max-w-md">
            <x-element.back-link :href="$backUrl" />
            <h2 class="text-center">ユーザー詳細</h2>
        </div>
    </div>
    <div class="flex flex-col mx-auto max-w-md gap-4">
        <div class="border border-line rounded-md">
            <div class="px-4 py-1 mb-4">
                <h3 class="text-xl">ユーザー情報</h3>
            </div>
            <dl class="px-4">
                <div class="md:flex md:items-baseline mb-8 md:mb-6">
                    <dt class="md:w-36 shrink-0 text-fg-muted mb-1 md:mb-0">ユーザー名</dt>
                    <dd class="break-all text-lg">{{ $user->name }}</dd>
                </div>
                <div class="md:flex md:items-baseline mb-8 md:mb-6">
                    <dt class="md:w-36 shrink-0 text-fg-muted mb-1 md:mb-0">メールアドレス</dt>
                    <dd class="break-all text-lg">{{ $user->email }}</dd>
                </div>
                <div class="md:flex md:items-baseline mb-8 md:mb-6">
                    <dt class="md:w-36 shrink-0 text-fg-muted mb-1 md:mb-0">登録日時</dt>
                    <dd class="break-all text-lg">{{ format_jst($user->created_at) }}</dd>
                </div>
                <div class="md:flex md:items-baseline mb-8 md:mb-6">
                    <dt class="md:w-36 shrink-0 text-fg-muted mb-1 md:mb-0">状態</dt>
                    @if ($user->isSuspended())
                        <dd class="break-all text-lg text-danger">利用停止中</dd>
                    @else
                        <dd class="break-all text-lg">利用中</dd>
                    @endif
                </div>
                <div class="md:flex md:items-baseline mb-6">
                    <dt class="md:w-36 shrink-0 text-fg-muted mb-1 md:mb-0">権限</dt>
                    @if ($user->isAdmin())
                        <dd class="break-all text-lg text-success-message">{{ $user->role->label() }}</dd>
                    @else
                        <dd class="break-all text-lg">{{ $user->role->label() }}</dd>
                    @endif
                </div>
            </dl>
        </div>
    </div>
</x-layouts.admin>
