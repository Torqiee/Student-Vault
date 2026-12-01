<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <h1 class="truncate text-2xl font-bold tracking-tight text-slate-900">
                    {{ $vaultFile->original_name }}
                </h1>
                <p class="mt-1 text-sm text-slate-500">Encrypted file details.</p>
            </div>

            <a href="{{ route('vault.index') }}" class="text-sm text-slate-600 hover:text-slate-900">
                <i class="fa-solid fa-arrow-left mr-1" aria-hidden="true"></i>
                Back to Files
            </a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-3xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">

        @if (session('success'))
            <div class="rounded-lg bg-green-100 p-4 text-green-700" role="status">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->has('file'))
            <div class="rounded-lg bg-red-100 p-4 text-red-700" role="alert">
                {{ $errors->first('file') }}
            </div>
        @endif

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">

                {{-- Category --}}
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Category
                    </dt>
                    <dd class="mt-1 capitalize text-slate-900">
                        {{ $vaultFile->category }}
                    </dd>
                </div>

                {{-- File Type --}}
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Type
                    </dt>
                    <dd class="mt-1 text-slate-900">
                        {{ $vaultFile->mime_type }}
                    </dd>
                </div>

                {{-- File Size --}}
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Size
                    </dt>
                    <dd class="mt-1 text-slate-900">
                        {{ number_format($vaultFile->original_size / 1024, 2) }} KB
                    </dd>
                </div>

                {{-- Upload Date --}}
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Uploaded
                    </dt>
                    <dd class="mt-1 text-slate-900">
                        {{ $vaultFile->created_at->format('j F Y') }}
                    </dd>
                </div>

                {{-- Course --}}
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Course
                    </dt>
                    <dd class="mt-1 text-slate-900">
                        @if ($vaultFile->course)
                            <a
                                href="{{ route('courses.show', $vaultFile->course) }}"
                                class="font-medium text-primary-700 hover:underline"
                            >
                                {{ $vaultFile->course->name }}
                            </a>
                        @else
                            General
                        @endif
                    </dd>
                </div>

                {{-- PDF Digital Signature Verification --}}
                @if ($vaultFile->isPdf())
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Digital Signature Verification
                        </dt>

                        <dd class="mt-2">
                            @if (($signatureVerification['status'] ?? 'not_signed') === 'valid')
                                <span class="inline-flex items-center gap-1 rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-700">
                                    <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                    Valid
                                </span>

                                @if ($vaultFile->pdfSignature)
                                    <p class="mt-2 text-xs text-slate-500">
                                        Signed {{ $vaultFile->pdfSignature->signed_at->format('j F Y, H:i') }}
                                    </p>
                                @endif

                            @elseif (($signatureVerification['status'] ?? '') === 'invalid')
                                <span class="inline-flex items-center gap-1 rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700">
                                    <i class="fa-solid fa-circle-xmark" aria-hidden="true"></i>
                                    Invalid
                                </span>

                            @else
                                <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                    Not signed
                                </span>
                            @endif

                            <p class="mt-2 text-xs text-slate-500">
                                {{ $signatureVerification['message'] ?? 'Verification status is unavailable.' }}
                            </p>
                        </dd>
                    </div>
                @endif

            </dl>

            {{-- File Actions --}}
            <div class="mt-8 flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-6">

                <x-star-button
                    :action="route('vault.star', $vaultFile)"
                    :starred="$vaultFile->starred_at !== null"
                    :label="$vaultFile->original_name"
                />

                {{-- Sign button is only available for unsigned PDFs --}}
                @if ($vaultFile->isPdf() && ! $vaultFile->pdfSignature)
                    <form method="POST" action="{{ route('vault.sign', $vaultFile) }}">
                        @csrf

                        <button
                            type="submit"
                            class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700"
                        >
                            <i class="fa-solid fa-signature mr-1" aria-hidden="true"></i>
                            Sign PDF
                        </button>
                    </form>
                @endif

                <a
                    href="{{ route('vault.download', $vaultFile) }}"
                    class="rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-800"
                >
                    Download
                </a>

                <x-confirm-action
                    :name="'trash-file-'.$vaultFile->id"
                    :action="route('vault.destroy', $vaultFile)"
                    title="Move this file to Trash?"
                    message="You can restore this file from Trash later."
                    confirm-label="Move to Trash"
                    trigger-class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700"
                />

            </div>
        </div>
    </div>
</x-app-layout>
