@use('\App\Enums\UserRole')

<x-layouts.admin>
    <div class="grid grid-cols-3 text-2xl pb-4 mb-4 border-b border-line">
        <x-element.back-link :href="route('settings.index')" />
        <h2 class="text-center">管理画面</h2>
    </div>
    <form method="GET" action="{{ route('admin.users.index') }}"
        class="flex flex-col mb-4 border border-line rounded-md p-3"
    >
        <div class="flex flex-col gap-3 md:flex-row">
            <div class="flex flex-col gap-2 flex-1">
                <label for="keyword">検索(ユーザー名・メールアドレス)</label>
                <x-element.input name="keyword" :value="$keyword" maxlength="255" />
            </div>
            <div class="flex flex-col gap-3 md:flex-row">
                <div class="flex flex-col gap-2">
                    <label for="status">状態</label>
                    <select
                        class="w-30 px-3 cursor-pointer border border-line rounded-lg py-3 focus-visible:ring-1 focus-visible:outline-none focus-visible:ring-focus-line"
                        name="status" id="status"
                    >
                        <option value="" @selected($status === null)>すべて</option>
                        <option value="active" @selected($status === 'active')>利用中</option>
                        <option value="suspended" @selected($status === 'suspended')>利用停止中</option>
                    </select>
                </div>
                <div class="flex flex-col gap-2">
                    <label for="role">権限</label>
                    <select
                        class="w-30 px-3 cursor-pointer border border-line rounded-lg py-3 focus-visible:ring-1 focus-visible:outline-none focus-visible:ring-focus-line"
                        name="role" id="role"
                    >
                        <option value="" @selected($role === null)>すべて</option>
                        <option value="{{ UserRole::User->value }}" @selected($role === UserRole::User)>
                            {{ UserRole::User->label() }}
                        </option>
                        <option value="{{ UserRole::Admin->value }}" @selected($role === UserRole::Admin)>
                            {{ UserRole::Admin->label() }}
                        </option>
                    </select>
                </div>
            </div>
        </div>
        <div class="flex justify-end mt-3 gap-3">
            <x-element.button
                theme="secondary"
                :href="route('admin.users.index')"
                class="px-8"
                :full-width="false"
            >リセット</x-element.button>
            <x-element.button class="px-12" type="submit" :full-width="false">検索</x-element.button>
        </div>
    </form>
    <div class="flex justify-between items-baseline mb-2">
        <h3 class="text-xl">ユーザー一覧</h3>
        <p class="text-fg-muted">ユーザー数:{{ $users->total() }}人</p>
    </div>
    @if ($users->isEmpty())
        <p>{{ $keyword || $status || $role ? '条件に一致するユーザーがいません' : '表示するユーザーがいません' }}</p>
    @else
        <div class="hidden md:block">
            <table class="w-full text-left whitespace-nowrap table-fixed">
                <thead class="border-b border-line">
                    <tr>
                        <th class="px-3 py-3 w-50">ユーザー名</th>
                        <th class="px-3 py-3">メールアドレス</th>
                        <th class="px-3 py-3 w-44">登録日時</th>
                        <th class="px-3 py-3 w-28">状態</th>
                        <th class="px-3 py-3 w-24">権限</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr class="border-b border-line">
                            <td class="px-3 py-3 truncate">
                                <x-element.link :href="route('admin.users.show', $user)">{{ $user->name }}</x-element.link>
                            </td>
                            <td class="px-3 py-3 truncate">{{ $user->email }}</td>
                            <td class="px-3 py-3 text-muted">{{ format_jst($user->created_at) }}</td>
                            <td class="px-3 py-3">
                                @if ($user->isSuspended())
                                    <span class="text-danger">利用停止中</span>
                                @else
                                    <span class="text-muted">利用中</span>
                                @endif
                            </td>
                            @if ($user->isAdmin())
                                <td class="px-3 py-3 text-success-message">{{ $user->role->label() }}</td>
                            @else
                                <td class="px-3 py-3 text-muted">{{ $user->role->label() }}</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="md:hidden">
            <div>
                <ul class="flex flex-col gap-4">
                    @foreach ($users as $user)
                        <li
                            class="flex flex-col gap-2 border rounded-md px-3 py-2 border-line relative hover:bg-surface-hover transition duration-300">
                            <p class="truncate">
                                <a class="after:absolute after:inset-0" href="{{ route('admin.users.show', $user) }}">
                                    {{ $user->name }}
                                </a>
                            </p>
                            <p class="truncate">{{ $user->email }}</p>
                            <p class="text-muted">登録日時: {{ format_jst($user->created_at) }}</p>
                            <div class="flex justify-between items-center">
                                @if ($user->isAdmin())
                                    <p class="border rounded-md px-2 py-1 border-line text-success-message">
                                        {{ $user->role->label() }}
                                    </p>
                                @else
                                    <p class="border rounded-md px-2 py-1 border-line text-muted">
                                        {{ $user->role->label() }}
                                    </p>
                                @endif
                                @if ($user->isSuspended())
                                    <span class="text-danger">利用停止中</span>
                                @else
                                    <span class="text-muted">利用中</span>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
        <div class="mt-4">
            {{ $users->onEachSide(1)->links() }}
        </div>
    @endif
</x-layouts.admin>
