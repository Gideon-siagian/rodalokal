<x-site-layout title="Profil">
    <div class="wrap max-w-3xl pt-6"><h1 class="text-3xl">Profil</h1></div>

    <div class="wrap grid max-w-3xl gap-5 pb-10 pt-4">
        <div class="panel sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.kyc-status')
            </div>
        </div>

        <div class="panel sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="panel sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <div class="panel sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-site-layout>
