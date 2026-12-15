<x-layouts::auth :title="__('Log in')">
    <div class="flex flex-col gap-7">
        <div class="space-y-2">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#013F18]">Portal internal</p>
            <h2 class="text-3xl font-black tracking-tight text-[#013F18]">Masuk ke akun</h2>
            <p class="text-sm leading-relaxed text-slate-500">Gunakan akun kerja Sigmaland Property by PT Mulia Berkah Berdaya untuk melanjutkan.</p>
        </div>

        <x-auth-session-status class="text-sm" :status="session('status')" />

        @if ($teamInvitation)
            <x-team-invitation-alert :invitation="$teamInvitation" :action="__('Log in')" />
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5">
            @csrf

            <flux:input
                name="email"
                label="Email kerja"
                :value="old('email')"
                type="email"
                required
                autofocus
                autocomplete="email"
                placeholder="nama@mulia-property.com"
            />

            <div class="relative">
                <flux:input
                    name="password"
                    label="Kata sandi"
                    type="password"
                    required
                    autocomplete="current-password"
                    placeholder="Masukkan kata sandi"
                    viewable
                />
            </div>

            <div class="flex justify-end -mt-2">
                <flux:modal.trigger name="password-help">
                    <button type="button" class="text-sm font-semibold text-[#013F18] transition hover:text-[#012D12] hover:underline">Lupa password?</button>
                </flux:modal.trigger>
            </div>

            <flux:button variant="primary" type="submit" class="mt-1 w-full bg-[#013F18]! text-[#F9F0E4]! hover:bg-[#012D12]!" data-test="login-button">
                Masuk
            </flux:button>
        </form>

        <flux:modal name="password-help" scroll="body" class="md:w-[28rem]">
            <div class="space-y-5">
                <div class="space-y-2">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#013F18]">Bantuan akun</p>
                    <h2 class="text-xl font-bold text-[#013F18]">Hubungi administrator</h2>
                    <p class="text-sm leading-relaxed text-slate-600">Untuk menjaga keamanan akun, permintaan reset kata sandi diproses oleh administrator Sigmaland Property by PT Mulia Berkah Berdaya.</p>
                </div>
                <div class="rounded-lg bg-orange-50 px-4 py-3 text-sm leading-relaxed text-slate-700">
                    Siapkan nama dan email kerja yang terdaftar agar administrator dapat membantu memulihkan akses.
                </div>
                <div class="flex justify-end">
                    <flux:modal.close>
                        <flux:button variant="primary" class="bg-[#013F18]! text-[#F9F0E4]! hover:bg-[#012D12]!">Mengerti</flux:button>
                    </flux:modal.close>
                </div>
            </div>
        </flux:modal>
    </div>
</x-layouts::auth>
