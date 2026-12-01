<x-site-layout :title="$mail->subject">
    <div class="wrap max-w-4xl py-10">
        <a href="{{ route('dev.mails.index') }}" class="link text-sm">← Kotak surat demo</a>
        <h1 class="mt-2 text-2xl">{{ $mail->subject }}</h1>
        <p class="text-sm text-muted">Kepada {{ $mail->to }} · {{ $mail->created_at->translatedFormat('j M Y H.i') }}</p>
        <iframe sandbox="" srcdoc="{{ $mail->html }}" title="Isi email" class="mt-5 h-[640px] w-full rounded-2xl border border-line bg-white"></iframe>
    </div>
</x-site-layout>
