<x-layouts.admin>
    <div class="grid grid-cols-3 text-2xl pb-4 mb-4 border-b border-line">
        <x-element.back-link :href="route('settings.index')" />
        <h2 class="text-center">管理画面</h2>
    </div>
    <div>
        <div class="flex justify-between items-baseline mb-2">
            <h3 class="text-xl">ユーザー一覧</h3>
            <p class="text-fg-muted">ユーザー数:{{ $users->total() }}人</p>
        </div>
        @if ($users->isEmpty())
            <p>表示するユーザーがいません</p>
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
                                <a class="after:absolute after:inset-0" href="{{ route('admin.users.show', $user) }}">
                                    {{ $user->name }}
                                </a>
                                {{-- <p class="truncate">{{ $user->name }}</p> --}}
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
    </div>
</x-layouts.admin>
