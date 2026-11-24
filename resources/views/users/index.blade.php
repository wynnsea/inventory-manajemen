@php
    /** @var \App\Models\User $currentUser */
    $currentUser = auth()->user();
@endphp

<x-app-layout title="Kelola Akun">
    <div
        x-data="{
            createUserModalOpen: false,
            editUserModalOpen: false,
            deleteUserModalOpen: false,
            editingUser: {
                id: null,
                name: '',
                email: '',
                role: 'admin',
                actionUrl: ''
            },
            deletingUser: {
                id: null,
                name: '',
                email: '',
                actionUrl: ''
            },
            openEditUserModal(u) {
                this.editingUser = { ...u };
                this.editUserModalOpen = true;
            },
            openDeleteUserModal(u) {
                this.deletingUser = { ...u };
                this.deleteUserModalOpen = true;
            }
        }"
        class="space-y-5"
    >
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <h2 class="text-base font-bold text-slate-900">Daftar Akun</h2>
                    <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">
                        {{ $users->count() }} akun
                    </span>
                </div>

                <button
                    type="button"
                    @click="createUserModalOpen = true"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition cursor-pointer"
                >
                    <x-icon name="user-plus" class="w-4 h-4" />
                    <span>Tambah Akun User</span>
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left">
                    <thead class="hidden md:table-header-group bg-slate-50 text-xs font-medium text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-2.5">Nama Pengguna</th>
                            <th scope="col" class="px-4 py-3.5">Email Login</th>
                            <th scope="col" class="px-4 py-3.5">Role Akses</th>
                            <th scope="col" class="px-4 py-3.5">Total Track Record</th>
                            <th scope="col" class="px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white text-sm">
                        @foreach ($users as $u)
                            @php
                                $isCurrentUser = $currentUser->is($u);
                            @endphp
                            <tr
                                x-show="matchesSearch(@js($u->name . ' ' . $u->email))"
                                class="block md:table-row p-4 md:p-0 space-y-2 md:space-y-0"
                            >
                                <td class="block md:table-cell md:px-4 md:py-3 align-middle">
                                    <div class="flex items-center gap-3">
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <span class="font-medium text-slate-900">{{ $u->name }}</span>
                                                @if ($isCurrentUser)
                                                    <span class="whitespace-nowrap px-1.5 py-0.5 rounded text-[10px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                        Sedang Login
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="text-xs text-slate-400 md:hidden">{{ $u->email }}</div>
                                        </div>
                                    </div>
                                </td>

                                <td class="hidden md:table-cell md:px-4 md:py-3 align-middle text-slate-600 font-medium">
                                    {{ $u->email }}
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap">
                                    @if ($u->isAdmin())
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Admin
                                        </span>
                                    @elseif ($u->isStaff())
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-1000"></span>
                                            Staf
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-indigo-50 text-indigo-700 border border-indigo-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                                            Manajemen
                                        </span>
                                    @endif
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap">
                                    <a
                                        href="{{ route('activity-logs.index', ['user' => $u->id]) }}"
                                        class="text-xs font-medium text-blue-600 hover:text-blue-700"
                                    >
                                        {{ $u->activity_logs_count }} aktivitas tercatat &rarr;
                                    </a>
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3 pt-2 md:pt-4 border-t border-slate-100 md:border-0 align-middle text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <button
                                            type="button"
                                            @click="openEditUserModal({
                                                id: {{ $u->id }},
                                                name: @js($u->name),
                                                email: @js($u->email),
                                                role: @js($u->role),
                                                actionUrl: @js(route('users.update', $u))
                                            })"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-white border border-slate-200/80 text-xs font-medium text-slate-700 hover:bg-slate-50 transition cursor-pointer"
                                        >
                                            <x-icon name="edit" class="w-3.5 h-3.5" />
                                            <span>Edit</span>
                                        </button>

                                        @if (! $isCurrentUser)
                                            <button
                                                type="button"
                                                @click="openDeleteUserModal({
                                                    id: {{ $u->id }},
                                                    name: @js($u->name),
                                                    email: @js($u->email),
                                                    actionUrl: @js(route('users.destroy', $u))
                                                })"
                                                class="p-1.5 rounded-lg bg-white border border-slate-200/80 text-slate-400 hover:text-rose-600 hover:border-rose-200 hover:bg-rose-50 transition cursor-pointer"
                                                title="Hapus Akun"
                                            >
                                                <x-icon name="trash" class="w-4 h-4" />
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Tambah Akun User Baru -->
        <div
            x-show="createUserModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/50"
            @keydown.escape.window="createUserModalOpen = false"
        >
            <div
                @click.outside="createUserModalOpen = false"
                x-transition
                class="w-full sm:max-w-md bg-white rounded-t-xl sm:rounded-xl border border-slate-200 shadow-xl overflow-hidden"
            >
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-medium text-slate-900">Tambah Akun User Baru</h2>
                        <p class="text-xs text-slate-500">Buat akun untuk petugas shift Admin atau Manajemen.</p>
                    </div>
                    <button type="button" @click="createUserModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                        <x-icon name="x" class="w-5 h-5" />
                    </button>
                </div>

                <form method="POST" action="{{ route('users.store') }}" class="p-6 space-y-4">
                    @csrf
                    <div>
                        <x-input-label for="create_user_name" value="Nama Lengkap / Label Shift" />
                        <x-text-input id="create_user_name" name="name" type="text" class="mt-1 block w-full" placeholder="Contoh: Admin C (Rizky)" required />
                    </div>

                    <div>
                        <x-input-label for="create_user_email" value="Alamat Email Login" />
                        <x-text-input id="create_user_email" name="email" type="email" class="mt-1 block w-full" placeholder="rizky@inventory.com" required />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <x-input-label for="create_user_role" value="Role Akses" />
                            <select
                                id="create_user_role"
                                name="role"
                                class="mt-1 block w-full border border-slate-200 bg-white text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/10 focus:outline-none rounded-lg shadow-2xs px-3 py-2 text-sm"
                            >
                                <option value="admin">Admin (Full Editor)</option>
                                <option value="management">Manajemen (Read-Only)</option>
                                <option value="staff">Staf (Ambil Stok)</option>
                            </select>
                        </div>
                        <div>
                            <x-input-label for="create_user_password" value="Kata Sandi" />
                            <x-text-input id="create_user_password" name="password" type="password" class="mt-1 block w-full" placeholder="Min. 6 karakter" required />
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                        <x-secondary-button @click="createUserModalOpen = false">Batal</x-secondary-button>
                        <x-primary-button>Buat Akun</x-primary-button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Akun User -->
        <div
            x-show="editUserModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/50"
            @keydown.escape.window="editUserModalOpen = false"
        >
            <div
                @click.outside="editUserModalOpen = false"
                x-transition
                class="w-full sm:max-w-md bg-white rounded-t-xl sm:rounded-xl border border-slate-200 shadow-xl overflow-hidden"
            >
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-medium text-slate-900">Edit Akun User</h2>
                        <p class="text-xs text-slate-500" x-text="editingUser.email"></p>
                    </div>
                    <button type="button" @click="editUserModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                        <x-icon name="x" class="w-5 h-5" />
                    </button>
                </div>

                <form method="POST" :action="editingUser.actionUrl" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <x-input-label for="edit_user_name" value="Nama Lengkap / Label Shift" />
                        <x-text-input id="edit_user_name" name="name" type="text" class="mt-1 block w-full" x-model="editingUser.name" required />
                    </div>

                    <div>
                        <x-input-label for="edit_user_email" value="Alamat Email Login" />
                        <x-text-input id="edit_user_email" name="email" type="email" class="mt-1 block w-full" x-model="editingUser.email" required />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <x-input-label for="edit_user_role" value="Role Akses" />
                            <select
                                id="edit_user_role"
                                name="role"
                                x-model="editingUser.role"
                                class="mt-1 block w-full border border-slate-200 bg-white text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/10 focus:outline-none rounded-lg shadow-2xs px-3 py-2 text-sm"
                            >
                                <option value="admin">Admin (Full Editor)</option>
                                <option value="management">Manajemen (Read-Only)</option>
                                <option value="staff">Staf (Ambil Stok)</option>
                            </select>
                        </div>
                        <div>
                            <x-input-label for="edit_user_password" value="Password Baru (Opsional)" />
                            <x-text-input id="edit_user_password" name="password" type="password" class="mt-1 block w-full" placeholder="Kosongkan jika tetap" />
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                        <x-secondary-button @click="editUserModalOpen = false">Batal</x-secondary-button>
                        <x-primary-button>Simpan Perubahan</x-primary-button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Konfirmasi Hapus Akun User -->
        <div
            x-show="deleteUserModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/50"
            @keydown.escape.window="deleteUserModalOpen = false"
        >
            <div
                @click.outside="deleteUserModalOpen = false"
                x-transition
                class="w-full sm:max-w-sm bg-white rounded-t-xl sm:rounded-xl border border-slate-200 shadow-xl overflow-hidden p-6"
            >
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-rose-50 border border-rose-200 flex items-center justify-center text-rose-600 shrink-0">
                        <x-icon name="warning" class="w-5 h-5" />
                    </div>
                    <div>
                        <h3 class="text-base font-medium text-slate-900">Hapus Akun User?</h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Akun <strong class="text-slate-800" x-text="deletingUser.name"></strong> (<span x-text="deletingUser.email"></span>) akan dihapus.
                        </p>
                    </div>
                </div>

                <form method="POST" :action="deletingUser.actionUrl" class="mt-5 flex items-center justify-end gap-2">
                    @csrf
                    @method('DELETE')
                    <x-secondary-button @click="deleteUserModalOpen = false">Batal</x-secondary-button>
                    <x-danger-button>Ya, Hapus Akun</x-danger-button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>

