@props(['pegawai'])
@if (blank($pegawai->getRawOriginal('telepon')))
    <span class="text-sm text-gray-400">Belum diisi</span>
@else
<div x-data="{ buka:false, pw:'', hasil:null, err:'', loading:false,
    async lihat() {
        this.loading = true; this.err = '';
        const r = await fetch('{{ route('data-pribadi.telepon', $pegawai->id) }}', {
            method: 'POST',
            headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},
            body: JSON.stringify({ password: this.pw })
        });
        const j = await r.json().catch(() => ({}));
        this.loading = false; this.pw = '';
        if (!r.ok) { this.err = j.message || 'Gagal memverifikasi.'; return; }
        this.hasil = j.telepon; this.buka = false;
        setTimeout(() => this.hasil = null, 30000);
    } }" class="text-sm">
    <template x-if="hasil"><span class="font-semibold text-gray-800" x-text="hasil"></span></template>
    <template x-if="!hasil">
        <span class="text-gray-500">●●●● ●●●● ●●●●
            <button type="button" @click="buka = !buka" class="ml-2 text-blue-600 hover:underline">Tampilkan</button></span>
    </template>
    <div x-show="buka" x-cloak class="mt-2 flex items-center gap-2">
        <input type="password" x-model="pw" @keydown.enter.prevent="lihat()" placeholder="Password Anda"
               class="rounded-lg border-gray-300 text-sm">
        <button type="button" @click="lihat()" :disabled="loading || !pw"
                class="px-3 py-1.5 bg-blue-600 text-white rounded-lg text-xs">Konfirmasi</button>
    </div>
    <p x-show="err" x-text="err" class="text-red-600 text-xs mt-1"></p>
</div>
@endif